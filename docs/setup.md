# Run Axis locally

The shortest path is a local MAMP installation with Apache, PHP 8.3 and MySQL 8.0. We tested PHP 8.3.14 and MySQL 8.0.40 on macOS. Use a disposable database and test services.

## 1. Prepare the application

- Place the project in a folder named `Axis` under the Apache document root. Enable `mod_rewrite`, allow [the project’s .htaccess](../.htaccess) and serve it at `http://localhost:8888/Axis/`. The router reads the folder name, and links use this exact path.
- Use a case-insensitive filesystem and MySQL table lookup. The PHP namespace and directory casing differ, and some report queries use lowercase table names. A default Linux installation can fail on both counts.
- Use Composer 2 and PHP with PDO MySQL, mbstring, GD, fileinfo, EXIF and cURL. Run the following from the project root with the same PHP version as Apache.

```sh
composer install
composer check-platform-reqs
```

Copy [.env.example](../.env.example) to `.env` in the project root if you do not already have one. [The database connection](../app/classes/Database.php) reads these values from the environment. Keep credentials out of Git. Use plain, unquoted `KEY=value` lines.

- Set `DB_NAME` to the new local database name. The examples use `Axis`.
- Set `DB_USER` and `DB_PASS` to a dedicated local MySQL account and its nonempty password. The application needs read and write access to the Axis database. Use a separate administrator for the imports below.
- For TCP, set `DB_HOST=127.0.0.1` and `DB_PORT` to your MySQL port. For a Unix socket, set `DB_SOCKET` to its absolute path instead. The socket takes priority. In MAMP this is often `/Applications/MAMP/tmp/mysql/mysql.sock`.

If you change the web port, adjust `BASE_URL` in [config.php](../config/config.php) and the optional integration URLs below. Use Apache with the supplied access rules so the database settings and admin templates stay private.

## 2. Import into an empty database

Use the MySQL 8 client for the same instance PHP connects to. In MAMP on macOS the executable may be at `/Applications/MAMP/Library/bin/mysql80/bin/mysql`. Specify the instance’s socket with `--socket` if needed.

These commands assume a local MySQL administrator and a new database called `Axis`. If a database with that name already exists, stop and use an isolated instance. Each file is intended for a single import.

```sh
mysql -u root -p -e "CREATE DATABASE Axis CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
mysql -u root -p Axis < database/schema.sql
mysql -u root -p Axis < database/catalogue.sql
mysql -u root -p Axis < database/images.sql
```

[Schema](../database/schema.sql) creates the tables, indexes and foreign keys. [Catalogue](../database/catalogue.sql) loads status codes, brands, categories, attributes, products, variants, vouchers and the homepage banner. [Images](../database/images.sql) loads the 54 product images as binary data. The image file is about 50 MiB, so use the command-line client.

For automatic stock release, install the [expiry procedure and event](../database/automation.sql) after the catalogue. This requires permission to create routines and events. You can skip this step for browsing.

```sh
mysql -u root -p Axis < database/automation.sql
mysql -u root -p Axis -e "SHOW VARIABLES LIKE 'event_scheduler'"
```

The event runs once a minute when the server scheduler is on. The script leaves that server-wide setting unchanged. With scheduling off, run `CALL expire_unpaid_orders(50)` manually in the local database to process up to 50 overdue orders.

## 3. Check the storefront

Open [the homepage](http://localhost:8888/Axis/home), choose **Shop Now** and open a product to inspect the variants. The storefront loads JavaScript, icons and styles from public CDNs. The footer embeds a Google map.

Run this query against the fresh database. Expect 30 products, 60 variants, 54 images and zero users, orders and payments.

```sql
SELECT (SELECT COUNT(*) FROM Product) AS products,
       (SELECT COUNT(*) FROM SKU) AS variants,
       (SELECT COUNT(*) FROM Image) AS images,
       (SELECT COUNT(*) FROM User) AS users,
       (SELECT COUNT(*) FROM Sales_Order) AS orders,
       (SELECT COUNT(*) FROM Payment) AS payments;
```

## 4. Try a local account

The seed has no default login. To explore the admin dashboard without email, generate a temporary password and its hash in a private terminal.

```sh
php -r '$p = bin2hex(random_bytes(16)); echo $p, PHP_EOL, password_hash($p, PASSWORD_DEFAULT), PHP_EOL;'
```

Keep the first line for login. Replace `<generated hash>` with the second line in a local MySQL session. Never save the password or account row in the seed.

```sql
INSERT INTO User (Username, Email, Password, Role, Status, EmailVerified)
VALUES ('Demo Admin', 'admin@example.test', '<generated hash>', 0, 1, 1);
```

Sign in at [admin login](http://localhost:8888/Axis/admin/login). A fresh dashboard has no sales. The [dashboard screenshot](screenshots/dashboard.png) uses temporary fictional orders.

For a shopper, repeat with a new password, another username and email, and role `1`. Use [customer login](http://localhost:8888/Axis/auth/login) and add a fictional delivery address. To check pricing, add two units of the RM 119.90 dumbbell variant and apply `FIT10`. The subtotal is RM 239.80. With a RM 23.98 discount and RM 25 delivery, the order total is RM 240.82. Stop before payment unless Stripe test mode is configured.

## 5. Optional services

Add only the integration settings you need to the same local `.env` file.

| Feature | Configuration |
| --- | --- |
| Stripe Checkout | Set `STRIPE_SECRET_KEY` to a test key, `STRIPE_CURRENCY` to `MYR` and `APP_BASE_URL` to the storefront URL without a trailing slash. For local events run `stripe listen --forward-to http://localhost:8888/Axis/payment/stripe-webhook` and put its signing secret in `STRIPE_WEBHOOK_SECRET`. |
| Google sign-in | Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI`. Register the exact callback `http://localhost:8888/Axis/auth/google-callback` with the provider. |
| Verification, recovery and receipts | Set the `MAIL_SMTP_*` and `MAIL_FROM_*` fields for an authenticated STARTTLS test mailbox. Use the SMTP provider’s port. |

The webhook handler processes `checkout.session.completed`, `checkout.session.expired` and `payment_intent.payment_failed`. A browser redirect alone does not verify payment. Keep real credentials, customer information and payment activity out of this local setup.
