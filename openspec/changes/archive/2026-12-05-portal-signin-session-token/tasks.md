# Tasks
- [x] requestTokenFromPage reads the token from the platform sign-in page
- [x] PasswordSignIn takes its token from that page first, /csrftoken as fallback; sends timezone_offset
- [x] tests/password-sign-in.spec.mjs
- [x] templates/site.php: `<meta name="referrer" content="same-origin">` so the post carries the site's origin (found live; without it the platform refuses the post as `invalidOrigin`)
- [x] Proven on a runner: Fenna signs in on the Mijn KVK sign-in page and lands in Mijn KVK
  - 5 Dec 2026, live NC 34.0.6 + PostgreSQL 16, OpenRegister main cfbc9056, mijn-kvk example site: `tests/e2e/mijn-kvk-password-sign-in.spec.ts` passed 4 runs (Chromium); with the meta removed it fails on the platform's answer `/index.php/login?user=…&direct=1` (the movie's defect)
