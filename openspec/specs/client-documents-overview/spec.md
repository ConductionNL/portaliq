# client-documents-overview Specification

## Purpose
A client sees every document the portal holds for them on one Documenten page, newest first, read only through their own scoped reads.

## Requirements

### Requirement: The documents page lists every document the client has in one table (REQ-CDO-001)

The documents page MUST list the signed-in client's own rows of every collection the site names in
one table, newest first, with title, folder, date and, when the site names a word for it, status.
Each collection MUST be read through the visitor's own subject-scoped reads. Board:
conduction/PtDocuments ('Alle documenten').

#### Scenario: Contracts and invoices in one table
@e2e exclude render check in the conduction demo first; the unit specs cover the order and the scope
- GIVEN Gemeente Zuiddrecht has a contract started on 14 March 2024 and an invoice of 1 December 2026
- WHEN Fatima opens Documenten
- THEN the table shows the invoice first, then the contract, each with its folder and date

#### Scenario: A row of another organisation is never listed
@e2e exclude render check in the conduction demo first; the unit specs cover the order and the scope
- GIVEN another organisation has an invoice in shillinq
- WHEN Fatima opens Documenten
- THEN that invoice is not in the table, because the scoped read never answers it

### Requirement: A folder without a source stays off the page (REQ-CDO-002)

A folder the board draws but no app holds for the client MUST NOT be shown, neither in the 'Mappen'
card nor as rows or placeholders in the table. A request for a missing document MUST go through a
ticket, as the card's note says.

#### Scenario: No SLA folder while nothing holds the SLA
@e2e exclude render check in the conduction demo first; the unit specs cover the order and the scope
- GIVEN no app holds an SLA document for Gemeente Zuiddrecht
- WHEN Fatima opens Documenten
- THEN the 'Mappen' card shows Alles, Contracten and Facturen only

### Requirement: The table counts its documents and an empty table offers a way on (REQ-CDO-003)

The line under the 'Alle documenten' heading MAY count the rows (`{count}` in the authored line,
board: '38 documenten, nieuwste eerst'); the count MUST be every row the client's sources hold, not
only the rows the table's limit shows, and the line MUST be left out while there is nothing to
count. An empty table MUST say a calm sentence the site authors and MAY offer one action the site
names (ask for a document through a ticket), never a bare 'Geen items.'. Board: conduction/PtDocuments.

#### Scenario: The line counts the documents
@e2e exclude render check in the conduction demo first; the unit specs cover the count
- GIVEN Gemeente Zuiddrecht has one contract and three invoices
- WHEN Fatima opens Documenten
- THEN the line under 'Alle documenten' reads '4 documenten, nieuwste eerst'

#### Scenario: An empty table offers a ticket
@e2e exclude render check in the conduction demo first; the unit specs cover the empty state
- GIVEN Gemeente Zuiddrecht has no contract and no invoice yet
- WHEN Fatima opens Documenten
- THEN the card says that her contracts and invoices appear here, offers 'Vraag een document aan' and shows no count

### Requirement: The documents page shows the latest invoices with their amount (REQ-CDO-004)

A source of the own-record list MAY name an amount field; its rows MUST then show the amount in
euros in an amount column, and a table none of whose rows has an amount MUST NOT draw that column.
The documents page MUST show a 'Facturen' card above 'Alle documenten' with the client's three
latest invoices, each with its amount and status, under the payment term line. Board:
conduction/PtDocuments ('Facturen').

#### Scenario: The latest invoices with their amount
@e2e exclude render check in the conduction demo first; the unit specs cover the amount and the card
- GIVEN Gemeente Zuiddrecht has invoices 2026-118 of EUR 4.840 (open) and 2026-107 (paid)
- WHEN Fatima opens Documenten
- THEN the 'Facturen' card lists 2026-118 first with EUR 4.840,00 and its status, then 2026-107

### Requirement: The table may search its documents (REQ-CDO-005)

A placement of the own-record list MAY set `search: true`. With it, and once the table holds a row,
a labelled search field MUST stand above the table, and the table MUST keep only the rows whose
title, note, folder or status holds every word typed, ignoring case and accents, among the newest
rows the table can show (at most 50). An empty search MUST keep every row. A search that matches
nothing MUST say so in its own sentence and MUST NOT show the empty table's sentence or action. The
count in the line under the heading MUST stay the count of all documents. Without `search` no field
is drawn. Board: conduction/PtDocuments ('Zoek in documenten').

#### Scenario: A search keeps the documents that hold every word
@e2e exclude render check in the conduction demo first; the unit specs cover the search
- GIVEN Gemeente Zuiddrecht has contract CON-2024-018 and invoices 2026-118 (open) and 2026-107 (paid)
- WHEN Fatima types "factuur betaald" in 'Zoek in documenten'
- THEN only invoice 2026-107 is listed
- AND the line under the heading still reads '3 documenten, nieuwste eerst'

#### Scenario: A search without a match says so
@e2e exclude render check in the conduction demo first; the unit specs cover the search
- GIVEN the same documents
- WHEN Fatima types "offerte"
- THEN the card says 'Geen documenten gevonden met deze zoekterm.' and offers no ticket

