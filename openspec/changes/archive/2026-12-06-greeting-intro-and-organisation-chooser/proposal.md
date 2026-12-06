# The greeting may set values in bold and name the organisation under its line

## Why
Board kvk/PtHome opens Mijn KVK with a 17px intro whose organisation name is bold, an outlined button "Organisatie: Bakkerij De Gouden Korst, eigenaar" under it, and the two greeting buttons bottom-aligned beside that column (y 340, 48 high). compdiff 20261206-0456 reports the organisation button missing, the greeting buttons at y 258 and 50 high, and a plain 16px line.

## What changes
- Portal key `greetingLineStrong`: placeholder names whose values the greeting line sets in bold. Default empty.
- Portal key `greetingOrganisation`: `{label, labels, route}`, a button under the line that names the organisation (same placeholders as the line) and opens a page of the site. Default none.
- Register 0.181.0, portal 0.73.0. Additive. PortalShell carries both keys.
- Optional tokens, each falling back to today's look: `--nldesign-website-account-greeting-gap`, `-greeting-text-max-width`, `-greeting-line-font-size`, `-greeting-line-line-height`, `-greeting-strong-font-weight`, `-greeting-organisation-*`, and `--nldesign-website-account-button-padding-block` (the own area's buttons).
- Portal key `greetingCounts`: a counted sentence after the line, clause per count (`closedToday`, `yourTurn`), singular/plural wording per language; the site counts over the overview's cases and joins the clauses as the page language joins a list (the board's "Je inschrijving is vandaag afgerond en één zaak wacht op jou."). Register 0.193.0, portal 0.83.0. Additive.
- mijn-kvk sets both keys; the kvk token set sets the measures (thematiq).
