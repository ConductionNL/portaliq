# Record page head tabs

## Why

Board commonground/PtEnvironment is the page of one environment, and it draws
the row of tabs (Apps, Updates, Toegangsgegevens and the rest) under the
environment's own head. On the portal that page is stackiq's record page
`environment`. A record page draws its own heading, and the account area
leaves out every pageHeads tab when the page owns its heading. So the client
loses the tabs as soon as they open their environment (portaliq#5269, render
of 27 Dec 2026).

## What changes

- A pageHeads entry for a record page (`<app>:<page>`, for example
  `stackiq:environment`) may carry `tabs`. The record page draws them under its
  own head, the same row and the same rules as on a list page: a tab is a route
  of the site, and the tab whose route the visitor came from is marked current.
- Only `tabs` is read from such an entry. A record page keeps its own title,
  eyebrow and buttons from `recordHeads`.
- mijn-commonground gives `stackiq:environment` the tabs of
  `stackiq:clientEnvironments`.

## Not in this change

The board's tabs Domein en inloggen, Back-ups and Koppelingen still have no page.
