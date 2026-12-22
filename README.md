# Mercado Pago for Moodle

[![CI](https://github.com/devlms/moodle-paygw_mpago/actions/workflows/ci.yml/badge.svg)](https://github.com/devlms/moodle-paygw_mpago/actions/workflows/ci.yml)
[![Maturity](https://img.shields.io/badge/maturity-alpha-orange)](version.php)
[![Sponsor](https://img.shields.io/badge/sponsor-this%20plugin-2438ff)](https://devlms.com/sponsors/?plugin=paygw_mpago)

A Moodle payment gateway for [Mercado Pago](https://www.mercadopago.com): learners in Argentina, Brazil, Chile, Colombia, Mexico, Peru and Uruguay pay course fees on Mercado Pago's page, with the methods Mercado Pago offers in their country. Works with any Moodle feature that takes payments, such as enrolment on payment.

It works on its own, and also as a provider of the DevLMS payment hub, which offers local and international gateways at one checkout. DevLMS is not affiliated with Mercado Pago.

| Feature | Status |
| --- | --- |
| Payer pays on Mercado Pago's page (Checkout Pro) | Done |
| ARS, BRL, CLP, COP, MXN, PEN and UYU. Your Mercado Pago account's country decides which one you can use | Done |
| Test and live mode, set by the access token | Done |
| Every payment confirmed by reading it from Mercado Pago; a notification or redirect alone never gives access | Done |
| Cash and transfers paid later: enrolled when Mercado Pago confirms, with a scheduled check if a notification is lost | Done |
| Each payment delivered once, whichever confirmation arrives first | Done |
| A rejected card can be followed by another attempt | Done |
| The access token is never shown again after saving | Done |
| English, Spanish and Brazilian Portuguese | Done |
| Privacy API: checkouts exported and deleted | Done |
| Refunds from Moodle | Not yet. Refund from Mercado Pago; the learner stays enrolled until you remove them. |
| Subscriptions | Not yet |

![What the payer sees: the price and one button to Mercado Pago.](docs/screenshots/checkout.png)

## Set up

1. Install the plugin in `payment/gateway/mpago` and finish the upgrade.
2. Site administration > Plugins > Payment gateways: enable Mercado Pago.
3. In Mercado Pago, open Your integrations, create an application for Checkout Pro and copy its access token (not the public key).
4. Site administration > Payments > Payment accounts: open an account, then Mercado Pago. Paste the access token and enable it.
5. Price the course in your account's currency (for example with Enrolment on payment) and choose that payment account.

Your site must use HTTPS: Mercado Pago only sends payers and notifications to HTTPS addresses.

Use the test credentials first: they take test payments, where no money moves. Mercado Pago does not send notifications for payments made with test credentials, so a test is confirmed when the payer comes back or by the scheduled task.

This is an alpha release. The automated tests use the API responses in Mercado Pago's documentation; we have not yet run it with a real Mercado Pago account. Make a full test payment before you sell, and [tell us](https://github.com/devlms/moodle-paygw_mpago/issues) if something goes wrong.

Step by step: [English](https://devlms.com/payment-gateways/mercado-pago-moodle/), [español](https://devlms.com/es/payment-gateways/mercado-pago-moodle/).

## Requirements

Moodle 4.5 to 5.3, cron running, HTTPS. A Mercado Pago seller account.

## How it works

The payer chooses Mercado Pago in Moodle's payment window and goes to a checkout for the exact price. When they come back, when Mercado Pago reports a payment, or when the scheduled task runs (every six hours, for 35 days), the plugin reads the payment from Mercado Pago's API with your access token. Only an approved payment, for the same checkout, amount and currency, enrols the learner.

Mercado Pago receives the price, the description of what is paid for and a random reference. The learner's name and email are not sent.

Prices in Colombian pesos must be whole numbers.

## Sponsors

<!-- sponsors:start -->
No sponsors yet. [Sponsor this plugin](https://devlms.com/sponsors/?plugin=paygw_mpago): your name or logo, with a link to your site, goes here and on [devlms.com/sponsors](https://devlms.com/sponsors/).
<!-- sponsors:end -->

## Licence

GPL v3 or later. Built by [DevLMS](https://devlms.com), who build custom Moodle plugins and payment integrations. [Get a quote](https://devlms.com/#quote).
