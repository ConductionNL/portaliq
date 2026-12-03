# Proposal: example-site-mijn-kvk

## Why

KVK movie step 5 (2 Dec 2026): Fenna Roelofs signs in to the KVK business portal with the account
the clerk made for Bakkerij De Gouden Korst (`account-for-a-register-object`) and lands on her
overview. The KVK example has no portal. The boards kvk/PtStart, PtHeader, PtOverview and PtFooter
(design-system #1320) draw it.

## What changes

- A new example site `lib/Settings/sites/mijn-kvk.json`, installed with
  `occ portaliq:example-site:install mijn-kvk` like `zuiddrecht` and `open-publicaties`:
  - the portal `mijn-kvk` ("Mijn KVK", organisation `kvk`, theme `kvk`, locales nl and en), whose
    only way in is `nextcloud` ("Met je KVK-account"), with the board's sign-in page title and
    intro, a short resident menu (overview, inbox, cases, tasks, details, account), help and footer;
  - the start page `/` after PtStart: heading, intro, the three points, the sign-in card, "Wil je
    iets regelen zonder in te loggen?" with the board's six tasks, "Hulp nodig?".
- No code: configuration of the existing site renderer and widgets. The signed-in overview is
  portaliq's own overview; the account's `organisationName` claim names the company there.

## How the demo uses it

`occ portaliq:example-site:install mijn-kvk` and
`occ config:app:set portaliq object_account_portal --value=mijn-kvk`, so dossiq's
"Create account" makes accounts for this portal.

## Decisions to confirm

- The six tasks lead to `/mijn` (sign in first) until their forms exist; lane KMD puts the move
  request form at its own route and repoints "Wijziging doorgeven".
- The demo's DigiD/eHerkenning cards of PtStart are left out: the business signs in with the
  account the clerk made, which is the account route.
- PtOverview's own layout (greeting with the KVK number, "Je organisatie" card) is a follow-up on
  the overview renderer; this change gives the portal and its start page.
