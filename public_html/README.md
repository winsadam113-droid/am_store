# A.M STORE — local setup

A responsive PHP/MySQL streetwear shop for XAMPP or Ubuntu. It includes a product catalog, front/back views, session shopping bag, cash-on-delivery checkout, transactional stock updates, one-time admin setup, product management, image uploads, order management, and sales totals.

## Run on XAMPP (Windows)
1. Install/start Apache and MySQL in the XAMPP Control Panel.
2. Put this project folder under `C:\xampp\htdocs\am-store` (or configure an Apache virtual host for the current folder).
3. Open phpMyAdmin, create/select an empty `am_store` database, and import `database.sql` (the file intentionally does not run `CREATE DATABASE`, which is blocked by many shared hosts).
4. If your database credentials differ from XAMPP defaults, edit `APP_ENV`, `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` at the top of `includes/bootstrap.php`. Keep `APP_ENV=production` online so a MySQL outage never silently stores orders in SQLite.
5. Visit `http://localhost/am-store/`. Create the first admin at `/admin/setup.php`, choosing a strong unique password. After the account exists, setup is automatically disabled; sign in at `/admin/login.php`.

## Run on Ubuntu
Install Apache, PHP (including `php-mysql` and `php-mbstring`), and MySQL/MariaDB. Place the project in your site's document root, create/import the database using phpMyAdmin or `mysql`, set the credentials in `includes/bootstrap.php`, and ensure Apache can write to `uploads/`. Browse to the configured site URL and create the first admin at `/admin/setup.php`.

## Product images and catalog
The home and hoodie collection show the supplied product mockups directly, even before MySQL is connected. The hoodie range is **Hell**, **Paradise V1**, and **Paradise V2**, shown at the price stored for each product (590 MAD in the starter SQL) and available in sizes M, L, and XL, in black and white. The seed catalog uses the graphic artwork in `designs/` and the garment mockups in `New folder/`. Add and edit products, set prices, sizes, colors, and stock from the admin dashboard. Admin uploads support JPG, PNG, or WebP up to 5 MB; files are stored under `uploads/`. The supplied black/white garment mockups live in `New folder/` and are used in the collection preview. Products can be hidden from the public catalog with the Remove action (order history remains intact).

## Orders and settings
Orders placed with MySQL enabled are saved in MySQL; local preview uses the private SQLite file when MySQL is unavailable. You can review customer information, selected product/size/color, and status in the admin dashboard. First open `/admin/setup.php` once to create your private admin login, then manage orders at `/admin/login.php`. Each saved order attempts an email notification to the configured `ORDER_NOTIFICATION_EMAIL` address in `includes/bootstrap.php`. The PHP host must have outbound email/`mail()` configured; on many hosts SMTP must be configured with the provider or a mail library. An email-send failure does not discard the saved order. Contact form messages are persisted to `contact_messages`.

The storefront displays product sold counts only from non-cancelled order line quantities in the database. It does not add synthetic sales. Delivery is free on every order; no minimum purchase threshold applies.

When MySQL is unavailable, local preview can use `storage/am_store.sqlite` if PHP has `pdo_sqlite`; it is initialized with the three hoodie products and saves orders locally. Do not use the SQLite fallback as a production setup. Keep the storage directory private and use the MySQL database for deployment.

## Production readiness checklist

- Use a PHP 8.1+ cPanel host with MySQL/MariaDB, HTTPS, writable `uploads/`, and outbound SMTP/mail support.
- Import `database.sql` after selecting the target database; it is safe to re-import starter products on a fresh schema because the seed uses `INSERT IGNORE` and product names/categories are unique.
- Upload the contents of `public_html/`, not the outer project folder. Keep `storage/` and local SQLite out of production.
- Set the cPanel database credentials in `includes/bootstrap.php`, create the first admin, then remove/restrict `admin/setup.php`.
- Place the domain behind Cloudflare DNS only after the hosting URL works. Enable HTTPS and then Cloudflare Full (strict).
- Test one real small COD order, the admin order row, stock decrement, cancellation/stock restoration, and notification delivery before advertising the URL.

For Cloudflare/DNS and cPanel deployment, follow [CLOUDFLARE-PHP-DEPLOY.md](CLOUDFLARE-PHP-DEPLOY.md). Do not run `npx wrangler deploy` for this PHP project; use a PHP/MySQL host and point Cloudflare DNS at it.
