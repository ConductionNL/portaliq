# Tasks: page-head-eyebrow-from-rows

- [x] 1.1 `PortalHeadRows` keeps `filledEyebrow` beside `filledTitle` and `filledLede` (one template or up to three).
- [x] 1.2 `pageHead.js` keeps it and `filledHead` fills it; `AccountArea` draws it over the title and in the list head, else the plain eyebrow.
- [x] 1.3 Register schema: `filledEyebrow` on a page head; register 0.243.0, portal 0.126.0.
- [x] 1.4 mijn-conduction environment head: `filledEyebrow` `Omgeving · {host}`, en `Environment · {host}`.
- [x] 1.4b Head buttons: `hostField` in `PortalHeadButtons`, `pageHead.js` (`headHostHref`, bare hosts only), `AccountArea` opens it in a new tab; schema `hostField`; mijn-conduction "Open de omgeving".
- [x] 1.5 Tests: tests/page-heads.spec.mjs, PortalPageHeadsTest, PortalHeadButtonsTest.
- [ ] 1.6 Render check: mijn-conduction Je omgeving at 1440 and 390, signed in.
- [x] 1.7 `hostField` also accepts `https://` addresses (no credentials, other schemes refused); ContributionPage draws the button (`hostHeadButtons` in `pageHead.js`).
