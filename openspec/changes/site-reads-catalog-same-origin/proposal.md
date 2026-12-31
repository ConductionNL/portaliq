# Site reads the catalogue same-origin

## Problem
On a portal's own domain (zuiddrecht.nl, served through the Cloudflare Worker) the home page cannot load "Uitgelichte onderwerpen" or the "Openbare informatie" counts. The site fetches `/index.php/apps/opencatalogi/api/themes` and `/index.php/apps/opencatalogi/api/federation/publications` (`src/site/lib/subjects.js`), and the browser's `connect-src` blocks both calls.

## Change
Portaliq answers both reads itself, on routes under its own `/portal/api/site/` prefix, which the Worker already forwards. The controller asks opencatalogi on the server and returns the same row shapes, so `subjects.js` only changes its two endpoint constants. The Content-Security-Policy stays as it is; nothing widens `connect-src`.

## Out of scope
Search suggestions and document routes, which read other opencatalogi routes and are not part of this report.
