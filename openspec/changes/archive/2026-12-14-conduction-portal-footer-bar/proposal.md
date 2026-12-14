## Why

Board conduction/PtFooter (design-system main) draws the client portal's footer as one light row:
the emblem, the links Support, Documentatie, Privacy and Voorwaarden in a line, and the company line
(Conduction B.V. · KVK · Amsterdam) in mono capitals. Portaliq can only draw link columns over a
legal band, so Mijn Conduction showed a navy two-tone footer with columns (pixel round 1 of the
Conduction demo).

## What Changes

- A portal's `footer.layout` may be `bar`: the footer renders as one light row with the logo, every
  footer menu's links (then the legal links no menu carries) in a line, and the colophon at the end.
  `columns`, or unset, keeps today's footer.
- The layout is the same in every language, like `ground` and `brandColumn`.
- Register 0.219.0, portal schema 0.102.0. Additive.
- Mijn Conduction sets `layout: bar` and the board's company line as its colophon.

## Not in this change

- The board's status line ("Alle systemen werken"): a static claim of health would be wrong the day
  something is down, and the portal has no live status source to read.

## Boards

conduction/PtFooter.
