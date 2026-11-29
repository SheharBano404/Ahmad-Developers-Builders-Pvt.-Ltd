# Security review

Phase 6 reviewed the public routes, staff policies and state changes, uploads, frontend rendering, and locked dependencies.

| Severity | Finding and evidence | Status |
| --- | --- | --- |
| High | Staff sessions needed persistent authorization on Filament's Livewire requests. The Filament panel now reapplies its authentication middleware on those requests. The staff and sales suites verify active accounts, roles and record ownership at direct URLs. | Addressed |
| High | Public images and media need a scheme and path allowlist even when they come from staff-managed records. The public API filters image paths and link schemes. The browser recognizes video providers by their parsed host. `SecurityHeadersTest` verifies that unsafe stored URLs are dropped. | Addressed |
| High | The public upload directory accepts only randomized JPEG, PNG and WebP output. GD decodes and re-encodes each upload, and Apache rules deny other filenames and disable handlers. `ContentAdminTest` verifies re-encoding and rejection of a disguised script. The deployment guide includes equivalent Nginx handling. | Application controls verified. Web-server directives require a deployment check. |
| Medium | Staff responses needed no-store caching and production sessions needed secure transport. Middleware uses the configured origin for HTTPS redirects and sends HSTS on secure production responses. `SecurityHeadersTest` verifies the redirect, HSTS, secure HTTP-only cookies and no-store response. | Addressed |
| Medium | Public HTML needed a CSP compatible with the intro, fonts, exchange rates and embeds. The server hashes the build's inline intro script. Filament's separate policy permits inline scripts and Alpine expression evaluation. `SecurityHeadersTest` checks the public policy. | Addressed with broader script permissions on admin pages. |
| Medium | Staff-supplied text and lead exports need output handling. React and Blade use escaped text. Sales exports prefix suspicious cells before CSV encoding. `SalesPipelineTest` verifies role restrictions and formula protection. | Addressed |

## Dependency audits

`composer audit --format=json` reported zero advisories and zero abandoned packages.

`npm audit --json` reported four affected packages, one high and three moderate. The audit proposes Vite 8.4.0 and React Router DOM 7.18.7. Both are major upgrades. The current stack keeps the Vite server local and deploys the compiled assets without Node.

| Package and severity | Advisory proof |
| --- | --- |
| Vite, high | [Windows path existence bypass](https://github.com/advisories/GHSA-587h-7wmj-h5pm) |
| Vite, moderate | [Optimized dependency source map traversal](https://github.com/advisories/GHSA-4w7w-66w2-5vf9), [Windows UNC credential disclosure](https://github.com/advisories/GHSA-v6wh-96g9-6wx3), [Windows editor argument escaping](https://github.com/advisories/GHSA-698v-4r3x-3vcv), [Editor flag handling](https://github.com/advisories/GHSA-r825-w8mm-5pxw), [Server filesystem allowlist handling](https://github.com/advisories/GHSA-rq7h-c2jc-7f22), [Windows filesystem denylist handling](https://github.com/advisories/GHSA-fx2h-pf6j-xcff) |
| Vite, low | [Cross-origin custom middleware script execution](https://github.com/advisories/GHSA-9jrq-w75r-8gcw) |
| esbuild, moderate | [Development server cross-origin responses](https://github.com/advisories/GHSA-67mh-4wv8-2f99) |
| React Router and React Router DOM, moderate | [Open redirect in navigation](https://github.com/advisories/GHSA-wrjc-x8rr-h8h6), [SSR hydration error deserialization](https://github.com/advisories/GHSA-337j-9hxr-rhxg). The ADB frontend uses client-side rendering. |
