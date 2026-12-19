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
$string['accesstoken_help'] = 'No Mercado Pago, abra Suas integrações, escolha sua aplicação e copie o Access Token. Com as credenciais de teste os pagamentos são de teste e nenhum dinheiro é movimentado; com as de produção são reais. Não use a Public Key. O país da conta define a moeda: defina o preço dos cursos nessa moeda.';
$string['back'] = 'Voltar';
$string['checkagain'] = 'Verificar novamente';
$string['defaulttitle'] = 'Pagamento de curso';
$string['error:accesstoken'] = 'Informe o Access Token da sua aplicação do Mercado Pago, não a Public Key.';
$string['error:amount'] = 'O Mercado Pago não pode cobrar este preço. Ele deve ser maior que zero, e preços em pesos colombianos não podem ter centavos.';
$string['error:api'] = 'Mercado Pago: {$a}';
$string['error:busy'] = 'Este pagamento está sendo verificado agora. Tente novamente em instantes.';
$string['error:currency'] = 'O Mercado Pago aceita ARS, BRL, CLP, COP, MXN, PEN e UYU. Preços em outras moedas não podem ser pagos com ele.';
$string['error:message'] = '{$a}';
$string['error:owner'] = 'O pagamento foi feito, mas {$a} não conseguiu registrá-lo. Fale com o administrador do site.';
$string['event:paymentfailed'] = 'Pagamento do Mercado Pago falhou';
$string['event:paymentreceived'] = 'Pagamento do Mercado Pago recebido';
$string['failed'] = 'O último pagamento não foi concluído. Você pode voltar e tentar novamente.';
$string['gatewaydescription'] = 'Cartões, transferências, boleto e saldo do Mercado Pago, na página do Mercado Pago.';
$string['gatewayname'] = 'Mercado Pago';
$string['needshttps'] = 'Este site não usa HTTPS, então o Mercado Pago não consegue trazer quem paga de volta nem avisar sobre os pagamentos. Nesse caso só a tarefa agendada os encontra.';
$string['notifications'] = 'Notificações';
$string['notifications_help'] = 'Não há nada para configurar: cada cobrança informa ao Mercado Pago para onde avisar sobre o pagamento.';
$string['paid'] = 'Pagamento recebido. Obrigado.';
$string['paywith'] = 'Pagar com Mercado Pago';
$string['pluginname'] = 'Mercado Pago';
$string['pluginname_desc'] = 'Receba pagamentos de cursos na Argentina, Brasil, Chile, Colômbia, México, Peru e Uruguai pelo Mercado Pago.';
$string['privacy:metadata:mpago'] = 'Para cobrar, o valor, uma descrição do que é pago e uma referência são enviados ao Mercado Pago. Quem paga informa seus dados na página do Mercado Pago, não no Moodle.';
$string['privacy:metadata:mpago:amount'] = 'O valor a pagar.';
$string['privacy:metadata:mpago:description'] = 'O que é pago.';
$string['privacy:metadata:mpago:reference'] = 'Uma referência aleatória a este pagamento no Moodle.';
$string['privacy:metadata:paygw_mpago'] = 'Cobranças do Mercado Pago iniciadas neste site.';
$string['privacy:metadata:paygw_mpago:amount'] = 'O valor cobrado.';
$string['privacy:metadata:paygw_mpago:ref'] = 'A referência enviada ao Mercado Pago.';
$string['privacy:metadata:paygw_mpago:remoteid'] = 'O número do pagamento no Mercado Pago.';
$string['privacy:metadata:paygw_mpago:status'] = 'Se a cobrança está pendente, paga ou falhou.';
$string['privacy:metadata:paygw_mpago:timecreated'] = 'Quando a cobrança foi iniciada.';
$string['privacy:metadata:paygw_mpago:userid'] = 'A pessoa que paga.';
$string['redirectnote'] = 'A forma de pagamento é escolhida na página do Mercado Pago: cartão, transferência, boleto ou saldo do Mercado Pago, conforme o país.';
$string['secretsaved'] = 'Salvo. Deixe em branco para manter.';
$string['task:checkpayments'] = 'Verificar cobranças do Mercado Pago não pagas';
$string['waiting'] = 'O Mercado Pago ainda não confirmou este pagamento. Com cartão leva alguns segundos. Boleto e transferências podem demorar mais: você terá acesso quando o Mercado Pago confirmar o pagamento e pode fechar esta página.';
