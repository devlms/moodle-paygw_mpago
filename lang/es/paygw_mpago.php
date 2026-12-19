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
$string['accesstoken_help'] = 'En Mercado Pago, abra Tus integraciones, elija su aplicación y copie el Access Token. Con las credenciales de prueba los pagos son de prueba y no se mueve dinero; con las de producción son reales. No use la Public Key. El país de la cuenta decide la moneda: ponga el precio de los cursos en esa moneda.';
$string['back'] = 'Volver';
$string['checkagain'] = 'Comprobar de nuevo';
$string['defaulttitle'] = 'Pago de curso';
$string['error:accesstoken'] = 'Escriba el Access Token de su aplicación de Mercado Pago, no la Public Key.';
$string['error:amount'] = 'Mercado Pago no puede cobrar este precio. Debe ser mayor que cero, y los precios en pesos colombianos no pueden tener decimales.';
$string['error:api'] = 'Mercado Pago: {$a}';
$string['error:busy'] = 'Este pago se está comprobando ahora mismo. Inténtelo de nuevo en un momento.';
$string['error:currency'] = 'Mercado Pago acepta ARS, BRL, CLP, COP, MXN, PEN y UYU. Los precios en otras monedas no se pueden pagar con él.';
$string['error:message'] = '{$a}';
$string['error:owner'] = 'El pago se realizó, pero {$a} no pudo registrarlo. Contacte con el administrador del sitio.';
$string['event:paymentfailed'] = 'Pago de Mercado Pago fallido';
$string['event:paymentreceived'] = 'Pago de Mercado Pago recibido';
$string['failed'] = 'El último pago no se completó. Puede volver e intentarlo de nuevo.';
$string['gatewaydescription'] = 'Tarjetas, transferencias, efectivo y saldo de Mercado Pago, en la página de Mercado Pago.';
$string['gatewayname'] = 'Mercado Pago';
$string['needshttps'] = 'Este sitio no usa HTTPS, así que Mercado Pago no puede devolver aquí a quien paga ni avisar de los pagos. En ese caso solo los encuentra la tarea programada.';
$string['notifications'] = 'Notificaciones';
$string['notifications_help'] = 'No hay nada que configurar: cada cobro le indica a Mercado Pago dónde avisar del pago.';
$string['paid'] = 'Pago recibido. Gracias.';
$string['paywith'] = 'Pagar con Mercado Pago';
$string['pluginname'] = 'Mercado Pago';
$string['pluginname_desc'] = 'Cobre cursos en Argentina, Brasil, Chile, Colombia, México, Perú y Uruguay con Mercado Pago.';
$string['privacy:metadata:mpago'] = 'Para cobrar, se envían a Mercado Pago el importe, una descripción de lo que se paga y una referencia. Quien paga escribe sus datos en la página de Mercado Pago, no en Moodle.';
$string['privacy:metadata:mpago:amount'] = 'El importe a pagar.';
$string['privacy:metadata:mpago:description'] = 'Lo que se paga.';
$string['privacy:metadata:mpago:reference'] = 'Una referencia aleatoria a este pago en Moodle.';
$string['privacy:metadata:paygw_mpago'] = 'Cobros de Mercado Pago iniciados en este sitio.';
$string['privacy:metadata:paygw_mpago:amount'] = 'El importe cobrado.';
$string['privacy:metadata:paygw_mpago:ref'] = 'La referencia enviada a Mercado Pago.';
$string['privacy:metadata:paygw_mpago:remoteid'] = 'El número del pago en Mercado Pago.';
$string['privacy:metadata:paygw_mpago:status'] = 'Si el cobro está pendiente, pagado o fallido.';
$string['privacy:metadata:paygw_mpago:timecreated'] = 'Cuándo se inició el cobro.';
$string['privacy:metadata:paygw_mpago:userid'] = 'La persona que paga.';
$string['redirectnote'] = 'La forma de pago se elige en la página de Mercado Pago: tarjeta, transferencia, efectivo o saldo de Mercado Pago, según el país.';
$string['secretsaved'] = 'Guardado. Déjelo vacío para conservarlo.';
$string['task:checkpayments'] = 'Comprobar los cobros de Mercado Pago sin pagar';
$string['waiting'] = 'Mercado Pago aún no ha confirmado este pago. Con tarjeta tarda unos segundos. El efectivo y las transferencias pueden tardar más: tendrá acceso cuando Mercado Pago confirme el pago y puede cerrar esta página.';
