# The Beveiliging card names the real way in

## Why

The Beveiliging card names the way in from the session's `provider`. Only the Nextcloud sign-in and the e-mail link set it. A DigiD or eHerkenning login through the broker left it empty, so the card fell back to "Je logt in via het account van je organisatie.", and an e-mail link session got that same sentence because the card had none for it (found in the review of portaliq#5044, story portaliq#5218).

## What changes

- A broker login records its way in on the session as its own signed claim, `wayIn`. `provider` stays empty on a broker session, because it also picks the OIDC sign-out and the mandate party.
- `wayIn` is never signed as `nextcloud`, so a broker session can never pass for a Nextcloud sign-in and reach the second-step read.
- `GET /portal/api/identity/security` answers `wayIn` from `provider`, else from the session's `wayIn`.
- The card has a sentence for the e-mail link, in nl, en, fr and de.
