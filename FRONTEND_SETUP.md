# Frontend setup on Windows

Use a fresh clone of the `backend` branch. Run the commands in PowerShell. Replace `D:\adb` with the path to your clone.

## 1. Install and verify tools

Install [Git for Windows](https://git-scm.com/install/windows), Node.js 22 (verified with 22.15.0), and [full Laravel Herd for Windows](https://herd.laravel.com/windows) or PHP and [Composer 2](https://getcomposer.org/download/) separately. If using Herd, finish its first-run setup and start a new PowerShell window. PHP 8.3 is the minimum and the lockfile targets PHP 8.3.0. The app has also been tested on Herd PHP 8.5.

```powershell
git --version
node --version
npm --version
where.exe php
php -v
php --ini
composer --version

$required = 'intl','gd','zip','mbstring','fileinfo','openssl','curl','pdo_sqlite','dom','xml','xmlwriter','ctype','filter','hash','PDO','session','tokenizer'
$loaded = @(php -m)
$missing = @($required | Where-Object { $_ -notin $loaded })
if ($missing.Count) { throw "Missing PHP modules: $($missing -join ', ')" }
```

Composer checks the platform requirements of the locked packages during installation. GD needs JPEG, PNG and WebP support for admin image uploads. PHP opens the SQLite database file directly.

## 2. Install dependencies and seed a local database

If you still need a checkout, set the repository source to the URL or local path you were given and clone to an empty destination.

```powershell
$repository = 'REPLACE_WITH_REPOSITORY_URL_OR_PATH'
git clone --branch backend $repository D:\adb
```

From the repository root, install the locked dependencies and initialize your local database.

```powershell
Set-Location D:\adb
npm ci
if ($LASTEXITCODE -ne 0) { throw 'npm ci failed' }
if (!(Test-Path .env)) { Copy-Item .env.example .env }

Set-Location .\backend
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path .\database\database.sqlite)) {
    New-Item -ItemType File .\database\database.sqlite | Out-Null
}
composer install
if ($LASTEXITCODE -ne 0) { throw 'Composer install failed' }
if (Select-String -Path .env -Pattern '^APP_KEY=\s*$' -Quiet) {
    php artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw 'App key generation failed' }
}
php artisan migrate --seed
if ($LASTEXITCODE -ne 0) { throw 'Migration or seeding failed' }
php artisan app:create-super-admin
```

Enter your own name, email, and a password of at least 12 characters, then confirm it. Run the command in an interactive terminal so the password prompt can hide input. Use this account for your local clone only. Create it once. Reuse your existing app key, database, and account on subsequent starts. Seeding populates the local content and staff roles. The example settings use SQLite, sync queues, a file cache, database sessions, and log mail. Leave `ENQUIRY_NOTIFY_TO` empty unless you configure notifications.

Build and copy the original public assets into Laravel once so Filament can preview seeded images from its own origin. Vite still serves the editable frontend during development.

```powershell
Set-Location D:\adb
npm run build:backend
```

## 3. Start both servers

Open two PowerShell windows and leave them running.

**Backend**

```powershell
Set-Location D:\adb\backend
php artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

**Frontend**

```powershell
Set-Location D:\adb
node .\node_modules\vite\bin\vite.js --host 127.0.0.1 --port 5173 --strictPort
```

Open the [frontend](http://127.0.0.1:5173/) and sign in to [Filament](http://127.0.0.1:8000/admin). Check that the proxied API returns the seeded content:

```powershell
$content = Invoke-RestMethod http://127.0.0.1:5173/api/content
$content.properties | Select-Object id, name, pricePKR
```

Vite proxies `/api` and `/uploads` to the Laravel address in the root `.env`. The root `.env` is for Vite and `backend/.env` is for Laravel.

## Common errors

**Port 8000 is in use.** Identify the listener before stopping anything.

```powershell
Get-NetTCPConnection -LocalPort 8000 -State Listen | ForEach-Object {
    Get-CimInstance Win32_Process -Filter "ProcessId=$($_.OwningProcess)" |
        Select-Object ProcessId, Name, CommandLine
}
```

If it is your previous ADB server, press Ctrl+C in its terminal. Otherwise leave it running and use an unused port such as 8001. In `backend/.env` set `APP_URL=http://127.0.0.1:8001`. In the root `.env` set `ADB_API_PROXY_TARGET=http://127.0.0.1:8001`. From `backend`, run `php artisan config:clear` and `php artisan serve --host=127.0.0.1 --port=8001 --no-reload`. Restart Vite so it reads the updated proxy target. If 5173 is occupied, use `--port 5174` in the frontend command and open that port.

**Filament reports that `intl` is required.** Run `where.exe php`, `php --ini`, and `php --ri intl` in the backend terminal. Use the PHP installation that loads `intl`, such as full Herd. If using standalone Windows PHP, enable `extension=intl` in the loaded `php.ini` and ensure `extension_dir` points to that distribution’s `ext` directory. Use the DLLs shipped with that PHP version and architecture. Reopen PowerShell after a PATH change and restart Artisan.

**Missing app key or database.** Check `backend/.env`, confirm `database/database.sqlite` exists, and run the initial key and migration steps above. If the app still uses stale settings, run `php artisan config:clear` from `backend` and restart it.

## Public API contract

The UI loads `GET /api/content` in [src/content.jsx](src/content.jsx), installed around the app in [src/main.jsx](src/main.jsx). Pages and shared components consume `useContent()`. [src/App.jsx](src/App.jsx) uses `ContentBoundary` for loading, errors, and retry. Detail routes look up the route slug in the aggregate response. Individual detail endpoints are available for direct API consumers. [src/components/Enquiry.jsx](src/components/Enquiry.jsx) submits enquiries independently.

### Reads

Public reads return unwrapped JSON. The aggregate endpoint returns one object with `properties`, `projects`, `services`, `insights`, `team`, `ceo`, and `settings`. Each narrower endpoint returns the corresponding array or object below. Collection reads include published or visible records and follow the configured display order.

| Endpoint | Response |
| --- | --- |
| `GET /api/properties` and `GET /api/properties/{slug}` | Array or one property. Fields are `id` (slug), `ref`, `name`, `location`, `category`, `status`, `description`, `featured` (boolean), `projectId` (published project slug or null), `pricePKR` (integer), `isSample` (boolean), `specs` (array of `[label, value]` pairs), `images` (ordered paths), `imageCaptions` (path-keyed captions), and `videos` (HTTPS URL strings). |
| `GET /api/projects` and `GET /api/projects/{slug}` | Array or one project. Fields are `id` (slug), `name`, `location` (nullable), `tag`, `short`, `description`, `details` (string array), `image` (nullable cover path), `images` (ordered paths), and `imageCaptions`. |
| `GET /api/services` | Array of `[title, description, imagePathOrNull]` tuples. |
| `GET /api/insights` and `GET /api/insights/{slug}` | Array or one article. Fields are `slug`, `title`, `category`, `text`, and `image` (nullable). |
| `GET /api/team` | Array of entries with `slug`, `name`, `role`, `caption` (nullable), and `photo` (nullable). |
| `GET /api/ceo` | Object with `name`, `title`, `message` (ordered paragraph strings), `teaser` (text that can contain `{name}`), `photo` (nullable), and `gallery` (ordered `{path, caption}` entries). |
| `GET /api/settings` | The website settings object described below. |

An unknown or unpublished detail slug returns HTTP 404. Media paths are same-origin `/adb/…` or `/uploads/…` paths. Preserve null image handling and the current image placeholder. Gallery caption maps can serialize as `[]` when empty.

**Settings fields**

- `company` contains `name`, `short`, `licence`, `email`, `website`, `address`, `phone`, `instagram`, and `facebook`. Social links can be null.
- `whatsapp` is a phone-number string with country code. `facebookFallback` is a URL or null.
- `intro`, `vision`, `mission`, `coreValuesIntro`, `companyHistory`, `teamIntro`, and `footerTagline` are text. `workingHours` is an ordered array of strings.
- `coreValues` and `approach` are ordered arrays of `{title, text}` objects.
- `images` contains nullable paths keyed by `office`, `contact`, `footer`, `brand`, `tourPoster`, `introLogo`, `blueprint`, `heroFinal`, `foundation`, `ground-floor`, `structural-frame`, `exterior-shell`, and `architectural-model`. The startup intro logo still comes from the bundled HTML.
- `hero` contains `headline` (array of line strings), `tagline`, and `description`.

### Enquiries

`POST /api/enquiries` accepts JSON with `name` (2–120 characters), `message` (10–5,000), and at least one of `email` or `phone`. The frontend form currently asks for both. Email is at most 254 characters. A phone contains 7–15 digits in at most 30 characters and can include a leading plus sign, spaces, parentheses, and hyphens. Optional fields are `subject` (up to 255 characters), `type`, `propertyId`, and `projectId`. The IDs are public slugs of up to 255 ASCII letters, digits, dashes or underscores. Allowed `type` values are `General enquiry`, `Property purchase`, `Project information`, and `Construction / design services`. Leave the `website` honeypot empty.

Send `Content-Type: application/json` and `Accept: application/json`. A successful submission returns HTTP 201 with `{"received":true}`. HTTP 422 includes `message` and an `errors` object keyed by field with arrays of messages. HTTP 429 is the rate limit (five requests per minute per IP). Enquiries, leads, and users have no public read endpoint.

## Coordinate changes with the backend developer

- Discuss changes to JSON keys, casing, types, tuple positions, nullability, public slugs, publication rules, price units, and enquiry payloads before changing either side. Currency conversion stays in the browser and `pricePKR` stays integer PKR.
- Coordinate edits to [backend/routes/api.php](backend/routes/api.php), [ContentController.php](backend/app/Http/Controllers/ContentController.php), [EnquiryController.php](backend/app/Http/Controllers/EnquiryController.php), and backend models, migrations, seeders, and feature tests. Admin edits go through Filament. Files under `src/data/` are legacy source material and the UI reads Laravel’s database through the API.
- Coordinate changes to [src/content.jsx](src/content.jsx), [Enquiry.jsx](src/components/Enquiry.jsx), and [vite.config.js](vite.config.js) that affect request paths, payloads, response handling, or `/uploads` routing. Keep relative same-origin URLs. Laravel serves the compiled site on the same origin as the API in production.

Run verification before sharing changes:

```powershell
Set-Location D:\adb\backend
php artisan test
Set-Location ..
npm run build
```
