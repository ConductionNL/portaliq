# The portal sign-in posts a request token the platform accepts

## Why
The KvK movie run (portaliq e3f072af) filled the Mijn KVK sign-in page with a working account and pressed "Inloggen", and landed on the platform's own sign-in page with the e-mail prefilled and an empty password. That is the platform's answer to a post whose request token it does not know. The form fetched its token from `/csrftoken` for a visitor who had no session token yet: the site shell renders without a platform layout, so no page had stored a token in the visitor's session.

## What changes
- At send, the form reads the request token from the platform's own sign-in page (`<head data-requesttoken>`), which stores it in the visitor's session as it renders. `/csrftoken` stays as the fallback.
- The form also sends `timezone_offset`, as the platform's own form does.
- The site page sets `<meta name="referrer" content="same-origin">`, as the platform's own sign-in page does. Measured on a runner (workspace-demo run 47581845688, signin-browser.txt): with the token fixed, the browser still posted `Origin: null`, because the instance answers with `Referrer-Policy: no-referrer`, and the platform refused the post as `invalidOrigin`. Other hosts still get no referrer.
- Generic: every portal that asks for the account in the page (`modeLabels.nextcloud.form: password`) gets it. No configuration changes.

## Configuration (KVK)
None. mijn-kvk already asks for the account in the page.
