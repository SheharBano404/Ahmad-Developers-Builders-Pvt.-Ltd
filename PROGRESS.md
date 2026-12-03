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

## One-time scroll reveals and verified property media

- Made the homepage hero construction sequence play forward once per page load and retain the finished house image. The Blueprint to Finish tour plays the source sequence forward and holds the following section until the final video frame is reached, including after a fast scroll.
- Re-encoded the full Blueprint to Finish source at 1920 × 1086 with light noise reduction and sharpening. The export preserves the original sequence, soundtrack and all 1,061 video frames. Refreshed the opening poster and added a still of the finished garden for repeat visits within the same page load.
- Changed text, image and card entrance animations to a top-to-bottom reveal in place. Each element reveals once per page load. The effect respects reduced-motion settings and includes content loaded from Laravel after the initial render.
- Removed the placeholder tile from The ADB Approach and kept the Planning, Design and Delivery tiles.
- Reviewed the supplied home photos and grouped three views of the same house. Published 11 distinct homes using one daylight exterior each and kept three featured on the homepage. The listings use internal references and accept enquiries for location, price and availability because the supplied photos did not include those details. The original sample apartment records are unpublished and retained for existing references.
- Converted the selected HEIC originals to web-ready images with a 1,920-pixel long edge, gentle contrast and sharpening.
- Added the supplied ADB Heights exterior rendering as the project cover and the balcony and parking renderings to its gallery. A Laravel content migration applies the update to existing installations, and fresh seeds use the same media.

The production build passed, the migration ran on the local database, and Laravel passed 26 tests with 271 assertions. Chrome verified the one-time top-to-bottom reveal, the fast-scroll video hold, all six tour scenes in sequence, both final frames across in-site navigation, and the reload and reduced-motion behavior. It also verified a home listing and the three ADB Heights visuals.

## Blueprint to Finish scroll and project card sizing

- The tour advances toward the position reached by the visitor's scroll and pauses there. The sticky video remains the last visible section until playback reaches the final frame. After that, the page waits for the visitor to scroll onward.
- Once the visitor has scrolled fully past the completed tour, the page removes the video, its scroll space and its introductory line while preserving the next section's viewport position. Reloading the page restores the tour.
- The video window keeps the source aspect ratio and fits the entire frame on short screens. A browser that blocks video playback offers an enable button while leaving the tour pinned.
- Project card images fill each card edge to edge in Featured Projects and on the Projects page. The crop favors the upper part of the photograph to keep building rooflines visible. The project detail galleries retain their existing image fit.

The frontend build passed. Desktop Chrome verified wheel-driven playback and pause, a fast-scroll hold, playback recovery, a stationary page at the final frame, scroll-position preservation after removal, and edge-to-edge cards. Mobile landscape emulation verified that the whole video frame fits, playback advances with scroll, and reload restores the tour.

## Approach spacing and admin dashboard layout

- Restored matching top and bottom spacing around The ADB Approach after the completed tour and its introductory line are removed. The tighter spacing still applies while the tour is present.
- Added local Filament avatars with a white capital email initial and a stable solid background derived from the account ID. Accounts with the same initial are visually distinct.
- Set the Lead Board and Sales Dashboard to three columns when the admin content area is wide enough, two on medium widths and one on narrow screens. Added consistent card gaps and separated entries on the lead timeline.

The frontend build passed, and Laravel passed 27 tests with 284 assertions. Chrome verified Approach spacing at desktop, tablet and phone widths. In the admin panel, it verified the local avatar, both responsive card grids, the timeline spacing, and layout on the Users, Properties, Projects and Leads tabs.

Centered the admin avatar initials by their visible capital height. Chrome measured equal top and bottom space for the letter S, and the Laravel avatar test passed.

Set the Filament admin panel favicon to the existing ADB mark used by the public website.

## Services imagery

Generated eight illustrative architectural images with the built-in ImageGen tool and saved the optimized 1440 × 960 WebP assets in `public/adb/services/`. Updated fresh seed data and migrated the eight existing service records with blank image fields. Existing admin-selected service images retain priority.

The prompt set used crisp, natural daylight and a slate-blue, navy and warm limestone palette across eight scenes. It covered a town masterplan model, new roads and infrastructure, a plan consultation, a home under construction, a finished residential street, 2D drawings beside a 3D render, a living room opening onto a courtyard, and the joinery and furnishings of a finished living room.

The production build and five Laravel content tests passed. Chrome decoded all eight images on both the Vite preview and the Laravel-served Services page.

## Landing banners and taller project cards

- Added six distinct ImageGen banners to Properties, Projects, Services, About, Insights and Contact. The images sit behind the existing banner layout with a navy overlay to keep headings readable. Detail pages use the record’s own image where available and the relevant section banner as a fallback.
- Matched the height of Featured Projects and Projects cards to the 1178 × 1335 ADB Heights artwork. Project images use a full-frame fit to keep the building visible from roofline to ground.
- Stretched the homepage About ADB image to the full height of its copy and button on two-column layouts. On smaller screens, the image and copy stack. A generated studio scene supplies the fallback for the company profile image.

