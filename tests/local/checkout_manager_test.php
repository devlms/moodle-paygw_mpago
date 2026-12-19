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

use paygw_mpago\api\api_exception;
use paygw_mpago\api\client;

#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\local\checkout_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\local\webhook::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\task\check_payments::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\api\client::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\gateway::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\form\secret_element::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\event\payment_received::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_mpago\event\payment_failed::class)]
/**
 * Checkouts from start to delivery, with Mercado Pago's answers mocked.
 *
 * @package    paygw_mpago
 * @category   test
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_mpago\local\checkout_manager
 * @covers     \paygw_mpago\local\webhook
 * @covers     \paygw_mpago\task\check_payments
 * @covers     \paygw_mpago\api\client
 * @covers     \paygw_mpago\gateway
 * @covers     \paygw_mpago\form\secret_element
 * @covers     \paygw_mpago\privacy\provider
 * @covers     \paygw_mpago\event\payment_received
 * @covers     \paygw_mpago\event\payment_failed
 */
final class checkout_manager_test extends \advanced_testcase {
    /** @var string An access token with the shape Mercado Pago gives. */
    private const TOKEN = 'APP_USR-1234567890123456-121900-0123456789abcdef0123456789abcdef-123456789';
    /** @var string Where Mercado Pago sends the payer. */
    private const PAGE = 'https://www.mercadopago.com.mx/checkout/v1/redirect?pref_id=1-abc';
    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $student;
    /** @var int */
    private int $accountid;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/filelib.php');
        set_config('enrol_plugins_enabled', 'manual,fee');
        \core\plugininfo\paygw::enable_plugin('mpago', 1);
        $gen = $this->getDataGenerator();
        $account = $gen->get_plugin_generator('core_payment')->create_payment_account();
        $this->accountid = (int) $account->get('id');
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $this->accountid, 'gateway' => 'mpago',
            'enabled' => 1, 'config' => json_encode(['accesstoken' => self::TOKEN])]);
        $this->course = $gen->create_course();
        $this->student = $gen->create_user();
        $this->setUser($this->student);
        checkout_manager::$curl = null;
    }

    /**
     * An enrol_fee instance on the course at this price.
     *
     * @param float $cost
     * @param string $currency
     * @return int The instance id.
     */
    private function priced(float $cost, string $currency): int {
        global $DB;
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        return (int) enrol_get_plugin('fee')->add_instance($this->course, [
            'cost' => $cost, 'currency' => $currency, 'customint1' => $this->accountid, 'roleid' => $studentrole,
        ]);
    }

    /**
     * Mercado Pago's next answers, in order.
     *
     * @param array ...$answers Decoded JSON answers.
     */
    private function answers(array ...$answers): void {
        // Moodle's mock is a stack (array_pop): push the last answer first so they come back in order.
        foreach (array_reverse($answers) as $answer) {
            \curl::mock_response(json_encode($answer));
        }
    }

    /**
     * Start a checkout for the student and return its row.
     *
     * @param float $cost
     * @param string $currency
     * @return \stdClass
     */
    private function started(float $cost = 1500.50, string $currency = 'MXN'): \stdClass {
        global $DB;
        $this->answers(['id' => '1-abc', 'init_point' => self::PAGE]);
        $instance = $this->priced($cost, $currency);
        $this->assertSame(self::PAGE, checkout_manager::start('enrol_fee', 'fee', $instance, (int) $this->student->id, 'Física'));
        return $DB->get_record('paygw_mpago', ['itemid' => $instance], '*', MUST_EXIST);
    }

    /**
     * A payment as Mercado Pago describes it.
     *
     * @param \stdClass $row
     * @param string $status
     * @param array $changes
     * @return array
     */
    private function payment(\stdClass $row, string $status, array $changes = []): array {
        return $changes + ['id' => 20359978, 'status' => $status, 'external_reference' => $row->ref,
            'transaction_amount' => (int) $row->amount / 100, 'currency_id' => $row->currency];
    }

    /**
     * Whether the student is in the course.
     *
     * @return bool
     */
    private function enrolled(): bool {
        return is_enrolled(\context_course::instance($this->course->id), $this->student);
    }

    public function test_starting_keeps_what_is_needed_to_check_the_payment_later(): void {
        $row = $this->started();
        $this->assertSame(checkout_manager::PENDING, $row->status);
        $this->assertEquals(150050, $row->amount);
        $this->assertSame('MXN', $row->currency);
        $this->assertSame('1-abc', $row->preferenceid);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{40,64}$/', $row->ref, 'What external_reference allows.');
        $this->assertNotSame($row->ref, $this->started()->ref);
        $this->assertFalse($this->enrolled());
    }

    public function test_the_preference_carries_what_mercado_pago_needs(): void {
        $body = client::preference_payload(150050, 'MXN', 'Física', 'r', 'https://lms.example/n', 'https://lms.example/b');
        $this->assertSame([
            'items' => [['title' => 'Física', 'quantity' => 1, 'currency_id' => 'MXN', 'unit_price' => 1500.5]],
            'external_reference' => 'r',
            'notification_url' => 'https://lms.example/n',
            'back_urls' => ['success' => 'https://lms.example/b', 'pending' => 'https://lms.example/b',
                'failure' => 'https://lms.example/b'],
            'auto_return' => 'approved',
        ], $body);
        $whole = client::preference_payload(5000000, 'COP', 'x', 'r', 'http://localhost/n', 'http://localhost/b');
        $this->assertSame(50000, $whole['items'][0]['unit_price'], 'Colombian pesos are sent without decimals.');
        $this->assertSame(['items', 'external_reference'], array_keys($whole), 'Addresses without HTTPS are refused there.');
    }

    public function test_an_approved_payment_enrols_the_student_once(): void {
        global $DB;
        $row = $this->started();
        $this->answers(['results' => [$this->payment($row, 'approved')]]);
        $sink = $this->redirectEvents();
        $after = checkout_manager::sync((int) $row->id);
        $received = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof \paygw_mpago\event\payment_received));
        $sink->close();
        $this->assertCount(1, $received);
        $this->assertEquals(1500.50, $received[0]->other['amount']);
        $this->assertNotEmpty($received[0]->get_description());
        $this->assertSame(checkout_manager::PAID, $after->status);
        $this->assertSame('20359978', $DB->get_field('paygw_mpago', 'remoteid', ['id' => $row->id]));
        $this->assertTrue($this->enrolled());
        $payment = $DB->get_record('payments', ['id' => $after->paymentid], '*', MUST_EXIST);
        $this->assertSame('mpago', $payment->gateway);
        $this->assertSame('MXN', $payment->currency);
        $this->assertEquals(1500.50, $payment->amount);
        // A second notification or return visit changes nothing and asks Mercado Pago nothing.
        checkout_manager::sync((int) $row->id, '20359978');
        $this->assertSame(1, $DB->count_records('payments'));
    }

    /**
     * Payments that must not give access, although Mercado Pago approved them.
     *
     * @return array[]
     */
    public static function wrong_payments(): array {
        return [
            'less money' => [['transaction_amount' => 1], true],
            'another currency' => [['currency_id' => 'COP'], true],
            'another checkout' => [['external_reference' => 'moodle-other'], false],
            'no amount' => [['transaction_amount' => null], true],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('wrong_payments')]
    /**
     * A payment for something else never enrols.
     *
     * @dataProvider wrong_payments
     * @param array $changes
     * @param bool $debugs
     */
    public function test_a_payment_for_something_else_is_not_delivered(array $changes, bool $debugs): void {
        $row = $this->started();
        $wrong = $this->payment($row, 'approved', $changes);
        // Once named by a notification, once only found by the search.
        $this->answers($wrong, ['results' => [$wrong]], ['results' => [$wrong]]);
        checkout_manager::sync((int) $row->id, '20359978');
        checkout_manager::sync((int) $row->id);
        if ($debugs) {
            $this->assertDebuggingCalledCount(2);
        }
        $this->assertNotSame(checkout_manager::PAID, checkout_manager::find($row->ref)->status);
        $this->assertFalse($this->enrolled());
    }

    public function test_a_rejected_card_can_be_followed_by_a_good_one(): void {
        $row = $this->started();
        $this->answers(['results' => []]);
        $this->assertSame(checkout_manager::PENDING, checkout_manager::sync((int) $row->id)->status);
        $rejected = $this->payment($row, 'rejected', ['id' => 1]);
        $this->answers(['results' => [$rejected]]);
        $this->assertSame(checkout_manager::FAILED, checkout_manager::sync((int) $row->id)->status);
        // The payer chose cash next: waiting again.
        $this->answers(['results' => [$this->payment($row, 'pending', ['id' => 2]), $rejected]]);
        $this->assertSame(checkout_manager::PENDING, checkout_manager::sync((int) $row->id)->status);
        // The approved payment counts wherever it is in the list.
        $this->answers(['results' => [$rejected, $this->payment($row, 'approved', ['id' => 2])]]);
        $this->assertSame(checkout_manager::PAID, checkout_manager::sync((int) $row->id)->status);
        $this->assertTrue($this->enrolled());
    }

    public function test_news_about_an_old_rejected_attempt_does_not_hide_the_good_one(): void {
        $row = $this->started();
        $rejected = $this->payment($row, 'rejected', ['id' => 1]);
        $this->answers($rejected, ['results' => [$this->payment($row, 'approved', ['id' => 2]), $rejected]]);
        $this->assertSame(checkout_manager::PAID, checkout_manager::sync((int) $row->id, '1')->status);
    }

    public function test_prices_mercado_pago_cannot_charge_are_refused(): void {
        $cases = [[10, 'EUR', 'error:currency'], [0.3, 'CLP', 'error:amount'], [50000.01, 'COP', 'error:amount']];
        foreach ($cases as [$cost, $currency, $error]) {
            try {
                checkout_manager::start('enrol_fee', 'fee', $this->priced($cost, $currency), (int) $this->student->id, 'x');
                $this->fail("Started a checkout for $cost $currency");
            } catch (\moodle_exception $e) {
                $this->assertSame($error, $e->errorcode);
            }
        }
        $this->assertEquals(5000000, $this->started(50000, 'COP')->amount);
        // Moodle itself shows and charges Chilean pesos rounded.
        $this->assertEquals(1100, $this->started(10.6, 'CLP')->amount);
    }

    public function test_a_notification_only_makes_us_read_the_payment(): void {
        $row = $this->started();
        $news = ['type' => 'payment', 'data_id' => '20359978'];
        $this->assertSame(400, webhook::handle('', $news, ''));
        $this->assertSame(200, webhook::handle('someone-else', $news, ''), 'Unknown references are acknowledged.');
        $this->assertSame(200, webhook::handle($row->ref, ['topic' => 'merchant_order', 'id' => '5'], ''));
        // A forged "approved" body does nothing: Mercado Pago itself still says pending.
        $pending = $this->payment($row, 'pending');
        $this->answers($pending, ['results' => [$pending]]);
        $forged = json_encode(['type' => 'payment', 'status' => 'approved', 'data' => ['id' => '20359978']]);
        $this->assertSame(200, webhook::handle($row->ref, [], $forged));
        $this->assertSame(checkout_manager::PENDING, checkout_manager::find($row->ref)->status);
        // Mercado Pago cannot be read: ask for the notification again.
        $this->answers(['message' => 'internal error', 'status' => 500], ['message' => 'internal error', 'status' => 500]);
        $this->assertSame(503, webhook::handle($row->ref, $news, ''));
        // The real one, read directly although the search does not list it yet.
        $this->answers($this->payment($row, 'approved'));
        $this->assertSame(200, webhook::handle($row->ref, $news, 'not json'));
        $this->assertTrue($this->enrolled());
    }

    public function test_the_older_notification_format_works_too(): void {
        $row = $this->started();
        $this->answers($this->payment($row, 'approved'));
        $this->assertSame(200, webhook::handle($row->ref, ['topic' => 'payment', 'id' => '20359978'], ''));
        $this->assertTrue($this->enrolled());
    }

    public function test_cash_paid_days_later_is_found_without_a_notification(): void {
        global $DB;
        $row = $this->started();
        $task = new \paygw_mpago\task\check_payments();
        $this->assertNotEmpty($task->get_name());
        $this->assertSame([], checkout_manager::unsettled(10), 'Just started: not asked again yet.');
        $DB->set_field('paygw_mpago', 'timechecked', time() - DAYSECS, ['id' => $row->id]);
        $old = $this->started();
        $DB->set_field('paygw_mpago', 'timechecked', time() - DAYSECS, ['id' => $old->id]);
        $DB->set_field('paygw_mpago', 'timecreated', time() - 40 * DAYSECS, ['id' => $old->id]);
        $this->assertSame([(int) $row->id], checkout_manager::unsettled(10), 'Forty days old: given up.');
        $this->answers(['results' => [$this->payment($row, 'approved')]]);
        $this->expectOutputRegex('/paid/');
        $task->execute();
        $this->assertTrue($this->enrolled());
        $this->assertSame([], checkout_manager::unsettled(10));
    }

    public function test_one_failing_checkout_does_not_stop_the_task(): void {
        global $DB;
        $first = $this->started();
        $second = $this->started();
        $DB->set_field('paygw_mpago', 'timechecked', time() - 2 * DAYSECS, ['id' => $first->id]);
        $DB->set_field('paygw_mpago', 'timechecked', time() - DAYSECS, ['id' => $second->id]);
        $this->answers(['message' => 'nope', 'status' => 500], ['results' => [$this->payment($second, 'approved')]]);
        $this->expectOutputRegex('/nope.*paid/s');
        (new \paygw_mpago\task\check_payments())->execute();
        $this->assertSame(checkout_manager::PAID, checkout_manager::find($second->ref)->status);
        // The one that failed goes to the back of the queue instead of blocking it.
        $this->assertSame([], checkout_manager::unsettled(10));
    }

    public function test_client_refuses_public_keys_bad_ids_and_errors(): void {
        $this->assertTrue(client::is_access_token(self::TOKEN));
        $this->assertTrue(client::is_access_token('TEST-1234567890123456-121900-0123456789abcdef-123456789'));
        $this->assertFalse(client::is_access_token('APP_USR-0c4e1b2a-5d3f-4e6a-9b8c-7d1e2f3a4b5c'), 'A public key.');
        $this->assertFalse(client::is_access_token(''));
        $this->assertFalse(client::is_access_token(self::TOKEN . "\r\nX-Other: 1"));
        $client = new client(self::TOKEN);
        try {
            $client->get_payment('1/../2');
            $this->fail('Accepted a malformed id');
        } catch (api_exception $e) {
            $this->assertStringContainsString('bad payment id', $e->getMessage());
        }
        $this->answers(['message' => 'invalid <b>token</b>', 'error' => 'bad_request', 'status' => 401]);
        try {
            $client->payments_for('x');
            $this->fail('An error was read as an empty list');
        } catch (api_exception $e) {
            $this->assertSame('Mercado Pago: invalid &lt;b&gt;token&lt;/b&gt;', $e->getMessage());
        }
        // An address that is not HTTPS is never followed.
        $this->answers(['id' => '1-abc', 'init_point' => 'javascript:alert(1)']);
        $this->expectException(api_exception::class);
        $client->create_preference(client::preference_payload(100, 'MXN', 'x', 'r', '', ''));
    }

    public function test_the_token_never_reaches_the_browser_and_is_kept_when_left_empty(): void {
        $this->setAdminUser();
        $gateway = (new \core_payment\account($this->accountid))->get_gateways()['mpago'];
        $data = ['persistent' => $gateway];
        $html = (new \core_payment\form\account_gateway(null, $data))->render();
        $this->assertStringNotContainsString(self::TOKEN, $html);
        $submit = function (string $token) use ($data) {
            \core_payment\form\account_gateway::mock_submit(['accountid' => $this->accountid, 'gateway' => 'mpago',
                'id' => $data['persistent']->get('id'), 'enabled' => 1, 'accesstoken' => $token]);
            return (new \core_payment\form\account_gateway(null, $data))->get_data();
        };
        $this->assertSame(self::TOKEN, json_decode($submit('')->config, true)['accesstoken']);
        $new = 'TEST-1234567890123456-121900-0123456789abcdef-123456789';
        $this->assertSame($new, json_decode($submit($new)->config, true)['accesstoken']);
        $this->assertNull($submit('APP_USR-0c4e1b2a-5d3f-4e6a-9b8c-7d1e2f3a4b5c'), 'A public key is refused.');
    }

    public function test_unpaid_checkouts_are_exported_and_deleted_with_the_user(): void {
        global $DB;
        $row = $this->started();
        $context = \context_user::instance($this->student->id);
        $provider = \paygw_mpago\privacy\provider::class;
        $this->assertEquals([$context->id], $provider::get_contexts_for_userid((int) $this->student->id)->get_contextids());
        $list = new \core_privacy\local\request\approved_contextlist($this->student, 'paygw_mpago', [$context->id]);
        $provider::export_user_data($list);
        $data = \core_privacy\local\request\writer::with_context($context)->get_data([get_string('pluginname', 'paygw_mpago')]);
        $this->assertSame($row->ref, $data->checkouts[0]['reference']);
        $this->assertSame('1500.50 MXN', $data->checkouts[0]['amount']);
        $provider::delete_data_for_user($list);
        $this->assertSame(0, $DB->count_records('paygw_mpago'));
    }

    public function test_through_the_hub_the_hub_saves_and_delivers(): void {
        global $DB;
        if (!class_exists(\paygw_payhub\hub::class)) {
            $this->markTestSkipped('The payment hub is not installed.');
        }
        $instance = $this->priced(1500.50, 'MXN');
        \core\plugininfo\paygw::enable_plugin('payhub', 1);
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $this->accountid, 'gateway' => 'payhub',
            'enabled' => 1, 'config' => json_encode(['use_mpago' => 1])]);
        $this->answers(['id' => '1-abc', 'init_point' => self::PAGE]);
        $url = \paygw_payhub\hub::start('enrol_fee', 'fee', $instance, (int) $this->student->id, 'mpago', 'mpago', 'Física');
        $this->assertSame(self::PAGE, $url);
        $row = $DB->get_record('paygw_mpago', ['itemid' => $instance], '*', MUST_EXIST);
        $this->assertSame('paygw_payhub', $row->owner);
        $this->answers(['results' => [$this->payment($row, 'approved')]]);
        $this->assertSame(checkout_manager::PAID, checkout_manager::sync((int) $row->id)->status);
        $this->assertTrue($this->enrolled());
        $this->assertSame('paid', $DB->get_field('paygw_payhub', 'status', ['reference' => $row->reference]));
    }
}
