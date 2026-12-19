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
 * Strings for paygw_mpago.
 *
 * @package    paygw_mpago
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesstoken'] = 'Access token';
$string['accesstoken_help'] = 'In Mercado Pago, open Your integrations, choose your application and copy the access token. The test credentials take test payments, where no money moves; the production credentials take real ones. Do not use the public key. The account\'s country decides the currency: price your courses in that currency.';
$string['back'] = 'Back';
$string['checkagain'] = 'Check again';
$string['defaulttitle'] = 'Course payment';
$string['error:accesstoken'] = 'Enter the access token of your Mercado Pago application, not the public key.';
$string['error:amount'] = 'Mercado Pago cannot charge this price. It must be more than zero, and prices in Colombian pesos must be whole numbers.';
$string['error:api'] = 'Mercado Pago: {$a}';
$string['error:busy'] = 'This payment is being checked right now. Try again in a moment.';
$string['error:currency'] = 'Mercado Pago takes ARS, BRL, CLP, COP, MXN, PEN and UYU. Prices in other currencies cannot be paid with it.';
$string['error:message'] = '{$a}';
$string['error:owner'] = 'The payment went through, but {$a} could not record it. Contact the site administrator.';
$string['event:paymentfailed'] = 'Mercado Pago payment failed';
$string['event:paymentreceived'] = 'Mercado Pago payment received';
$string['failed'] = 'The last payment did not go through. You can go back and try again.';
$string['gatewaydescription'] = 'Cards, transfers, cash and Mercado Pago balance, on Mercado Pago\'s page.';
$string['gatewayname'] = 'Mercado Pago';
$string['needshttps'] = 'This site does not use HTTPS, so Mercado Pago can neither send payers back here nor report payments. Payments are then only found by the scheduled task.';
$string['notifications'] = 'Notifications';
$string['notifications_help'] = 'Nothing to set up: each checkout tells Mercado Pago where to report the payment.';
$string['paid'] = 'Payment received. Thank you.';
$string['paywith'] = 'Pay with Mercado Pago';
$string['pluginname'] = 'Mercado Pago';
$string['pluginname_desc'] = 'Take course payments in Argentina, Brazil, Chile, Colombia, Mexico, Peru and Uruguay through Mercado Pago.';
$string['privacy:metadata:mpago'] = 'To take a payment, the amount, a description of what is paid for and a reference are sent to Mercado Pago. The payer enters their details on Mercado Pago\'s page, not in Moodle.';
$string['privacy:metadata:mpago:amount'] = 'The amount to pay.';
$string['privacy:metadata:mpago:description'] = 'What is paid for.';
$string['privacy:metadata:mpago:reference'] = 'A random reference to this payment in Moodle.';
$string['privacy:metadata:paygw_mpago'] = 'Mercado Pago checkouts started on this site.';
$string['privacy:metadata:paygw_mpago:amount'] = 'The amount charged.';
$string['privacy:metadata:paygw_mpago:ref'] = 'The reference sent to Mercado Pago.';
$string['privacy:metadata:paygw_mpago:remoteid'] = 'The payment number at Mercado Pago.';
$string['privacy:metadata:paygw_mpago:status'] = 'Whether the checkout is pending, paid or failed.';
$string['privacy:metadata:paygw_mpago:timecreated'] = 'When the checkout was started.';
$string['privacy:metadata:paygw_mpago:userid'] = 'The person paying.';
$string['redirectnote'] = 'You choose how to pay on Mercado Pago\'s page: card, transfer, cash or Mercado Pago balance, depending on your country.';
$string['secretsaved'] = 'Saved. Leave empty to keep it.';
$string['task:checkpayments'] = 'Check unpaid Mercado Pago checkouts';
$string['waiting'] = 'Mercado Pago has not confirmed this payment yet. A card takes a few seconds. Cash and transfers can take longer: you get access once Mercado Pago confirms the payment, and you can close this page.';