The ImageGen prompt set used quiet left-side space for headings, a panoramic center crop, realistic Pakistani architectural photography, slate-blue tones and warm stone. The six banner scenes show a finished villa street, a development district, a construction team, a modern studio exterior, an architecture editorial desk and an office entrance at dusk. The company profile prompt depicts an illustrative planning studio with a scale model and drawings.

Saved the seven WebP assets in `public/adb/page-banners/`. The production build passed. Chrome verified that all six banners retain their existing height, four detail routes load their images, both project grids use the full ADB Heights aspect ratio, and the About ADB photo aligns with the copy and button on desktop and stacks on mobile.

Restored all six landing banner images to their full 1536 × 512 source frames. The shared banner now scales each image proportionally to fit inside the existing height, with the navy background filling the surrounding space. The same sizing applies to detail-page banners.

## Founder message and project card hover

- Centered the full founder message section and its heading, name and role. The original paragraphs use justified alignment. The portrait and copy stack and center on smaller screens.
- Increased the hover lift, scale and shadow on property and project cards. Nearby cards in the same grid receive a soft blur while the hovered card stays sharp. The effect applies on fine-pointer devices.

The production build passed. Chrome verified the founder section at desktop and phone widths, the hover lift and same-grid blur on the homepage and both listings pages, and the return to a clear grid when the pointer moves away.

Increased the property and project card hover to an 11 px lift and 5.5% scale with a stronger shadow.

Increased the row and column gaps on property and project grids so lifted cards have visible clearance from their neighbors. Single-column grids use a 28 px row gap on phones.

Applied the same clearance between the Properties results controls and the first row of cards. Aligned the CEO message label, name and role to the reading edge of the justified paragraphs.

Kept the Request Pricing link text and icon white on hover within property cards.

## Portfolio photography and hero placement

- Lowered the homepage tagline, headline, description and buttons by 24 px on desktop, 16 px on tablets and 12 px on phones while keeping the hero height.
- Selected four distinct Regal City development photos from the shared collection. The main entrance is the cover and the gallery adds the roundabout, landscaped boulevard and park. Added both supplied aerial photos to ADB 100 Homes, both supplied exterior photos to the 2 Kanal project, and the supplied M Ahmad Raza portrait to the founder sections.
- Optimized the supplied photos as high-quality WebP with light tonal and sharpening adjustments. Project galleries scale photos proportionally so portrait and landscape shots can be seen in full.
- Added two ImageGen illustrations to Insights. The editorial prompts used warm stone, walnut and slate-blue tones for a mixed-use model with portfolio drawings and a side-by-side comparison of a villa design with a construction photo. Each image fills its card window. The assets are in `public/adb/portfolio/`.
- Added a content migration and fresh-seed references for the new media. Existing admin-selected covers, founder portraits and insight images retain priority, and gallery entries are merged by path.

The production build, local migration and five Laravel content tests passed. Chrome verified the three project galleries, the founder portrait, edge-to-edge Insights images, and the hero placement on desktop and phone.

## Full-bleed project cards and Insight photography

- Filled the project card frames edge to edge with proportional image crops. Project detail galleries keep the full photos available.
- Reprocessed the supplied project photos from their originals with colour grading, fine sharpening and a 2,560 px long edge. The founder portrait was reprocessed at 1,600 px on its long edge.
- Justified the paragraphs below the Insight covers with a controlled measure, automatic hyphenation and a natural last line.
- Kept both illustrated covers and added real photo galleries. The ADB portfolio opens with the Sheikhupura office and includes Regal City, ADB Homes and the 2 Kanal villa. The Property Guide shows finished ADB Homes and construction progress at Regal City.
- Added an editable Insight gallery field in the admin and seeded the two galleries while preserving existing entries.

The production build, local migration and all 27 Laravel tests passed. Chrome verified edge-to-edge project card photos, the original covers, both galleries and justified article text.

## Villa imagery and Insight article alignment

- Added the two supplied 1 Kanal Villa elevations to the project gallery. The driveway elevation also serves as the project card cover. Gallery captions identify both views as 3D elevations.
- Matched the three other villa photographs to the existing 2 Kanal Royal Classic Villa and added the street, corner and balcony views to its gallery. All five supplied images received a light colour grade and were exported as WebP with a 2,560 px long edge.
- Aligned the justified paragraphs in both Insights articles with the left and right edges of their covers. The final line keeps its natural spacing.
- Applied the villa media migration locally and added API checks for both project galleries. The production build and all 27 Laravel tests passed. Chrome verified the project card cover, both galleries and both Insight alignments at desktop and mobile widths.

## Curated Insight galleries and photo quality

