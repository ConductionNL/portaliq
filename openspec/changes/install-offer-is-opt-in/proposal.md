# Install offer is opt-in

## Why
zuiddrecht.nl opened its first visit with the dialog "App installeren. Wilt u deze app op uw apparaat installeren?". A visitor of a municipal website came for a page, not for an app. The offer came from `InstallBanner`, mounted whenever the browser fired `beforeinstallprompt`, and the page head always linked the web app manifest, so the browser could offer an install by itself too. The portal schema had no setting for it.

## What changes
- The portal schema gets `installOffer` (boolean, default false).
- The site's page config carries it. Without it the site neither keeps the browser's `beforeinstallprompt` nor links the web app manifest from the page head.
- A portal that turns it on keeps the dismissible offer of REQ-SRP-046 as before.

## Impact
Every existing portal stops offering an install until it opts in. Register 0.282.0, portal schema 0.162.0 (additive).
