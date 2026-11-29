# Backend progress

## Phase 0

Created local branch `backend` from cloned commit `63d9008`. The original React build passed with Node 22.15.0, npm 10.9.2 and Vite 5.4.21. The audit reported one high and three moderate package findings involving Vite, esbuild and React Router. Both proposed direct dependency fixes are major upgrades. Codex was already installed.

### Content inventory

| Existing source | Editable content |
| --- | --- |
| `src/data/properties.js:8`, `src/pages/PropertyDetail.jsx:26` | Listings, references, descriptions, categories, availability, locations, integer PKR prices, project links, sample and featured flags, specs, photo galleries and videos |
| `src/data/projects.js:2` | Project names, identifiers, tags, locations, descriptions, project details and images |
| `src/data/services.js:2`, `src/pages/Services.jsx:9` | Eight titles and descriptions, with empty service image slots |
| `src/data/insights.js:3` | Two insight articles and their slugs, categories, summaries, content and image slots |
| `src/data/team.js:1`, `src/pages/About.jsx:32` | 18 names, roles and portraits in display order, plus team section introduction |
| `src/data/team.js:3`, `src/pages/About.jsx:25`, `src/pages/Home.jsx:49` | CEO name, title, empty photo, three message paragraphs and home teaser |
| `src/data/text.js:1`, `src/pages/About.jsx:14`, `src/pages/About.jsx:18` | Company introduction, vision, mission, history, and core values heading, text and items |
| `src/config.js:2`, `src/config.js:14`, `src/components/Footer.jsx:18`, `src/components/Footer.jsx:38`, `src/pages/Contact.jsx:15` | Company identity, licence, address, phone, email, website, WhatsApp, social links and fallback, footer tagline and working hours |
| `src/components/HeroStory.jsx:7`, `src/components/HeroStory.jsx:155`, `index.html:12`, `index.html:35`, `src/styles/main.css:121` | Hero headline, tagline, supporting copy, timed image sequence, blueprint, final image and intro logo |
| `src/pages/Home.jsx:34`, `src/pages/About.jsx:12`, `src/styles/main.css:255`, `src/styles/main.css:266`, `src/styles/main.css:525` | Office image, contact backdrop and footer backdrop |
| `src/pages/Home.jsx:22`, `src/pages/Home.jsx:40`, `src/pages/Home.jsx:60`, `src/components/ApproachTour.jsx:146` | Home section introductions, planning/design/delivery copy, closing CTA and tour poster/media |
| `src/components/ui.jsx:7`, `index.html:4`, `src/utils/useSEO.js:3` | Brand mark, browser title, meta descriptions and Open Graph image |
| `src/utils/whatsapp.js:3`, `src/components/Enquiry.jsx:5`, `src/components/ContactTools.jsx:63` | Enquiry and WhatsApp message defaults and contact shortcut icons |

### Risks and placeholders

- The contact icon directory collides with the contact page on Apache. Phase 5 moves it.
- All three listings are samples. The office photo is missing and the CEO photo and Facebook URL are empty. Confirm production domain, host, real listings, staff and notification settings with the client.
- The two tour videos total 42.3 MB. The existing media and behavior are preserved.
- SQLite uses the PHP PDO driver and needs no database service. Production MySQL compatibility must be maintained in migrations. Host PHP extensions, document root control and upload script blocking need verification at deployment.
- The hero's early static assets and React animation share image sources. Content wiring must preserve the intro timing and use existing media while the API loads.

### Tool verification

Installed portable PHP 8.3.37 and Composer 2.11.3 under the ignored `.local-tools/` directory. Verified PDO SQLite with an in-memory connection (SQLite 3.54.1) and confirmed curl, DOM, fileinfo, GD, intl, mbstring, OpenSSL, SQLite and zip are loaded. There is no Laravel app or migration suite at the Phase 0 baseline.

Next step is Phase 1: Laravel, Filament and admin authorization.

## Phase 1