- Curated ten images for each Insight. The ADB portfolio includes the office, finished development views and villa imagery, with 3D elevations identified in their captions. The Property Guide shows ten finished home exteriors. Replaced its cover with a finished home and removed the old construction-progress image from the gallery.
- Regraded the supplied property, project, founder and team imagery. Architecture exports use a 2,560 px long edge. Tightened selected tall compositions around the building or landmark and kept the full width of each original. The team portraits use the existing published files as their source.
- Changed the gallery stage and lightbox to follow the selected photo's proportions with a compact height limit. The Insight selectors show all ten thumbnails in a two-row grid. Property and project cards keep the complete photo in the foreground, with a soft image fill at the edges.
- Applied the content migration locally. The production build, all 27 Laravel tests and Chrome checks passed. Chrome verified the 20 gallery images, cover selection, proportional sizing, lightboxes and card fitting at desktop and phone widths.

## Gallery layouts and photo framing

- Adapted the circular gallery reference for Projects and Properties using the site's existing React components and blue palette. Previous and next sit outside the photograph, circular thumbnails stack vertically on the right, and the full-screen action sits below the image. Each photo retains its proportions.
- Adapted the perspective gallery reference for both Insights articles. The selected photograph is centered with neighboring frames angled behind it. The gallery supports swipe, keyboard and button navigation, full-screen viewing and reduced motion. The two ten-image collections remain available.
- Restored the original illustrated Property Guide cover. Project and property card photos now span the card width. Wide compositions preserve the full width of the subject with a soft fade below. The founder and team photo frames follow the natural image proportions, removing the letterboxing.
- Applied the cover migration locally. The production build, all 27 Laravel tests and desktop and mobile Chrome checks passed.

## Carousel backgrounds and centered gallery controls

- Removed the outer panel from the Insights carousel. Kept the pale blue inside the photo frames and behind the count, with a fully opaque active photo and lighter neighboring cards. The perspective cards stay within the viewport on desktop and mobile.
- Removed the blurred image fill from the listing cards. Wide project photos such as the Kanal ADB Villa keep their full proportions above a compact title band.
- Centered the full-screen action, image count and caption directly under the main photo. The action appears above the count, and the side arrows and right-hand thumbnails retain their positions.
- The production build and desktop and mobile Chrome checks passed.

## Perspective shading and a slower gallery reveal

- Added soft shadows to the Insights carousel and applied a light blur and darkening to inactive photographs. The selected photograph remains sharp and at full brightness.
- Matched the Kanal ADB Villa card to the Projects grid by restoring the shared card height and full-bleed cover treatment.
- Slowed the circular photo transition to 900 milliseconds. The previous photograph stays visible while the next one opens from the center. The transition is disabled with reduced motion.
- The production build and Chrome checks passed. Chrome verified the carousel styling and the progressing reveal on desktop and mobile, and matched the Villa card height to ADB Heights.

## Gallery thumbnail sizing

- Aligned the first and last circular thumbnails with the top and bottom edges of the main photo. The circle diameters now adapt to the photo height and the number of gallery images, keeping the whole rail visible without a scrollbar.
- The production build passed. Chrome verified the five-photo villa gallery and a simulated 24-thumbnail rail on desktop and mobile, including alignment after selecting a different photo.
- Cropped thumbnail photos to fill their circular frames edge to edge and removed the light border from inactive thumbnails. The selected and keyboard-focused thumbnails retain the blue outline.
- Gave the main circular-gallery photo a responsive powder-blue frame with stable dimensions for portrait and landscape images. Chrome verified that the arrows, thumbnails, and expand button retain their positions at desktop and mobile widths.
- Moved the expand action inside the lower-right corner of the photo frame. The selected thumbnail has a thicker blue ring and a light blue tint.
- Offset the selected thumbnail’s blue ring from the photo to match the spacing of the gallery control outline.
- Softened the side fade on the Insight detail banners and removed the overlay across their photos. Moved the Insight carousel’s expand button onto the active card, adjusted the stage height for shorter viewports, and applied the rounded count badge across photo galleries. Chrome verified both Insight pages and the Project and Property galleries at laptop and mobile widths.
- Restored the shared banner image treatment on both Insight details. The banners now use the short headings “ADB Portfolio” and “Property Photography,” with the full article titles under them in the Services subtitle style.
- Shortened the second banner heading to “Photo Guide” and widened both Insight background images. A longer feathered transition now blends the left image edge into the navy background.

## Admin sign-in layout

- Reduced the sign-in card’s vertical spacing to fit shorter screens. The browser can still scroll when the form genuinely needs more space, such as on a very short screen with extra authentication content.
- Chrome verified the sign-in page without scrollbars across five desktop and mobile viewport sizes. All 27 Laravel tests passed.
- Fixed the outer sign-in viewport and versioned the admin stylesheet URL so browsers fetch the updated layout. Chrome wheel checks confirmed that the form stays stationary at all five tested sizes. An internal overflow area keeps fields reachable if additional authentication content exceeds the viewport.
- Moved the generic sign-in error above Remember me. The same message appears for an incorrect password and an unrecognized email. Field-level validation retains its usual placement. All 28 Laravel tests passed.
