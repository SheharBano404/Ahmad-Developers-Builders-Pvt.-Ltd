# ADB Laravel backend

Use PHP 8.3 with PDO SQLite, intl, GD, fileinfo, curl, mbstring, OpenSSL and zip. Install Composer dependencies from this directory. On a new checkout, copy `.env.example` to `.env`, create an empty `database/database.sqlite`, and run:

```sh
php artisan key:generate
php artisan migrate --seed
php artisan app:create-super-admin
php artisan serve
```

Open `http://localhost:8000/admin` and sign in with the account created at the prompt. Set up an authenticator in the profile page. The test suite uses an in-memory SQLite database.

```sh
php artisan test
```