Implemented Laravel 13.44.1, Filament 5.12.0 and Spatie Permission 7.4.2. Added the admin panel, active staff access, server-side user policy, a prompted super-admin command, and protection for the last active super administrator. Login uses Filament's built-in rate limiting. Staff can enroll an authenticator from their profile. Fresh SQLite migrations and role seeding passed. `php artisan test` passed with 9 tests and 46 assertions, including direct URL checks for all four roles.

Manual check: run `php artisan serve`, use the prompted command to create your administrator, and visit `/admin`. Enable an authenticator in your profile, create an editor, and verify that the editor receives a 403 for `/admin/users`.

Next step is Phase 2: content schema and baseline seed.

## Phase 2

Added content and enquiry migrations and models. The seed snapshot comes from the current frontend, including existing image paths, the three CEO paragraphs, company and hero copy, core values, and hours. The settings record marks the completed baseline import so re-seeding preserves later admin edits and deletions. Fresh SQLite migrations and seeding passed. `php artisan test` passed with 10 tests and 60 assertions, verifying 3 properties, 5 projects, 18 team members, 8 services and 2 insights.

Next step is Phase 3: content screens, image handling and audit history.

## Phase 3

Added Filament screens for the content models and website enquiries, with editor and administrator policies. Property and project deletion is reversible. The price editor is restricted to administrators and staff with the property price permission. Image uploads are decoded and re-encoded with GD under random filenames, and cleanup checks for remaining references before deleting an uploaded file. The site originals remain available as reference images. Administrators can inspect the content change history.

Fresh SQLite migrations passed. `php artisan test` passed with 14 tests and 111 assertions, including direct resource access, an attempted price change, an authorized price edit, photo replacement and rejection of a disguised script. The three-photo property, CEO photo and team removal flows are available for interactive verification in the admin panel.

Next step is Phase 4: the public content API and website enquiry intake.

## Phase 4

Added the public content endpoints and aggregate `/api/content` endpoint. The API excludes unpublished and hidden records and retains the existing frontend keys. The enquiry endpoint validates data, limits requests, checks a honeypot, and stores enquiries with a corresponding lead and timeline entry. Normalized phone and email matching retain repeat enquiries on the same lead. Optional SMTP notifications run after the database transaction.

Fresh SQLite migrations passed. `php artisan test` passed with 18 tests and 164 assertions, covering all public reads, unpublished records, validation, rate limiting, deduplication and mail failure.

Next step is Phase 4B: staff sales tools and reporting.

## Phase 4B

Added the scoped lead table and stage board, manual intake, assignment, query status and contact timeline. Follow-up filters cover overdue and due-today leads. The manager dashboard reports stage, source and assignee counts, win rate among closed leads, and pending follow-ups. The CSV endpoint requires a manager or administrator and guards spreadsheet cells against formula interpretation.

Fresh SQLite migrations passed. `php artisan test` passed with 21 tests and 214 assertions. The suite submits a website enquiry, assigns it, logs a call, updates its status and moves it to Won. A second sales account cannot find, edit or export that lead.

Next step is Phase 5: connect the existing React site to Laravel.

## Phase 5

Connected the React routes, global contact tools, footer, catalogue, CEO copy, team, settings and image slots to `/api/content`. Details wait for content before checking for a missing record, while the hero mounts immediately. Enquiry forms submit to Laravel and WhatsApp buttons remain available. Vite proxies API and upload requests. The contact icon directory moved to `public/contact-icons`, with both original files preserved. Laravel serves the built shell for browser routes.

Fresh SQLite migrations passed. `php artisan test` passed with 22 tests and 224 assertions, and `npm run build:backend` passed. A local Chrome session reached the Filament dashboard after sign-in. The tool runtime disconnected during the remaining browser checks, so the saved edits, site refresh and enquiry flow still need a complete interactive run.

Next step is Phase 6: security review, hardening and dependency audits.

## Phase 6

Added production-only HTTPS enforcement, HSTS, secure session defaults, no-store headers for staff and enquiry responses, public CSP with a hash for the original intro script, safe error templates, and public media and URL validation. Filament's separate CSP permits its Alpine expressions and inline bootstrap scripts. Filament authentication middleware now persists on Livewire requests.

