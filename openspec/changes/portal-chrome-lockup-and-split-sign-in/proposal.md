## Why

The client portals mijn-conduction and mijn-commonground do not look like their boards
(conduction/PtHeader, conduction/PtSignIn, commonground/PtSignIn). The header sets the portal name
at the set's logo-text size beside the logo, where the boards draw a lockup. The sign-in page is a
column of cards, where the boards draw a split page: a brand panel and a white card with the form.

## What Changes

- The header block takes two generic options: `eyebrow`, a small label over the portal's name
  (per language), and `lockupWithoutRule`, a lockup without its rule.
- `authentication.signInPage.layout: "split"` sets the page's panel as the brand half of the page
  and the ways in on a card. The panel gains `eyebrow`, `text`, `badges`, `poweredBy` and `tone`
  (`accent` takes the set's accent colour).
- Both client portals set their header and sign-in page in their site definitions, in Dutch and
  English. No other portal changes, and how a client signs in does not change.

## Impact

`src/site/components/BrandHeader.vue`, `src/site/components/chrome/SignInPage.vue`,
`css/site-theme.css`, `lib/Settings/sites/mijn-conduction.json`, `mijn-commonground.json`.
