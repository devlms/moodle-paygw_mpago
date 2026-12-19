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

/**
 * What Mercado Pago posts when a payment changes: ?ref=OURS&type=payment&data.id=ID, or the older ?topic=payment&id=ID.
 *
 * The post is never trusted. It only names a payment; we then read that payment from Mercado Pago with our own
 * token. A forged post can therefore make us look again, but never mark anything paid.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class webhook {
    /**
     * Handle one post and say which HTTP status to answer.
     *
     * @param string $ref Our reference, from the address we gave Mercado Pago.
     * @param array $query The other query parameters; PHP writes data.id as data_id.
     * @param string $body The raw request body.
     * @return int 200, 400 or 503
     */
    public static function handle(string $ref, array $query, string $body): int {
        if ($ref === '') {
            return 400;
        }
        $data = json_decode($body, true);
        $data = is_array($data) ? $data : [];
        $row = checkout_manager::find($ref);
        $kind = self::text($query['type'] ?? $query['topic'] ?? $data['type'] ?? $data['topic'] ?? '');
        if (!$row || $kind !== 'payment') {
            // Not ours, or about something else (an order, a claim): acknowledge, so it is not sent again.
            return 200;
        }
        $inner = is_array($data['data'] ?? null) ? $data['data'] : [];
        $id = self::text($query['data_id'] ?? $query['id'] ?? $inner['id'] ?? '');
        try {
            checkout_manager::sync((int) $row->id, $id);
        } catch (\moodle_exception $e) {
            // Mercado Pago tries again when it does not get a 2xx.
            return 503;
        }
        return 200;
    }

    /**
     * A value from outside as text; anything that is not text or a number becomes empty.
     *
     * @param mixed $value
     * @return string
     */
    private static function text(mixed $value): string {
        return is_string($value) || is_int($value) ? (string) $value : '';
    }
}
