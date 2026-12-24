# Proposal: page-head-eyebrow-from-rows

## Why
The board also draws "Open de omgeving", a button to the environment's own host; head buttons could only open a call to action or a page of the site.

The board conduction/PtEnvironment puts the environment's own host above the title: "Omgeving · zuiddrecht.conduction.cloud". A page head could fill its title and lede from the visitor's own rows, but its eyebrow stayed fixed text, so the page read "Omgeving · Gemeente Zuiddrecht".

## What changes
- A page head may carry `filledEyebrow`: a template, or up to three tried in order, filled from the same own rows as `filledTitle` and `filledLede`. Without a filled sentence the plain eyebrow stays.
- mijn-conduction's environment page fills its eyebrow from the first environment's `host` (`Omgeving · {host}`, English `Environment · {host}`).
- A page head button may name a `hostField` instead of an action or route: it opens `https://<host>` from the first own row in a new tab, and is left out without a bare host. mijn-conduction's environment head gets "Open de omgeving" (English "Open the environment") beside "Vraag een app aan".
- Register 0.243.0, portal schema 0.126.0 (above every version the open portaliq PRs claim, the highest being 0.242.0 / 0.125.0 on #4985), so an installed portal imports `filledEyebrow`.

## Impact
- `lib/Service/Cms/PortalHeadRows.php`, `src/site/lib/pageHead.js`, `lib/Service/Cms/PortalHeadButtons.php`, `src/site/lib/menuIcons.js` (OpenInNew), `AccountArea.vue` (the eyebrow over the title and the list head of a page that owns its heading, the host button), `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-conduction.json`.
- Portal-level field on an installed portal: `portal.pageHeads['stackiq:clientEnvironments']` (`filledEyebrow`, `translations.en.filledEyebrow`, `actions`).
