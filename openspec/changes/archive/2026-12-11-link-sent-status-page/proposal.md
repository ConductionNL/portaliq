# Proposal: link-sent-status-page

## Why

Board zuidwaard/PtSignIn (design-system e312b6ca, demo-business-style NOTE 11 Dec 03:10Z) draws the
page after "Stuur mij een inloglink" on the Mijn Zuidwaard start: "Kijk in je mail", three steps, help
when no mail comes, a card with the address, the sent time, 15 minutes and one use, "Opnieuw sturen"
disabled for a minute with a countdown and "Ander e-mailadres gebruiken", three tiles and a line for
staff. PortalIQ showed one sentence under the form.

## What changes

- `authentication.signInPage.linkSent` (and per language): the status page's text, projected by
  `PortalLinkSentText`; the register schema describes it.
- The e-mail form announces a request on window; the site shows `EmailLinkSent` in place of the page
  when the portal wrote the page, under Home › Log in. Resend waits a minute, counting down.
- Mijn Zuidwaard writes the board's text in Dutch and English.

## Impact

portaliq only. A portal without `linkSent` keeps the sentence. The mail itself is unchanged: its
subject is the app's ("Uw inloglink voor Mijn Zuidwaard", formal register) and the sender is the
instance's mail setting (inloggen@zuidwaard.example is configuration on the demo host).
