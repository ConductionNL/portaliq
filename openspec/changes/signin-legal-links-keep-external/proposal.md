# A legal link to another site keeps its address on the sign-in

## Why

The full-page sign-in of a closed portal shows the portal's legal links in a row under the panel. Every one of them went through the site's route addressing, also a link to another site. On mijn-commonground, "Privacy" (`https://www.conduction.nl/privacy/`) and "Open source" (`https://github.com/ConductionNL`) became `…/site?portal=mijn-commonground&route=https%3A%2F%2F…`, an address inside the portal that opens no page. Found while rendering the board commonground/PtFooter for portaliq#5266.

The footer itself already gets this right, and the site-navigation spec already says a link to another site stays as authored. The sign-in row did not follow it.

## What changes

- The sign-in row's legal links use the footer's rule: a site route in the site's own addressing, a link to another site as authored.
- A link to another site opens in a new tab with `rel="noopener noreferrer"`, as in the footer.
- The footer scenario of the site-navigation requirement names the sign-in row.

## Impact

- `src/site/App.vue`: the sign-in foot row.
- No register or schema change.
