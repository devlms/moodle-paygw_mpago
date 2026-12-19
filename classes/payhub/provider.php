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

namespace paygw_mpago\payhub;

use paygw_mpago\gateway;
use paygw_mpago\local\checkout_manager;
use paygw_payhub\request;

defined('MOODLE_INTERNAL') || die();

// The hub is optional: without it this class is not declared at all, so loading the file never fails.
if (!interface_exists(\paygw_payhub\provider::class)) {
    return;
}

/**
 * Lets the DevLMS payment hub offer Mercado Pago. Only the hub loads this class.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \paygw_payhub\provider {
    /**
     * Gateway name.
     *
     * @return string
     */
    public static function name(): string {
        return 'mpago';
    }

    /**
     * Cards, transfers and cash in seven countries of Latin America.
     *
     * @return string
     */
    public static function region(): string {
        return self::LOCAL;
    }

    /**
     * One currency per country.
     *
     * @return string[]
     */
    public static function currencies(): array {
        return gateway::get_supported_currencies();
    }

    /**
     * One method: the payer chooses on Mercado Pago's page.
     *
     * @param array $config
     * @return string[]
     */
    public static function methods(array $config): array {
        return ['mpago' => get_string('gatewayname', 'paygw_mpago')];
    }

    /**
     * Start a checkout for the hub; the confirmation goes back to the hub.
     *
     * @param request $request
     * @return string
     */
    public static function start(request $request): string {
        return checkout_manager::start(
            $request->component,
            $request->paymentarea,
            $request->itemid,
            $request->userid,
            $request->description,
            'paygw_payhub',
            $request->reference,
            $request->amount
        );
    }
}
