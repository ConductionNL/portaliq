# Page head tabs

## Why

Board commonground/PtInvoices draws a row of tabs under the head of "Facturen en contract":
"Facturen", "Contract en afspraken" and "Verbruik per maand", the current one underlined in yellow.
They are links between sibling pages of the own area, not filters over one table. A page head
(`pageHeads`) could carry an eyebrow, a lede and buttons, but no such links, so the portal could not
draw the board's row and a client found the contract page only through the menu.

## What changes

- A page head MAY carry `tabs`: up to six links to pages of the site, each a `route` (a path of the
  site, as a head button's route) and its words (`label`, `labels` per language). A tab without a
  route of the site or without words is left out, on the server and in the site.
- The site draws them under the head as a navigation landmark; the tab whose route is the page on
  screen is marked current (`aria-current="page"`). The look comes from
  `--nldesign-website-head-tab-*` tokens; a phone scrolls the row sideways.
- Mijn commonground.nu gives its invoices head and its contracts head the tabs "Facturen" and
  "Contract en afspraken", and the board's look (15px, 600, the current one 700 navy over a 3px
  #f6ad00 line, a 1px #e3e3e3 rule).
- "Verbruik per maand" stays off: no page draws the usage per month yet (no tab without a page).
- Register 0.235.0, portal schema 0.118.0, so an installed portal imports `tabs` (main was at 0.234.0
  when this merged it in).

## Boards

commonground/PtInvoices (tabs under the head).

## Impact

- `lib/Service/Cms/PortalPageHeads.php`, `src/site/lib/pageHead.js`, `src/site/components/AccountArea.vue`,
  `css/site-theme.css`, `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-commonground.json`.
- Portal-level field on an installed portal: `pageHeads` (and `tokens`), applied by a site reload.
