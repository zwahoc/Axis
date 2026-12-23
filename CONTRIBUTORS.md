# Selected contributions

We built Axis as a university team project. This repository is a fresh snapshot, so its Git history does not reflect the original division of work. These notes highlight two contributors and the parts of the application they worked on together.

## Jeremy Chin · [@zwahoc](https://github.com/zwahoc)

- Set up the PHP project structure and the first version of the [router](app/helpers/Router.php).
- Built the [catalogue and variant logic](app/services/ProductServices.php), product pages, shopping cart and voucher calculations.
- Connected [order creation](app/services/OrderServices.php) to stock reservations, [Stripe Checkout](app/services/PaymentServices.php), payment notifications and order history. Added the database task that releases stock after an unpaid order expires.

## [Wa1tonGan](https://github.com/Wa1tonGan)

- Created the storefront theme, shared navigation, homepage layout and admin interface.
- Implemented [account authentication](app/services/AuthServices.php), [Google sign-in](app/services/GoogleAuthService.php), password recovery, address management and session checks.
- Built management screens for users, banners, products, orders and promotions, and contributed to the reporting interface.

## Shared work

The product editor connects the admin interface to catalogue and variant operations. The [admin product page](pages/admin/manage_products.php) and [product controller](app/controllers/ProductController.php) show both sides of that workflow.
