# Deploy ADB

## Build the release on a workstation

Install PHP 8.3 or later, Composer 2, Node and the PHP zip extension. From the repository root, run:

```sh
npm ci
php scripts/build-release.php
```

With a standalone Composer PHAR, pass its path as the first argument:

```sh
php scripts/build-release.php path/to/composer.phar
```

The script creates an installable ZIP under `release/` containing Laravel, Composer production dependencies, Filament assets, the built React site and the production environment template. Its staging directory is also under `release/`. The site shell lives under `resources/site/` so Laravel applies HTTP headers on direct page visits. Media and JavaScript are under `public/`.

## Requirements and first run

Use PHP 8.3 or later with PDO SQLite and SQLite3, or PDO MySQL for a MySQL or MariaDB deployment. Enable curl, DOM/XML, fileinfo, GD with JPEG/PNG/WebP support, intl, mbstring, OpenSSL and zip. The PHP binary used over SSH and the web server's PHP runtime both need the extensions. Enable TLS for the confirmed domain. Production uses filesystem caching, database sessions and synchronous jobs.

Unzip into an empty directory outside the public web root. From the application directory:

```sh
cp -n .env.example .env
chmod 600 .env
mkdir -p storage/app/private
touch storage/app/private/database.sqlite
```

Set `APP_URL` to the confirmed HTTPS origin and `DB_DATABASE` to the absolute path of that SQLite file. The SQLite database directory must be writable by the PHP user for its journal. To use MySQL or MariaDB, choose `DB_CONNECTION=mysql` and fill in the host, database and a dedicated database user's credentials. Use MariaDB 10.6+ or MySQL 8+ on a fresh deployment. Keep `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`. Set SMTP and `ENQUIRY_NOTIFY_TO` only if the site should send notifications.

On the first install, run:

```sh
php artisan key:generate --force
php artisan migrate --seed --force
php artisan app:create-super-admin
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Keep the generated key in the deployment backup. Run the key command only when creating a new environment. In `/admin`, sign in, enroll an authenticator in your profile, create staff accounts, and assign their roles. Confirm the sample listings and content before publishing the site.

## Shared cPanel hosting with SSH

### When the document root can be set

1. Extract the release to a private directory such as `~/adb-app`.
2. Set the domain's document root to `~/adb-app/public`.
3. Select PHP 8.3+ in MultiPHP Manager and verify that SSH uses the same PHP version. Run the first-install steps in `~/adb-app`.
4. Enable the domain's Force HTTPS Redirect and confirm the certificate. Laravel's Apache rewrite rules and upload rules require the host to honor the respective `.htaccess` directives. Check this with the host if uploads or routing return a server error.

Give the cPanel account's PHP handler write access to `storage`, `bootstrap/cache` and `public/uploads`. The application directory and database live outside the document root.

### When the domain must use public_html

Extract to `~/adb-app`, then copy only the contents of `~/adb-app/public/` to `~/public_html/`, including hidden files. Use an empty or dedicated document root for the initial copy.

```sh
rsync -a "$HOME/adb-app/public/" "$HOME/public_html/"
```

Replace the new `public_html/index.php` with this wrapper, adjusting the private app directory name to match:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
$appPath = dirname(__DIR__).'/adb-app';

if (file_exists($maintenance = $appPath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appPath.'/vendor/autoload.php';
$app = require $appPath.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
```

Set `APP_PUBLIC_UPLOADS_PATH` to the actual absolute path of `public_html/uploads` before caching config. Run Artisan from `~/adb-app`. Keep `.env`, SQLite, `vendor`, source and logs outside `public_html`. Preserve the wrapper and the upload directory on future copies.

## Ubuntu VPS with Nginx and PHP-FPM

Install Nginx and PHP-FPM 8.3 or later with the required PHP modules. Ubuntu 24.04 provides PHP 8.3 packages. Extract the application to `/var/www/adb` and complete the first-install steps. Use a site-specific deployment owner and PHP-FPM group. For example, if PHP-FPM runs as `www-data`:

```sh
cd /var/www/adb
sudo chgrp -R www-data storage bootstrap/cache public/uploads
sudo chmod -R g+rwX storage bootstrap/cache public/uploads
sudo chgrp www-data .env
chmod 640 .env
```

Run site maintenance commands with an account that can write these paths, and keep the private files unreadable to other users. Configure the confirmed domain and certificate in Nginx:

```nginx
server {
    listen 80;
    server_name your-confirmed-domain.example;
    return 308 https://your-confirmed-domain.example$request_uri;
}

server {
    listen 443 ssl;
    server_name your-confirmed-domain.example;
    ssl_certificate /path/to/fullchain.pem;
    ssl_certificate_key /path/to/privkey.pem;
    root /var/www/adb/public;
    index index.php;
    autoindex off;
    client_max_body_size 8m;

    location ~ /\. { deny all; }
    location ~ ^/uploads/[a-f0-9-]{36}\.(jpg|png|webp)$ {
        try_files $uri =404;
        add_header X-Content-Type-Options nosniff always;
        add_header Strict-Transport-Security "max-age=31536000" always;
    }
    location /uploads/ { return 404; }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_param HTTPS on;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ \.php$ { return 404; }
}
```

Confirm the PHP-FPM socket name, then run `sudo nginx -t` and `sudo systemctl reload nginx`. Allow enough request size for a 5 MB upload in PHP and Nginx. Laravel also verifies the content and dimensions after receipt.

## Verify a deployment

- Open `/contact` directly and refresh. Open `/admin/login` and check that HTTPS stays active.
- Open `/api/content` and verify there are three sample properties, five projects, eight services, two insights and 18 team members after the first seed.
- Sign in to Filament, edit a setting, then refresh the public site. Submit an enquiry and verify it appears in Website enquiries and Leads.
- Replace a photo and confirm the generated `/uploads/<uuid>.<ext>` URL serves the image. Confirm the directory listing and filenames outside the image pattern are denied.
- Use a sales test account to verify that assigned leads appear and another staff member's leads and CSV are inaccessible.

## Back up, update and roll back

Before every update, retain the previous ZIP and make separate offline backups of `.env`, the database and the upload directory. SQLite can be backed up consistently with `sqlite3 /path/to/database.sqlite ".backup '/path/to/backup.sqlite'"`. For MySQL or MariaDB, use a consistent dump such as `mysqldump --single-transaction -u USER -p DATABASE > backup.sql`. Back up the matching media separately, including the actual `public_html/uploads` directory if using a split cPanel layout. Protect these backups as private data and verify you can restore them.

Put the existing site into maintenance mode with `php artisan down`. Extract the new ZIP to staging and copy code from it. Keep the current environment, storage, and uploaded media:

```sh
rsync -a --exclude='/.env' --exclude='/storage/' --exclude='/public/uploads/' \
  --exclude='/bootstrap/cache/*.php' /path/to/staged-release/ /path/to/adb-app/
cd /path/to/adb-app
php artisan optimize:clear
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

For a split cPanel layout, before bringing the site up, update the public copy using:

```sh
rsync -a --exclude='/index.php' --exclude='/uploads/' "$HOME/adb-app/public/" "$HOME/public_html/"
```

Keep the existing upload protection file in place and apply any new version of that file separately. Never copy a release's environment template over the live `.env`.

For rollback, take a fresh backup of the failed release's state first. Restore the prior code, using a clean extraction if files were removed or dependencies changed. Preserve the live environment and upload directories. Check migration compatibility before switching code. If a database restore is needed, restore a matched pre-update database and upload backup during maintenance and reconcile enquiries received since that backup. Clear and rebuild caches, repeat the deployment checks, then run `php artisan up`.
