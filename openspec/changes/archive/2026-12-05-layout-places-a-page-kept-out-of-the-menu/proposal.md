# Proposal: layout-places-a-page-kept-out-of-the-menu

## Why

Board frankendesk/PtHeader draws Mijn Lindenmark's own-area menu as Overzicht, Mijn zaken, Berichten, Documenten, Mijn gegevens; PtDocuments is the Documenten page, every document the ministry sent and the resident sent, per case. Dossiq keeps its resident pages out of the menu (`menu: false`), and a portal's own menu layout could only place items already in the menu, so a page such as dossiq's new Documenten page could not be put in one portal's menu without appearing in every other portal's.

## What Changes

- A portal's `residentMenu.groups` may name a page its app keeps out of the menu; the site shows it there only.
- dossiq contributes `documenten` (menu: false), a documents block for each case (its own PR).
- mijn-lindenmark's header menu gains the Documenten group.

Not in this change: the board's split into "Van het ministerie" and "Van u" across all cases (the page groups per case, each with the ministry's and the resident's documents), the resident's own folder, "Verloopt binnenkort" and the retention note.
