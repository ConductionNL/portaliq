# Tasks: link-sent-status-page

- [x] **T1**: `PortalLinkSentText` projects `signInPage.linkSent` (heading + card title required, followable links, at most six items); `PortalSignInText` carries it per language; register schema — PHPUnit `PortalLinkSentTextTest`
- [x] **T2**: `EmailLinkForm` announces a request; `App.vue` shows `EmailLinkSent` in place of the page, trail Home › Log in, leaves it on any route; resend waits a minute with a countdown — `tests/email-link-sent.spec.mjs`
- [x] **T3**: Mijn Zuidwaard writes the board's text, nl + en — `tests/email-link-sent.spec.mjs`
- [ ] **T4**: live check against board zuidwaard/PtSignIn at 1440 (not run in this sandbox)
