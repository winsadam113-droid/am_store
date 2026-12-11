# A.M STORE — production deployment

This package runs on ordinary PHP/MySQL hosting: Namecheap shared hosting, cPanel hosts, Apache/Nginx VPS, and Ubuntu servers with PHP 8.1+.

## cPanel / shared hosting
1. Create a MySQL database and database user in cPanel. Grant all privileges.
2. Open phpMyAdmin, select the new database, and import `database.sql`.
3. Upload the **contents** of this folder into the hosting account's `public_html` directory. Keep the `New folder/` directory name exactly as supplied.
4. Edit `includes/bootstrap.php` and set `APP_ENV` to `production`, then enter the hosting database values for `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
5. Ensure `uploads/` is writable by PHP. Do not deploy `storage/` or a local SQLite file.
6. Visit `/admin/setup.php` once and create a strong admin password. After setup, restrict or remove `admin/setup.php` from the server.
7. Open the store URL and test the home page, product, cart, COD checkout, admin orders, contact messages, and password change.

## Domain and HTTPS
Point the domain DNS to the hosting account (use the host's nameservers or the A record they provide). Wait for DNS propagation, enable the host's free SSL certificate, and use HTTPS. The application automatically enables secure session cookies and HSTS when served over HTTPS.

## VPS / Ubuntu
Use PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, and `gd` or another image-info extension. Configure Apache or Nginx with the project root as the document root, enable URL access to PHP, make `uploads/` writable, import `database.sql`, and set production DB credentials. Keep the SQLite fallback out of the server.

## Email
Orders are saved first, then the app attempts to notify `winsadam113@gmail.com` using PHP `mail()`. A `true` return means the host accepted the message, not that inbox delivery is guaranteed. For reliable delivery configure the hosting provider's authenticated SMTP or a transactional mail service; never place a normal email password in source code.

## Important
- This is not a Cloudflare Pages or Vercel static deployment. Use PHP/MySQL hosting; Cloudflare can manage DNS and HTTPS proxying.
- Never expose `database.sql`, Markdown files, `storage/`, or uploaded PHP scripts publicly.
- Keep regular backups of MySQL and the `uploads/` folder before making admin changes.
