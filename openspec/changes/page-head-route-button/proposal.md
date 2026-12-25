# Page head route button

## Why

Board commonground/PtInvoices draws "Pakket wijzigen" beside the title of
"Facturen en contract". The page has no call to action that changes a
package: that runs on the site's own order page (/bestellen). A page head
button (`pageHeads[].actions`) could only open a call to action of the page,
so the portal could not draw the board's button.

## What changes

- A page head button may name a `route` instead of an `action`: a path of the
  site (one slash first, no scheme, no spaces, at most 200 characters). The
  button then opens that page. An action wins when a button names both; a
  route that is not a path of the site leaves the button out, on the server
  and in the site.
- Mijn commonground.nu gives its invoices head "Pakket wijzigen" (en "Change
  package"), primary, to /bestellen.
