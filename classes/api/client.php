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

namespace paygw_mpago\api;

/**
 * Mercado Pago API: create a checkout preference, read payments back.
 *
 * Authentication is a Bearer access token; test and live tokens use the same address. Every call goes through
 * Moodle's curl, so the site's proxy and blocked hosts apply and PHPUnit can mock the responses.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string API base URL, for every country and for test and live tokens alike. */
    public const BASE_URL = 'https://api.mercadopago.com';

    /** @var string[] Currencies Mercado Pago charges in whole units only. */
    private const WHOLE = ['CLP', 'COP'];

    /**
     * Constructor.
     *
     * @param string $accesstoken
     * @param \curl|null $curl For tests; a new curl per request otherwise.
     */
    public function __construct(
        /** @var string The access token. */
        private readonly string $accesstoken,
        /** @var \curl|null Curl to use, for tests. */
        private readonly ?\curl $curl = null
    ) {
        if (!self::is_access_token($accesstoken)) {
            throw new api_exception(get_string('error:accesstoken', 'paygw_mpago'));
        }
    }

    /**
     * Whether this can be an access token. The public key, which sits next to it in the panel, is refused.
     *
     * Mercado Pago says the prefix may vary, so only the shape is checked.
     *
     * @param string $token
     * @return bool
     */
    public static function is_access_token(string $token): bool {
        $publickey = '/^[A-Z_]+-[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
        return (bool) preg_match('/^[A-Za-z0-9_-]{20,255}$/', $token) && !preg_match($publickey, $token);
    }

    /**
     * An amount in hundredths, so amounts are compared as whole numbers.
     *
     * @param float $amount
     * @return int
     */
    public static function cents(float $amount): int {
        return (int) round($amount * 100);
    }

    /**
     * Whether Mercado Pago can charge exactly this amount: pesos in Chile and Colombia have no cents.
     *
     * Moodle already rounds Chilean pesos, but not Colombian ones.
     *
     * @param int $cents
     * @param string $currency
     * @return bool
     */
    public static function can_charge(int $cents, string $currency): bool {
        return $cents > 0 && (!in_array($currency, self::WHOLE, true) || $cents % 100 === 0);
    }

    /**
     * The body of a new preference.
     *
     * Addresses that are not HTTPS are left out: Mercado Pago drops them, and then refuses auto_return.
     *
     * @param int $cents
     * @param string $currency
     * @param string $title Shown on Mercado Pago's page.
     * @param string $ref Our reference, copied by Mercado Pago to every payment.
     * @param string $notifyurl
     * @param string $returnurl Where the payer comes back to, paid or not.
     * @return array
     */
    public static function preference_payload(
        int $cents,
        string $currency,
        string $title,
        string $ref,
        string $notifyurl,
        string $returnurl
    ): array {
        $payload = [
            'items' => [[
                'title' => $title,
                'quantity' => 1,
                'currency_id' => $currency,
                'unit_price' => $cents % 100 === 0 ? intdiv($cents, 100) : $cents / 100,
            ]],
            'external_reference' => $ref,
        ];
        if (str_starts_with($notifyurl, 'https://')) {
            $payload['notification_url'] = $notifyurl;
        }
        if (str_starts_with($returnurl, 'https://')) {
            $payload['back_urls'] = ['success' => $returnurl, 'pending' => $returnurl, 'failure' => $returnurl];
            $payload['auto_return'] = 'approved';
        }
        return $payload;
    }

    /**
     * Create a preference: Mercado Pago's page where the payer chooses a card, a transfer or cash.
     *
     * @param array $payload From preference_payload().
     * @return array The preference, with at least id and init_point.
     */
    public function create_preference(array $payload): array {
        $preference = $this->request('post', '/checkout/preferences', $payload, $payload['external_reference']);
        if (empty($preference['id']) || !str_starts_with((string) ($preference['init_point'] ?? ''), 'https://')) {
            throw new api_exception(get_string('error:api', 'paygw_mpago', 'no checkout address'));
        }
        return $preference;
    }

    /**
     * Read one payment.
     *
     * @param string $id
     * @return array
     */
    public function get_payment(string $id): array {
        if (!self::is_payment_id($id)) {
            throw new api_exception(get_string('error:api', 'paygw_mpago', 'bad payment id'));
        }
        return $this->request('get', '/v1/payments/' . $id);
    }

    /**
     * Payments made for one of our references: several when the payer tried more than once.
     *
     * @param string $ref
     * @return array[]
     */
    public function payments_for(string $ref): array {
        $answer = $this->request('get', '/v1/payments/search?' . http_build_query([
            'external_reference' => $ref,
            'sort' => 'date_created',
            'criteria' => 'desc',
        ], '', '&'));
        if (!isset($answer['results']) || !is_array($answer['results'])) {
            throw new api_exception(get_string('error:api', 'paygw_mpago', 'no payment list'));
        }
        return array_values(array_filter($answer['results'], 'is_array'));
    }

    /**
     * Payment ids are whole numbers.
     *
     * @param string $id
     * @return bool
     */
    public static function is_payment_id(string $id): bool {
        return (bool) preg_match('/^[0-9]{1,30}$/', $id);
    }

    /**
     * One API call.
     *
     * @param string $verb get or post
     * @param string $path
     * @param array|null $body Sent as JSON.
     * @param string|null $key Idempotency key: the same key never creates two objects.
     * @return array The decoded JSON answer.
     */
    private function request(string $verb, string $path, ?array $body = null, ?string $key = null): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = $this->curl ?? new \curl();
        $headers = [
            'Authorization: Bearer ' . $this->accesstoken,
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        if ($key !== null) {
            $headers[] = 'X-Idempotency-Key: ' . $key;
        }
        $curl->setHeader($headers);
        $options = ['CURLOPT_TIMEOUT' => 20, 'CURLOPT_CONNECTTIMEOUT' => 8];
        $raw = $verb === 'post'
            ? $curl->post(self::BASE_URL . $path, json_encode($body), $options)
            : $curl->get(self::BASE_URL . $path, [], $options);
        if ($curl->get_errno()) {
            throw new api_exception(get_string('error:api', 'paygw_mpago', $curl->error));
        }
        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        $data = json_decode((string) $raw, true);
        // Errors look like {"message": "...", "error": "...", "status": 400}: there the status is a number.
        if ($status >= 400 || !is_array($data) || is_int($data['status'] ?? null)) {
            $why = is_array($data) && !empty($data['message']) && is_string($data['message']) ? $data['message'] : "HTTP $status";
            throw new api_exception(get_string('error:api', 'paygw_mpago', shorten_text(s($why), 200)));
        }
        return $data;
    }
}
