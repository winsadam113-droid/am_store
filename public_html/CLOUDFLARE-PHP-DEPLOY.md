# A.M STORE — Cloudflare + PHP deployment

## Important
This project is a PHP/MySQL application. Cloudflare Pages and `npx wrangler deploy` are for static files or Workers; they do not execute `index.php`, PHP sessions, PDO, MySQL queries, uploads, or the admin dashboard. Do not deploy this repository with `npx wrangler deploy`.

## Correct deployment
Use the PHP/MySQL hosting plan (cPanel) you have. Cloudflare can still manage the domain and DNS.

1. In cPanel, create a MySQL database and a database user. Grant the user all privileges on that database.
2. Open phpMyAdmin in cPanel, select the new database, and import `database.sql`. The file contains tables and starter products only; it does not run `CREATE DATABASE`, which is commonly restricted on shared hosting.
3. Upload the project files to the hosting document root, normally `public_html`. Upload the `designs/`, `New folder/`, `css/`, `js/`, `includes/`, `admin/`, and `uploads/` directories too.
4. Edit `includes/bootstrap.php` and keep `APP_ENV` as `production`, then replace the local database values with the cPanel values:
   - `DB_HOST`: usually `localhost` (use the host's value if different)
   - `DB_NAME`: the full cPanel database name, often prefixed with your account name
   - `DB_USER`: the full cPanel database user
   - `DB_PASS`: the database user's password
5. Open your hosting URL. Visit `/admin/setup.php` once and create the administrator account, then use `/admin/login.php`.
6. Verify a product page, add-to-bag, checkout, and the admin order list. Delivery is free on every order.
7. Delete or restrict `admin/setup.php` after the first administrator is created. Keep `storage/` private and do not deploy `storage/am_store.sqlite` as the production database.

## Email notifications
The application attempts to notify `winsadam113@gmail.com` after an order is saved. PHP `mail()` only works when the host has outbound mail configured. If the host requires SMTP, configure the host's SMTP/mail library and sender domain; a local XAMPP `localhost:25` setup will not deliver mail by itself. The checkout will show when PHP's transport rejects the notification, while the order remains saved in the dashboard.

## Put the domain behind Cloudflare
After the PHP site works on its hosting URL:

1. Add the domain to Cloudflare.
2. Copy the nameservers Cloudflare gives you into the domain registrar.
3. In Cloudflare DNS, point the root `@` record to the PHP host's IP address and add `www` as a CNAME to the root domain if your host requires it.
4. Use **DNS only** while verifying the hosting connection if your provider does not support Cloudflare proxying. Enable the orange-cloud proxy only after the site works normally.
5. Set SSL/TLS to **Full (strict)** once the hosting certificate is active.

Do not create a Cloudflare Pages project for this PHP repository. If you want to keep the `amstore-woad.vercel.app` address, that requires a separate Next.js/Workers rewrite of the application; this PHP project cannot run there unchanged.