### Requirement: Each folder opens its own Documenten page (REQ-CDO-006)

Every folder in the 'Mappen' card (Alles, Contracten, Facturen, and a folder added later) MUST open
a page of the site that lists exactly that folder's documents, with the folder marked as the one on
screen. A folder MUST NOT link to a route under `/mijn` that a contribution has to offer, because a
route no contribution offers opens the portal's default section (Mijn zaken). No link on the site
MAY open Mijn zaken on mijn-conduction, which has no cases. Board: conduction/PtDocuments.

#### Scenario: Facturen opens the invoices
@e2e exclude render check in the conduction demo first; tests/mijn-conduction-site-links.spec.mjs covers the links
- GIVEN Fatima is on Documenten
- WHEN she opens the folder Facturen in the 'Mappen' card
- THEN she sees the page Facturen with her invoices only, and Facturen is marked in the card
- AND she never sees the page 'Mijn zaken'

#### Scenario: Each paper folder has its own page
@e2e exclude render check in the conduction demo first; tests/own-record-list.spec.mjs covers the pages and links
- GIVEN a client whose contract carries an SLA, a processing agreement and a monthly report
- WHEN they open Documenten
- THEN the 'Mappen' card lists SLA, Privacy and Rapportages next to Contracten and Facturen
- AND each opens its own page (`/documenten/sla`, `/documenten/privacy`, `/documenten/rapportages`) listing only that folder's papers
- AND the English pages show the folders as SLA, Privacy and Reports

### Requirement: The invoices page states the client's payment agreement (REQ-CDO-008)

The Facturen page MUST show, beside the invoices, a 'Betaalafspraken' card with the client's own
payment term in days after the invoice date (shillinq `myBilling.paymentTermDays`), how its
invoices arrive and the address they go to (`myBilling.deliveryMethod` in the site's words,
`myBilling.invoiceEmail`), and the
purchase-order number and contract number of the client's newest contract (pipelinq
`clientContracts`). A value the client's rows do not hold MUST be left out, never written in the
site. Under it a card MUST offer to ask a question about an invoice through a ticket. Board:
conduction/PtInvoices.

#### Scenario: Fatima sees her payment term beside her invoices
@e2e exclude render check in the conduction demo first; tests/invoice-payment-terms.spec.mjs covers the placement
- GIVEN Fatima's organisation pays 30 days after the invoice date under contract CON-2024-031
- WHEN she opens Documenten > Facturen
- THEN the card 'Betaalafspraken' reads 'Termijn 30 dagen na de factuurdatum' and 'Contract CON-2024-031'
- AND the card 'Klopt er iets niet?' opens the tickets page to ask about an invoice

#### Scenario: Fatima sees how her invoices arrive and where to
@e2e exclude render check in the conduction demo first; tests/invoice-payment-terms.spec.mjs covers the facts and their words
- GIVEN Fatima's organisation receives e-invoices through Peppol at crediteuren@zuiddrecht.nl
- WHEN she opens Documenten > Facturen
- THEN the card 'Betaalafspraken' reads 'Factuur E-factuur (UBL) via Peppol' and 'Naar crediteuren@zuiddrecht.nl'

### Requirement: Each folder counts its documents (REQ-CDO-007)

A link in the 'Mappen' card MAY name the collections it counts (`count`: one `{app, collection}` or
a list). Signed in, the link MUST show the number of rows those collections hold for the visitor,
summed, as a pill at the end of the row ('Alles 9', 'Contracten 4', 'Facturen 5'). While a
collection is not read, failed or is not offered, the link MUST show no number rather than a number
that is too low. Signed out no link shows a number, and a link list without a counting link never
receives the signed-in data. Board: conduction/PtDocuments.

#### Scenario: The folders count the documents
@e2e exclude render check in the conduction demo first; tests/link-list-side-menu.spec.mjs covers the counts
- GIVEN Fatima's organisation has 4 contracts and 5 invoices
- WHEN she opens Documenten
- THEN the 'Mappen' card reads 'Alles 9', 'Contracten 4' and 'Facturen 5'

#### Scenario: A folder whose collection cannot be read shows no number
@e2e exclude a failed read cannot be made in the demo; tests/link-list-side-menu.spec.mjs covers it
- GIVEN the invoices cannot be read
- WHEN Fatima opens Documenten
- THEN 'Contracten 4' still shows its number and 'Alles' and 'Facturen' show none

### Requirement: Each document row names its file type (REQ-CDO-009)
A source of the documents table MAY name the file type its documents download as (`kind`, at most
six letters or digits, such as `PDF`). Every row of that source MUST show that type as a short badge
in front of its name. A source without a valid `kind` MUST show no badge, so a row never claims a
type nobody configured. mijn-conduction's contracts and invoices download as PDF. Board:
conduction/PtDocuments.

#### Scenario: A contract row shows PDF
@e2e exclude render check in the conduction demo first; tests/own-record-list.spec.mjs covers the badge
- GIVEN Fatima is on Documenten and her contract source names `kind: PDF`
- WHEN the table shows her contract CON-2024-031
- THEN the row shows the badge PDF in front of the contract's name

