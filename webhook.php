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

/**
 * Mercado Pago posts here when a payment changes.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Called by Mercado Pago's servers: no session, no login.
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing

use paygw_mpago\local\webhook;

$query = [];
foreach (['type', 'topic', 'data_id', 'id'] as $name) {
    $value = optional_param($name, null, PARAM_ALPHANUMEXT);
    if ($value !== null) {
        $query[$name] = $value;
    }
}
$status = webhook::handle(
    optional_param('ref', '', PARAM_ALPHANUMEXT),
    $query,
    (string) file_get_contents('php://input')
);
http_response_code($status);
echo $status === 200 ? 'ok' : 'refused';
