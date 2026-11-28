# ADB Website

The existing React and Vite frontend uses the Laravel API for content and enquiries. Staff manage content, users, website enquiries and leads through Filament at `/admin`. The backend uses SQLite locally.

## Local setup

See [FRONTEND_SETUP.md](FRONTEND_SETUP.md) for the complete Windows walkthrough and the public API contract.

1. Install PHP 8.3 with the required extensions, Composer and Node. Run `npm ci` at the repository root.
2. Install backend dependencies and set up the database using [backend/README.md](backend/README.md).
3. Run `php artisan serve` from `backend/` and `npm run dev` from the root in a separate terminal. Vite proxies requests to Laravel. To use another Laravel address, copy the root `.env.example` to `.env` and set `ADB_API_PROXY_TARGET`.
4. Open `/admin` on the Laravel server and use the account created with `php artisan app:create-super-admin`.

`npm run build:backend` installs the compiled site into the local Laravel tree. Open Laravel's `/contact` after the build to check a direct page visit.

See [DEPLOY.md](DEPLOY.md) for the release ZIP, cPanel and VPS instructions, and [SECURITY.md](SECURITY.md) for the review and dependency audits.
