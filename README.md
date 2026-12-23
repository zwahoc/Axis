<h1 align="center">Axis</h1>

<p align="center"><strong>Compare gym equipment by weight, size and price, then reserve the exact variant at checkout.</strong></p>

<p align="center">
  <img alt="PHP 8.3.14" src="https://img.shields.io/badge/PHP-8.3.14-777BB4">
  <img alt="MySQL 8.0.40" src="https://img.shields.io/badge/MySQL-8.0.40-00758F">
  <img alt="Apache 2.4.62" src="https://img.shields.io/badge/Apache-2.4.62-CB202E">
  <img alt="Composer 2.9.5" src="https://img.shields.io/badge/Composer-2.9.5-885630">
  <a href="composer.lock"><img alt="Stripe PHP SDK 19.0.0" src="https://img.shields.io/badge/Stripe%20PHP-19.0.0-635BFF"></a>
  <a href="docs/setup.md"><img alt="Tested on macOS" src="https://img.shields.io/badge/tested%20on-macOS-555"></a>
  <a href="LICENSE"><img alt="MIT licence" src="https://img.shields.io/badge/licence-MIT-2ea44f"></a>
</p>

![Axis storefront with a runner on a treadmill and a Shop Now button leading to the catalogue](docs/screenshots/home.png)

A shop can have plenty of 10 kg dumbbells and no 5 kg pairs left. We built Axis as a university team project so shoppers can see which weights are available and staff can track each variant through checkout.

**Project status** — This coursework snapshot is no longer maintained. It is intended for local exploration.

| [Shopper view](docs/screenshots/products.png) | [Staff view](docs/screenshots/dashboard.png) |
| :---: | :---: |
| [![Catalogue with search, category and brand filters, and a price range for each product](docs/screenshots/products.png)](docs/screenshots/products.png) | [![Dashboard with order status, revenue and best-selling products for a fictional store](docs/screenshots/dashboard.png)](docs/screenshots/dashboard.png) |
| Filter 30 products and compare 60 variants. | Track orders and sales. All figures shown are fictional. |

**Jeremy Chin** built the catalogue, cart, order flow and Stripe integration. **Wa1tonGan** built the storefront theme, sign-in flows and admin tools. [See selected contributions](CONTRIBUTORS.md).

## Why reserve stock before payment?

If two shoppers want the last pair, waiting for payment confirmation could let both start paying for it. Axis reserves the pair when the order is created. The trade-off is that an abandoned checkout temporarily ties up stock.

1. **Reserve.** [The order service](app/services/OrderServices.php) checks the cart and address, applies any voucher and calculates delivery. A single MySQL transaction saves the order and prices, [deducts stock if enough remains](app/classes/Product.php) and clears the cart.
2. **Confirm.** [The payment service](app/services/PaymentServices.php) starts Stripe Checkout. When a signed webhook reports payment, Axis checks the order’s status and expiry before marking it paid.
3. **Release.** The default reservation lasts 15 minutes. With the [MySQL event](database/automation.sql) installed and scheduling enabled, a job checks every minute for overdue unpaid orders and returns their stock.

<details>
<summary>Trace a request through the PHP application</summary>

[The entry point](index.php) loads the [router](app/helpers/Router.php), which reads route attributes on controller methods and checks the [access rules](config/protected-routes.php). For example, `POST /Axis/order/api/create` reaches the [order controller](app/controllers/OrderController.php). The controller passes the shopper’s session identity and checkout details to the [order service](app/services/OrderServices.php). The service reads the cart and updates MySQL through [PDO data access classes](app/classes). The controller returns the order reference and expiry as JSON.

</details>

## Try the catalogue locally

Browsing requires a local database. You can explore the catalogue without a shopper account or external API keys. The shortest tested setup uses macOS, Apache with URL rewriting, PHP 8.3, Composer 2 and MySQL 8.0. Use case-insensitive file and table lookups.

1. Place the project in an `Axis` folder under the Apache document root. Run `composer install` there and [configure the database in `.env`](docs/setup.md#1-prepare-the-application).
2. [Import the schema, catalogue and images](docs/setup.md#2-import-into-an-empty-database) in that order into an empty local database.
3. Open [the local storefront](http://localhost:8888/Axis/home), choose **Shop Now** and search for **Hex Rubber Dumbbells**. Compare the 5 kg and 10 kg pairs.

The seed contains no accounts or orders. [Create a temporary shopper or admin](docs/setup.md#4-try-a-local-account) to explore checkout or the dashboard. [Configure test services](docs/setup.md#5-optional-services) for Stripe, Google sign-in or email.

## What we verified locally

We used PHP 8.3.14 and MySQL 8.0.40 on macOS with a disposable database and fictional accounts. The checkout test stopped before contacting Stripe.

| Check | Observed result |
| --- | --- |
| Fresh import | 30 products, 60 variants, 54 product images and zero users, orders or payments. |
| Storefront and admin | **Shop Now** opened the catalogue. Shopper and admin sign-in both worked. |
| Admin access | Shoppers could use the cart but could not open the admin dashboard or read its metrics. Admins could access both dashboard views. |
| Two 5 kg pairs at RM 119.90 each | The `FIT10` voucher took RM 23.98 off RM 239.80. Delivery added RM 25, bringing the order to **RM 240.82**. |
| Unpaid order | Stock fell from **40 to 38** and the cart emptied. After we marked the reservation overdue and ran the expiry procedure manually, stock returned to **40**. A second run left it at **40**. |

Run `php tests/access.php` to repeat the [route permission checks](tests/access.php) without a database. We did not test automatic scheduling, Stripe payments, Google sign-in, email or PDF delivery.

## Licence and media

The project code is available under the [MIT licence](LICENSE). Dependencies retain [their own licences](composer.lock). The product images and homepage banner are AI-generated. The screenshots show the running application with demonstration data.
