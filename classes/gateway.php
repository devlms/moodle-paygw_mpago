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

namespace paygw_mpago;

/**
 * Mercado Pago (Latin America): cards, transfers, cash and the Mercado Pago wallet on Mercado Pago's page.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {
    /**
     * One currency per country: Argentina, Brazil, Chile, Colombia, Mexico, Peru and Uruguay.
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return ['ARS', 'BRL', 'CLP', 'COP', 'MXN', 'PEN', 'UYU'];
    }

    /**
     * The access token. Mercado Pago gets our address with each checkout, so nothing is set up there.
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        \MoodleQuickForm::registerElementType(
            'paygw_mpago_secret',
            __DIR__ . '/form/secret_element.php',
            form\secret_element::class
        );
        $saved = $form->get_gateway_persistent()->get_configuration();
        $attributes = !empty($saved['accesstoken']) ? ['placeholder' => get_string('secretsaved', 'paygw_mpago')] : [];
        $mform = $form->get_mform();
        $mform->addElement('paygw_mpago_secret', 'accesstoken', get_string('accesstoken', 'paygw_mpago'), $attributes);
        $mform->setType('accesstoken', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('accesstoken', 'accesstoken', 'paygw_mpago');
        $note = get_string('notifications_help', 'paygw_mpago');
        if (!str_starts_with((new \moodle_url('/'))->out(false), 'https://')) {
            $note .= ' ' . get_string('needshttps', 'paygw_mpago');
        }
        $mform->addElement('static', 'notifications', get_string('notifications', 'paygw_mpago'), $note);
    }

    /**
     * An access token is needed once the gateway is on.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors
     */
    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if (!empty($data->enabled) && !api\client::is_access_token((string) ($data->accesstoken ?? ''))) {
            $errors['accesstoken'] = get_string('error:accesstoken', 'paygw_mpago');
        }
    }
}
