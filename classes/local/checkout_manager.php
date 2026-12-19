<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace paygw_mpago\local;

use core_payment\helper;
use paygw_mpago\api\api_exception;
use paygw_mpago\api\client;
use stdClass;

/**
 * The life of a checkout: created as pending, then paid for good; failed until the payer tries again.
 *
 * Every change of status happens here, under a lock per checkout, and only after reading the payment from
 * Mercado Pago: a notification or a redirect only says "look again", never "it is paid". A paid checkout is
 * delivered once, whichever of the notification, the return page and the scheduled task arrives first.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checkout_manager {
    /** @var string Waiting for the payer, or for a cash payment or transfer to arrive. */
    public const PENDING = 'pending';
    /** @var string Paid and delivered. */
    public const PAID = 'paid';
    /** @var string The last attempt failed; the payer can try again. */
    public const FAILED = 'failed';

    /** @var string This gateway, when it delivers the order itself. */
    public const SELF = 'paygw_mpago';

    /** @var int How long unpaid checkouts are followed: Mercado Pago cancels a pending payment after 30 days. */
    public const FOLLOW = 35 * DAYSECS;

    /** @var \curl|null For tests. */
    public static ?\curl $curl = null;

    /**
     * Start paying for an item: create the preference and return the URL to send the payer to.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param int $userid
     * @param string $description
     * @param string $owner Component that delivers the order when paid (a hub), or this gateway.
     * @param string|null $reference The owner's own reference.
     * @param float|null $amount Amount to charge, for an owner that priced the item itself.
     * @return string Mercado Pago's checkout URL.
     */
    public static function start(
        string $component,
        string $paymentarea,
        int $itemid,
        int $userid,
        string $description,
        string $owner = self::SELF,
        ?string $reference = null,
        ?float $amount = null
    ): string {
        global $DB;
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, 'mpago');
        $currency = strtoupper($payable->get_currency());
        if (!in_array($currency, \paygw_mpago\gateway::get_supported_currencies(), true)) {
            throw new \moodle_exception('error:currency', 'paygw_mpago');
        }
        if ($amount === null) {
            $amount = helper::get_rounded_cost($payable->get_amount(), $currency, helper::get_gateway_surcharge('mpago'));
        }
        $cents = client::cents($amount);
        if (!client::can_charge($cents, $currency)) {
            throw new \moodle_exception('error:amount', 'paygw_mpago');
        }
        $client = self::client($config);
        $now = time();
        // Nobody can guess it, so the notification address that carries it only works for Mercado Pago and the payer.
        $ref = 'moodle-' . random_string(40);
        $row = (object) [
            'ref' => $ref,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => $userid,
            'amount' => $cents,
            'currency' => $currency,
            'status' => self::PENDING,
            'owner' => $owner,
            'reference' => $reference,
            'timecreated' => $now,
            'timemodified' => $now,
            'timechecked' => $now,
        ];
        $row->id = $DB->insert_record('paygw_mpago', $row);
        $title = trim(format_string($description, true, ['escape' => false]));
        $preference = $client->create_preference(client::preference_payload(
            $cents,
            $currency,
            $title === '' ? get_string('defaulttitle', 'paygw_mpago') : shorten_text($title, 200),
            $ref,
            (new \moodle_url('/payment/gateway/mpago/webhook.php', ['ref' => $ref]))->out(false),
            (new \moodle_url('/payment/gateway/mpago/return.php', ['id' => $row->id]))->out(false)
        ));
        $DB->set_field('paygw_mpago', 'preferenceid', (string) $preference['id'], ['id' => $row->id]);
        return (string) $preference['init_point'];
    }

    /**
     * Read a checkout's payments from Mercado Pago and move it on: deliver it if one of them is approved.
     *
     * @param int $id Our row.
     * @param string|null $paymentid A payment Mercado Pago or the payer named, looked at first: the search can lag.
     * @return stdClass The row after the update.
     */
    public static function sync(int $id, ?string $paymentid = null): stdClass {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('paygw_mpago')->get_lock('checkout_' . $id, 15);
        if (!$lock) {
            throw new \moodle_exception('error:busy', 'paygw_mpago');
        }
        try {
            $row = $DB->get_record('paygw_mpago', ['id' => $id], '*', MUST_EXIST);
            if ($row->status === self::PAID || empty($row->preferenceid)) {
                return $row;
            }
            $DB->set_field('paygw_mpago', 'timechecked', time(), ['id' => $row->id]);
            $payments = self::payments($row, $paymentid);
            foreach ($payments as $payment) {
                if (($payment['status'] ?? '') === 'approved' && self::matches($row, $payment)) {
                    self::settle($row, (string) $payment['id']);
                    return $row;
                }
            }
            // The newest attempt says where things stand.
            $latest = (string) ($payments[0]['status'] ?? '');
            $dead = in_array($latest, ['rejected', 'cancelled', 'refunded', 'charged_back', 'approved'], true);
            if ($dead && $row->status !== self::FAILED) {
                self::move($row, self::FAILED);
            } else if ($latest !== '' && !$dead && $row->status !== self::PENDING) {
                self::move($row, self::PENDING);
            }
            return $row;
        } finally {
            $lock->release();
        }
    }

    /**
     * Payments made for this checkout, newest first.
     *
     * @param stdClass $row
     * @param string|null $paymentid
     * @return array[]
     */
    private static function payments(stdClass $row, ?string $paymentid): array {
        $client = self::client(self::account_config((int) $row->accountid));
        if ($paymentid !== null && client::is_payment_id($paymentid)) {
            try {
                $named = $client->get_payment($paymentid);
            } catch (api_exception $e) {
                // Not a payment of this account, or not readable yet: the list below decides.
                $named = [];
            }
            if (($named['status'] ?? '') === 'approved' && ($named['external_reference'] ?? '') === $row->ref) {
                return [$named];
            }
        }
        return array_values(array_filter(
            $client->payments_for($row->ref),
            fn($payment) => ($payment['external_reference'] ?? '') === $row->ref
        ));
    }

    /**
     * Whether a payment is for the amount and currency we asked for.
     *
     * @param stdClass $row
     * @param array $payment
     * @return bool
     */
    private static function matches(stdClass $row, array $payment): bool {
        $same = client::is_payment_id((string) ($payment['id'] ?? ''))
            && client::cents((float) ($payment['transaction_amount'] ?? 0)) === (int) $row->amount
            && strtoupper((string) ($payment['currency_id'] ?? '')) === $row->currency;
        if (!$same) {
            debugging("Mercado Pago checkout {$row->id}: amount or currency does not match", DEBUG_NORMAL);
        }
        return $same;
    }

    /**
     * Deliver a paid checkout. Saving the payment, delivering the order and marking the row paid succeed or fail
     * together, so a retry never records the payment twice.
     *
     * @param stdClass $row
     * @param string $remoteid The payment at Mercado Pago.
     */
    private static function settle(stdClass $row, string $remoteid): void {
        global $DB;
        $before = $row->status;
        $transaction = $DB->start_delegated_transaction();
        try {
            $row->remoteid = $remoteid;
            $row->paymentid = self::deliver($row);
            self::move($row, self::PAID);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $row->status = $before;
            $transaction->rollback($e);
        }
    }

    /**
     * Hand the paid order over: save the payment and deliver it here, or let the owner (a hub) do it.
     *
     * @param stdClass $row
     * @return int core payments id
     */
    private static function deliver(stdClass $row): int {
        $amount = (int) $row->amount / 100;
        if ($row->owner !== self::SELF) {
            $paymentid = component_class_callback(
                '\\' . $row->owner . '\\hub',
                'complete',
                [(string) $row->reference, 'mpago', $amount, $row->currency],
                null
            );
            if (!$paymentid) {
                throw new \moodle_exception('error:owner', 'paygw_mpago', '', $row->owner);
            }
            return (int) $paymentid;
        }
        $paymentid = helper::save_payment(
            (int) $row->accountid,
            $row->component,
            $row->paymentarea,
            (int) $row->itemid,
            (int) $row->userid,
            $amount,
            $row->currency,
            'mpago'
        );
        helper::deliver_order($row->component, $row->paymentarea, (int) $row->itemid, $paymentid, (int) $row->userid);
        return $paymentid;
    }

    /**
     * Record a new status, and tell the rest of the site when a payment was received or failed.
     *
     * @param stdClass $row
     * @param string $status
     */
    private static function move(stdClass $row, string $status): void {
        global $DB;
        $row->status = $status;
        $row->timemodified = time();
        $DB->update_record('paygw_mpago', (object) ['id' => $row->id, 'status' => $status,
            'paymentid' => $row->paymentid ?? null, 'remoteid' => $row->remoteid ?? null,
            'timemodified' => $row->timemodified]);
        if ($status === self::PENDING) {
            return;
        }
        $event = $status === self::PAID ? \paygw_mpago\event\payment_received::class
            : \paygw_mpago\event\payment_failed::class;
        $event::create([
            'context' => \context_system::instance(),
            'objectid' => $row->id,
            'relateduserid' => $row->userid,
            'other' => ['component' => $row->component, 'paymentarea' => $row->paymentarea, 'itemid' => (int) $row->itemid,
                'amount' => (int) $row->amount / 100, 'currency' => $row->currency, 'gateway' => 'mpago'],
        ])->trigger();
    }

    /**
     * Unpaid checkouts to look at again, the ones not looked at for longest first.
     *
     * @param int $limit
     * @return int[]
     */
    public static function unsettled(int $limit): array {
        global $DB;
        $ids = $DB->get_fieldset_sql(
            'SELECT id FROM {paygw_mpago}
              WHERE status <> :paid AND preferenceid IS NOT NULL AND timecreated > :since AND timechecked < :recently
           ORDER BY timechecked, id',
            ['paid' => self::PAID, 'since' => time() - self::FOLLOW, 'recently' => time() - HOURSECS]
        );
        return array_map('intval', array_slice($ids, 0, $limit));
    }

    /**
     * Our row for a reference.
     *
     * @param string $ref
     * @return stdClass|null
     */
    public static function find(string $ref): ?stdClass {
        global $DB;
        return $DB->get_record('paygw_mpago', ['ref' => $ref]) ?: null;
    }

    /**
     * The Mercado Pago settings of a payment account.
     *
     * @param int $accountid
     * @return array
     */
    public static function account_config(int $accountid): array {
        // All gateways, not only enabled ones: a checkout started before the gateway was switched off must still settle.
        $gateways = (new \core_payment\account($accountid))->get_gateways(false);
        return isset($gateways['mpago']) ? $gateways['mpago']->get_configuration() : [];
    }

    /**
     * An API client for some settings.
     *
     * @param array $config
     * @return client
     */
    private static function client(array $config): client {
        return new client((string) ($config['accesstoken'] ?? ''), self::$curl);
    }
}
