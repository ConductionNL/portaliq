# Design: the portal's own sign-in page

## The card posts from the page
The "Met een account" card used to submit a real form to the platform's `/login`, so a wrong password left the portal for the platform's own page. The card now posts the same form fields with `fetch` and reads where the platform's answer ended up, after its own redirects (`loginOutcome` in `passwordSignIn.js`):

- the platform's sign-in page again: a wrong password. The card shows its own message, keeps the e-mail address and stays on the portal page.
- a page under `<login>/challenge`: the account has a second step.
- any other page: the visitor is signed in. The browser then opens the account route, which mints the portal session and sends the visitor back to the site. The post itself carries no `redirect_url`, because the account route hands the session token over in the address fragment, and a fetch would lose it.

## What a second step shows
Decision: the platform's own challenge page, reached with `redirect_url` set to the account route, so the visitor returns to the portal session step after the code. A portal skin for the second step (code field in the card) is a follow-up: it needs the platform's challenge providers to be read, which is a larger change than this story. Until then a resident whose account has a second step sees one platform page, between two portal pages.

## session/nextcloud for a signed-out browser
The route no longer redirects to the platform's `/login`. It answers 302 to the own area (`/mijn`), which renders the portal's sign-in page for a signed-out visitor, carrying a same-host `returnTo` path along.
