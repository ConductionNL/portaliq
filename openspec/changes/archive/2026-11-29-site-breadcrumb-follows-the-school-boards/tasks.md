# Tasks: site breadcrumb follows the school boards

- [x] 1. Register 0.71.0, portal 0.14.0: `breadcrumb`; l10n of its title and description.
- [x] 2. `PortalShell::breadcrumb()` in the projection; PortalShellTest; register test pins and validation.
- [x] 3. `lib/crumbWords.js` and `App.vue`: the last crumb's words; the sign-in page's crumb.
- [x] 4. `css/site-theme.css`: a lone sign-in card as one row.
- [x] 5. `tests/site-look/breadcrumb-words.spec.mjs`.
- [x] 6. Live check on :8092 (needs learniq's `portal.breadcrumb: "page"` for the words; the sign-in crumb and card need nothing).
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, the four school example sets on their designed thematiq sets, with learniq#2955 (`breadcrumb: "page"` declared and filled by the provisioner; all four portals stored `page`). `/zoeken` reads "Home › Nieuws en documenten" on Vaartveld and De Wilgenboom (was "Home › Nieuws"); Vaartveld's "Ziek melden en verlof" reads "Home › Praktisch › Ziek melden en verlof" as vaartveld/Contentpagina draws; the own area shown to a visitor reads "Home › Inloggen" on both; De Wilgenboom's lone DigiD card is one row, the mark beside the title with "Met de DigiD-app of met een sms-code" under it and the button below, as wilgenboom/Inloggen draws.
