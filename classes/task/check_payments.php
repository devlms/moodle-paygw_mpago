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

namespace paygw_mpago\task;

use paygw_mpago\local\checkout_manager;

/**
 * Looks again at checkouts that are not paid yet.
 *
 * Cash payments and transfers arrive hours or days after the payer left the site. Mercado Pago normally tells us,
 * but a notification can be lost (site down, firewall), and then nobody would enrol the learner.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_payments extends \core\task\scheduled_task {
    /** @var int Checkouts per run. */
    private const BATCH = 200;

    /**
     * Name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:checkpayments', 'paygw_mpago');
    }

    /**
     * Run.
     */
    public function execute() {
        foreach (checkout_manager::unsettled(self::BATCH) as $id) {
            try {
                $status = checkout_manager::sync($id)->status;
                if ($status === checkout_manager::PAID) {
                    mtrace("Checkout $id: paid");
                }
            } catch (\moodle_exception $e) {
                // One account with a bad token must not stop the others.
                mtrace("Checkout $id: " . $e->getMessage());
            }
        }
    }
}
