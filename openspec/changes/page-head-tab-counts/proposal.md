# A page head tab shows the count its menu entry shows

## Why

Board commonground/PtEnvironment draws a count beside two tabs under the head of "Omgeving en
apps": "Updates" with a 1 (one planned update) and "Toegangsgegevens" with a 2 (two handovers
waiting). The resident menu can already count a page's rows (`badges`), but a page head tab drew its
words only, so the client saw the count in the menu and not where the board puts it.

## What changes

- A head tab shows the count the resident menu shows beside the same page: the `badge` of the menu
  item whose link is the tab's route, with the same read-out label. A tab whose page carries no count
  in the menu draws none. No new portal field: the count is the menu's own, so the two never differ.
- The count's look comes from `--nldesign-website-head-tab-count-*` tokens (size, inline padding,
  border radius, clip path, background colour, colour, font size and weight); a pill by default.
- Mijn commonground.nu counts the planned maintenance windows beside "Updates" (`badges`
  `stackiq:clientMaintenance`, status `planned`) and draws the board's yellow diamond.

## Not in this change

- The count beside "Toegangsgegevens": keepiq's `credentialHandovers` needs a `badges` entry over the
  handovers that wait to be viewed, once their status values are confirmed against keepiq.

## Boards

commonground/PtEnvironment (tab counts).

## Impact

- `src/site/lib/pageHead.js` (`tabsWithCounts`), `src/site/components/AccountArea.vue`,
  `css/site-theme.css`, `lib/Settings/sites/mijn-commonground.json`.
- No server or register change: `badges` and `tokens` are existing portal fields, applied by a site
  reload.
