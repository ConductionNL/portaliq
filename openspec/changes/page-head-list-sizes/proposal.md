# Proposal: page-head-list-sizes

## Why
The board conduction/PtEnvironment counts the client's apps in the lede: "Nextcloud 31.0.4 met zeven apps van Conduction. Gehost in Nederland, door Procolix." A page head could count the visitor's own rows per state (`counts`), but not the items of a list on one row. The environment's apps are one list field (`apps`) on its single row, so the lede read "met de apps van Conduction".

## What changes
- A page head row may carry `sizes`: up to three rules, each a list `field` of the collection's first own row and the placeholder `as` its number of items fills. With `spelled: true` the number is written as a word from one to twelve in the page language ("zeven", "seven"); above twelve, and in a language without words, as digits. An empty or missing list leaves the placeholder unset, so the sentence naming it falls back to the next alternative.
- mijn-conduction's environment lede tries "Nextcloud {nextcloudVersion} met {appCount} apps van Conduction. ..." first, then the wording without the count (English "with {appCount} apps of Conduction").
- Register 0.244.0, portal schema 0.127.0 (above every version the open portaliq PRs claim, the highest being 0.243.0 / 0.126.0 on #4991, which this change builds on).

## Impact
- `lib/Service/Cms/PortalHeadRows.php`, `src/site/lib/pageHead.js`, `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-conduction.json`.
- Portal-level field on an installed portal: `portal.pageHeads['stackiq:clientEnvironments']` (`rows[0].sizes`, `filledLede`, `translations.en.filledLede`).