Fresh SQLite migrations passed and the React bundle built successfully. `php artisan test` passed with 25 tests and 255 assertions. Composer found no advisories. npm reported one high and three moderate package findings. Its proposed fixes require major Vite and React Router upgrades. Proof, advisory links and the proposed versions are in `SECURITY.md`.

Next step is Phase 7: build a release ZIP and verify a clean extraction and install.

## Phase 7

Added the release builder, a production environment template and cPanel and Nginx/PHP-FPM deployment instructions. The release contains the built React bundle and 115 Composer production packages with an optimized autoloader. The archive check found no live environment file, application tests, Node modules, database files or uploaded media.

Fresh SQLite migrations passed. The final suite passed with 26 tests and 264 assertions. The final React bundle built successfully. Chrome rendered updated vision and pricing, refreshed the built contact page and submitted an enquiry. The Filament vision and price saves were exercised in a feature test. Playwright was installed as a temporary browser verification tool inside the ignored local tools directory.

Verified `release/adb-release-20261128-170757-cb5615-verified.zip` by extracting its 14,988 entries into an empty directory. Generated the app key, migrated and seeded a new SQLite database, cached configuration, routes and Blade views, and created a super administrator through the password prompts. The extracted app passed production HTTPS, contact, admin login page, seeded public content, enquiry and lead smoke checks. SHA-256 is `CE8BF121B4D277E575E0D125023014B31D7B2778D7F0B51538CB673E384C6BAF`.

The local phase work is complete. Host-level TLS, Apache or Nginx upload rules, SMTP, authenticator enrollment and real content still need deployment or client verification. The public content security policy leaves Filament's third-party avatar requests blocked. The startup intro logo uses the original bundled image. The four npm audit findings remain pending approval for the proposed major upgrades.

## Local Herd verification — 2026-11-29

Completed full Herd for Windows onboarding and verified its PHP 8.5.13 CLI (ICU 77.1) with intl, gd, zip, mbstring, fileinfo, openssl, curl and pdo_sqlite. Restored Herd Lite's php.ini from its backup and verified matching hashes. Saved the original PATH values in `.local-tools/path-backup-20261129-000332.json` and moved full Herd to the front of the user PATH. All previous PATH entries and PHP installations were retained.

Cleared Laravel caches and started Artisan at `127.0.0.1:8000` and Vite at `127.0.0.1:5173`. The existing SQLite database still has one active super administrator. Chrome verified all 14 admin sidebar routes, the profile page, and the Users and CEO edit pages using a disposable SQLite database and a temporary administrator. On Vite, Chrome verified all seven public landing routes, all 10 published detail routes and the client-side missing-page screen. The home-page check used reduced motion so its heading was visible without scrolling through the intro.

Moved route parameter hooks out of the three detail-page lookup callbacks. The PHP suite passed on Herd with 26 tests and 264 assertions. The React build passed and generated the same CSS bundle as before. No image files changed.

## Frontend handoff

Added FRONTEND_SETUP.md with the Windows setup commands, two-server workflow, port and intl troubleshooting, and the public API contract. The Laravel example now uses the documented loopback origin and explains the SQLite and upload path defaults. Git ignores local dotenv variants while retaining the example templates.

Verified the guide in a fresh local clone under .local-tools using Herd PHP 8.5.13 and Node 22.15.0. Installed locked dependencies, created both environment files and a fresh SQLite database, generated the key, migrated and seeded, created a super administrator interactively, and signed in through Filament. The existing project occupied 8000 and 5173, so the clone verified the alternate-port instructions on 8001 and 5174. Chrome rendered the Vite home page from the clone API. The site route and a seeded image also returned 200 from Laravel. Stopped the clone servers afterward.

The clone passed 26 tests with 264 assertions and both frontend build commands. The branch history scan found no tracked local dotenv files, databases, uploaded media, vendor, Node modules or local tooling. The two upload-directory rules and the dotenv examples are tracked by design. Common credential patterns produced no matches. npm ci reported the four existing dependency audit findings (one high and three moderate).
