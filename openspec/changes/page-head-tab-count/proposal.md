# Page head tab count

## Why

Board conduction/PtEnvironment draws a row of tabs under the head of the environment page, and the
tab Toegangsgegevens carries the number of open handovers. A page head could draw tabs to sibling
pages (page-head-tabs) and could count the visitor's own rows per state (page-head-row-counts), but a
tab could not show such a count. Mijn Conduction's environment page had no tabs row at all.

## What changes

- A head tab MAY name a count of the head's rows (`count`, the `as` of one of the head rows' `counts`
  rules). The site shows that number beside the tab's words, and nothing when it is nought or not
  read yet. A head whose tabs show a count reads its rows also when it fills no words from them.
- The server keeps a well-formed `count` on a tab (a field name) and drops anything else.
- Mijn Conduction gives its environment head and its credentials head the tabs Overzicht and
  Toegangsgegevens (Overview, Access details), Toegangsgegevens with the open handovers (keepiq
  `credentialHandovers` in state sent or shown). The board's other tabs (Apps, Koppelingen,
  Gebruikers, Logboek) have no page on the portal yet, so they are left out, never shown as a dead
  link.
- Register 0.262.0, portal schema 0.145.0, so an installed portal imports `count`.

## Boards

conduction/PtEnvironment (tabs under the head).

## Impact

`lib/Service/Cms/PortalHeadButtons.php`, `src/site/lib/pageHead.js`,
`src/site/components/AccountArea.vue`, `css/site-theme.css`, `lib/Settings/portaliq_register.json`,
`lib/Settings/sites/mijn-conduction.json`. `portal.pageHeads` is portal-level: an installed portal
picks the tabs up from a PUT of the portal, not from a site reload.