### Requirement: The strip cards folder shows each strip card with the hours left (REQ-CDO-014)

The 'Mappen' card MUST carry a folder Strippenkaarten that opens a Documenten page of its own. That
page MUST show each prepaid hour bundle (strip card) of the visitor's own organisation as a card:
its title and number, the hours left of the hours bought ("14,5 uur over van 40"), a bar of the
share used, the term ("Gekocht op 1 september 2026. Geldig tot 1 september 2027.") and its state
in a data badge whose text says it (Loopt, Op, Verlopen). Running cards come first. A bundle
without hours bought is left out; the block never makes up a figure. The rows come from the
subject-scoped collection the placement names (shillinq `myStripCards`), the field names are the
placement's. The bookings table under the cards waits on the bookings collection (shillinq change
portal-client-strip-cards, task 4) and is not part of this requirement. Board: conduction/PtStripCards.

#### Scenario: Fatima sees how many hours are left on her strip card
@e2e exclude render check in the conduction demo first; tests/prepaid-hours.spec.mjs covers the card
- GIVEN Fatima's organisation bought a strip card of 40 hours and 25,5 hours are booked
- WHEN she opens the folder Strippenkaarten in the 'Mappen' card
- THEN she sees a card "14,5 uur over van 40" with the state Loopt and the term
- AND Strippenkaarten is marked in the card

### Requirement: A search field elsewhere on the page may narrow the table (REQ-CDO-013)

The site SHALL offer a search field widget, `nlSearchField`, with a `placeholder`, a `label` for
screen readers (the placeholder when absent) and a `target`. A documents list whose `searchFrom`
names that target SHALL narrow its rows by what the visitor types in the field, as its own search
does (REQ-CDO-005), and SHALL NOT draw a search field of its own. A list SHALL NOT react to a
field whose target it does not name. A field without a target SHALL NOT be drawn. Without
`searchFrom`, a list SHALL behave as before.

#### Scenario: The documents search on the right of the head band
- **GIVEN** the documents page of `mijn-conduction` with an `nlSearchField` on row 0, columns 8 to 12 (row 1 on the invoices pages, where a button stands beside the heading), its placeholder 'Zoek op naam of factuurnummer' and its target `mc-docs-all`
- **AND** the Alle documenten list with `searchFrom: mc-docs-all`
- **WHEN** a signed-in client opens the page at 1440 px
- **THEN** the search stands on the right of the white head band, level with the heading (board conduction/PtDocuments)
- **AND** the Alle documenten card shows no search field of its own
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'every mijn-conduction documents page puts the search on the right of its head band' (node); the place on the band is checked by the 1440 px render on the story

#### Scenario: The search field shows a magnifier
- **GIVEN** an `nlSearchField` with a target
- **WHEN** the page draws it
- **THEN** a magnifier stands at the start of the field, hidden from screen readers, and the typed text starts after it (board conduction/PtDocuments)
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'the search field draws a magnifier that screen readers skip' (node); the look is checked by the 1440 px render on the story

#### Scenario: Typing in the head band narrows the table
- **GIVEN** the same page, with an invoice 'Factuur F-2026-014' and an SLA in Alle documenten
- **WHEN** the client types 'f-2026' in the search in the head band
- **THEN** Alle documenten lists the invoice and not the SLA
- **AND** the open invoices card above it, which names no `searchFrom`, keeps every row
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'a query reaches the list that listens under the field's target, and no other' (node)

#### Scenario: A field without a target
- **GIVEN** an `nlSearchField` without a `target`
- **THEN** the page draws no field for it and announces nothing
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'without a target nothing is announced and nothing listens' (node)

### Requirement: A documents list may draw its lede on the right of its heading (REQ-CDO-014)

A documents list (`nlOwnRecordList`) SHALL accept `ledeBeside`. With it, the list SHALL draw its
lede on the heading's line, on the right, and the lede SHALL wrap under the heading when the line
has no room. Without it, a list SHALL draw its lede under the heading as before.

#### Scenario: Facturen with its payment note on the right
- **GIVEN** the documents page of `mijn-conduction`, whose open invoices list has `ledeBeside`
- **WHEN** a signed-in client opens the page at 1440 px
- **THEN** 'Op factuur, geen automatische incasso.' stands on the right of the heading 'Facturen', on its line (board conduction/PtDocuments)
- **AND** the count line of Alle documenten stands on the right of its heading the same way
- @e2e exclude covered by tests/documents-lede-beside.spec.mjs 'the documents pages put the invoices note and the documents count beside their headings' (node); the place is checked by the 1440 px render on the story

#### Scenario: A narrow screen
- **GIVEN** the same page at 390 px
- **THEN** the lede wraps under its heading and nothing overflows the screen (board conduction/PtDocumentsPhone)
- @e2e exclude covered by tests/documents-lede-beside.spec.mjs 'a lede beside its heading wraps under it when the line is full' (node); the width is checked by the 390 px render on the story
