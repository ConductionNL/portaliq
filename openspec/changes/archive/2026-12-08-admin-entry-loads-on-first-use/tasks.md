# Tasks

- [x] T1 registry widgets and custom pages as `lazyComponent`, eager set kept static; `tests/registry.spec.js` stubs named imports
- [x] T2 `lazyDialogs.js` + `nextcloudDialogs.js` (package and stylesheet in one chunk); customComponents takes its toasts there
- [x] T3 `tests/admin-entry-lazy.spec.mjs` in `check:specs`; `tests/portal-home-page.spec.mjs` follows the lazy import
- [x] T4 live on the sandbox reference stack (nginx, php-fpm, MariaDB, Redis): designer, page editor, traffic, portal, article and conversations pages draw from their chunks; an access-request Approve opens the confirmation and the error toast is drawn styled; interleaved timings in portaliq#4042
