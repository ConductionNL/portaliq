## ADDED Requirements

### Requirement: A portal may declare its own overview

A portal's site definition MAY declare `overview`: an ordered list of blocks, each naming the app
and the collection it reads. When it is present, `/mijn` MUST render those blocks, in that order,
instead of the overview composed from contributed home pages. When it is absent, `/mijn` MUST stay
as it is. A block whose app does not contribute to the portal MUST NOT show, unless the block wrote
its own empty sentence (`empty` or `empties`): then it MUST show as its card with its heading and
that sentence in the page language, so the overview keeps the board's frame before there is data.

#### Scenario: The client portal opens on its declared overview

- **GIVEN** the portal mijn-conduction declares an overview with a greeting band, figures and the
  tickets of pipelinq's `clientRequests`
- **WHEN** Fatima signs in and opens `/mijn`
- **THEN** she sees the greeting band, the figures and her organisation's open tickets
- **AND** she does not see the generic "Wat je nog moet doen" section

#### Scenario: A block of an app that does not contribute stays out

- **GIVEN** the declared overview names shillinq's `salesInvoices`
- **AND** shillinq does not contribute to the portal
- **WHEN** the overview renders
- **THEN** that block does not show and the others do
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a declared overview keeps its order and drops an app that does not contribute' (node)

#### Scenario: A block that wrote its empty sentence keeps its card

- **GIVEN** the declared overview names stackiq's `clientEnvironments` under "Je omgeving" with the
  empty sentence "Je omgeving staat hier zodra we die voor je hebben ingericht."
- **AND** stackiq does not contribute to the portal yet
- **WHEN** the overview renders
- **THEN** the "Je omgeving" card shows with that sentence, not a bare "Geen items."

### Requirement: A declared overview may place blocks in a side column

A block of the declared overview MAY name its `place`: `top`, `main` or `aside`. A block without a
place MUST stand in `top` when it is the greeting or the figures, and in `main` otherwise. When at
least one block stands in `aside`, the overview MUST draw the `top` blocks across the page, then the
`main` blocks in a main column of two thirds beside the `aside` blocks in a side column of one third,
each in the portal's order; below 48em the side column MUST stand under the main column. Such an
overview draws its own side column, so its blocks MUST NOT also draw the portal's `blockNotes` meant
for the app pages' side columns. When no block stands in `aside`, the overview MUST stay one flow in
the portal's order, as before.

#### Scenario: The client overview draws the board's side column

- **GIVEN** the portal mijn-conduction places "Je omgeving" and "Open tickets" in `main` and
  "Volgende stap" and "Berichten" in `aside` (board conduction/PtHome)
- **WHEN** Fatima opens `/mijn` at 1440 px
- **THEN** the greeting band and the figures stand across the page
- **AND** "Je omgeving" and "Open tickets" stand in the main column beside "Volgende stap" and "Berichten"
- **AND** the notes "Toegangsgegevens" and "Back-ups" of the environment page do not show on the overview

#### Scenario: An overview without a side block stays one flow

- **GIVEN** the portal mijn-commonground places no block in `aside`
- **WHEN** the overview renders
- **THEN** its blocks stand one under the other in the portal's order
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a declared overview without an aside block stays one flow in its order' (node)

### Requirement: A figures block shows key figures and a calm empty value

The `figures` block MUST show each figure with its label and value. A figure's value MUST come from
the collection it names: a count of its rows, a count of the rows that match a filter, or one field
of its first row, a byte count written as kB, MB, GB or TB when the source says `format: bytes`.
A figure without a source, or whose source cannot be read, MUST show the portal's
empty value for it and MUST NOT show an error or a zero. While a figure shows its empty value it MUST
show its own `emptyNote` under it, or no note, never the note written for a value. A figure MAY name a
`state` (board conduction/PtHome: "Gepland"); it MUST be shown beside the label only while the
figure shows a real value, never beside its empty value. A figure MAY name a `noteFrom` (board
conduction/PtHome: "Nextcloud 32, 20:00 tot 22:00"): a note filled from the row its value comes from
(the soonest row of a `soonest` figure, the first row of a field figure), where `{field}` is that
field, `{field:time}` its time of day and `{field:day}` its day. It MUST stand under the value
instead of the plain note only when every placeholder has a value; otherwise the plain note stands.

#### Scenario: A figure without a source

- **GIVEN** the figure "Uptime" names no collection and the empty value "Nog niet gemeten"
- **WHEN** the overview renders
- **THEN** the figure shows "Nog niet gemeten"
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a figure without a source shows the empty value' (node)

#### Scenario: An empty figure does not repeat itself

- **GIVEN** the figure "Facturen" has the empty value "Geen open facturen", the note "open facturen" and no `emptyNote`
- **AND** its source cannot be read
- **WHEN** the overview renders
- **THEN** the figure shows "Geen open facturen" with no note under it
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'an empty figure shows its own note or none, never the note of a value' (node)

#### Scenario: A state only over a real value

- **GIVEN** the figure "Volgende update" with the state "Gepland" and the empty value "Nog niet gepland"
- **WHEN** no maintenance is planned
- **THEN** the figure shows "Nog niet gepland" without a state
- **AND** once a maintenance window is planned, it shows its date with "Gepland" beside the label
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a state chip stands only beside a real value, in the page language' (node)

#### Scenario: The next update names its window

- **GIVEN** the figure "Volgende update" with the note "van je omgeving" and the `noteFrom` "{title}, {startsAt:time} tot {endsAt:time}"
- **AND** the soonest planned window is "Release 2026.12" on 18 December from 20:00 to 22:00
- **WHEN** the overview renders
- **THEN** the figure shows "18 dec" with "Release 2026.12, 20:00 tot 22:00" under it
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a figure note may be filled from the row its value comes from, never half' (node)
- **AND** a planned window without an end shows "van je omgeving" instead

#### Scenario: A figure adds up the open invoices

- **GIVEN** the figure "Facturen" sums `netAmount` over the rows of `salesInvoices` whose
  `lifecycleState` is issued, overdue or disputed, with the prefix "€ " (board conduction/PtHome)
- **AND** the organisation has one issued invoice of 4840 and older ones that are paid
- **WHEN** the overview renders in Dutch
- **THEN** the figure shows "€ 4.840"
- **AND** with no open invoice it shows its empty value "Geen open facturen", never "€ 0"

@e2e exclude value folding is a plain function, covered by the node test tests/mijn-figures.spec.mjs ('a sum figure adds up ...') and PHPUnit PortalOverviewTest; a browser run needs shillinq invoices seeded (workspace-demo)

#### Scenario: A figure counts open tickets

- **GIVEN** the figure "Tickets" counts the rows of `clientRequests` whose status is open
- **AND** three of the organisation's tickets are open
- **WHEN** the overview renders
- **THEN** the figure shows 3
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a figure counts the rows that match its filter' (node)

#### Scenario: A figure counts the apps of the environment

- **GIVEN** the figure "Apps" reads the field `apps` of the first row of `clientEnvironments`
- **AND** the organisation's environment lists twelve apps
- **WHEN** the overview renders
- **THEN** the figure shows 12
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a list field of the first row reads as how many entries it holds' (node)

#### Scenario: A figure writes a byte count as storage

- **GIVEN** the figure "Opslag" reads the field `storageUsedBytes` of the first row of `clientEnvironments` with `format: bytes`
- **AND** the organisation's environment uses 1840000000000 bytes
- **WHEN** the overview renders in Dutch
- **THEN** the figure shows "1,84 TB"
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a field with format bytes reads as kB, MB, GB or TB in the page language' (node)

### Requirement: A detail block on the overview opens on one record

A `detail` block on the declared overview MUST show one record of its collection as a card: the first
row whose `opensRow.field` holds one of its `opensRow.in` values. It MUST leave the fields named in
`omit` off the card, so the overview draws the few facts its board shows and the record page keeps
the rest. Without a matching row it MUST show nothing rather than an empty table.

#### Scenario: The client's environment as a short card

- **GIVEN** the overview declares a `detail` block over `clientEnvironments` that opens on the row whose status is active and omits the hosting and back-up fields
- **AND** the organisation has one active environment
- **WHEN** the overview renders
- **THEN** "Je omgeving" shows that environment's address, status, package, Nextcloud version and users as labelled facts
- **AND** it shows no table and no column headers


### Requirement: A detail block on the overview may keep only the fields it names

A `detail` block on the declared overview MAY carry `only`, a list of field names. The card MUST
then show only those fields, both among its facts and as tables of lines, and still leave out any
field named in `omit`. An empty or absent `only` MUST show every field, as before.

#### Scenario: Apps on the commonground overview

- **GIVEN** the overview declares a `detail` block over `clientEnvironments` with `only: [apps]`
- **WHEN** the overview renders
- **THEN** the card shows the environment's apps as a table of lines and none of its other 32 fields

### Requirement: A collection block on the overview may draw its rows as tiles

A `collection` block of the declared overview MAY take `display: tiles` with the same `rows` keys a
blockLayout list takes (`titleTemplate`, `subtitleTemplate`, `statusField`, `statusTones`,
`translations`). The overview MUST then draw one tile per row: a status mark in the row's tone,
the title and the line under it, three to a row on a wide screen and one on a narrow screen
(board commonground/PtStart, "Gezondheid van je omgeving"). The status MUST also read in words, so
the colour is never the only signal. Without `rows` the block MUST draw as before.

#### Scenario: The health of the environment shows as tiles

- **GIVEN** mijn-commonground's overview declares stackiq's `clientEnvironmentChecks` with
  `display: tiles` and rows titled by the service, the check's text under it and the state as status
- **WHEN** Sanne opens `/mijn`
- **THEN** she sees one tile per service with its state, not a table with column headers
### Requirement: A collection block on the overview may keep only the rows it names

A `collection` block of the declared overview MAY carry `where: {field, in}`. The block MUST then
show only the rows whose `field` holds one of the `in` values, before its `limit` applies, so
"Open tickets" lists only open ones (boards conduction/PtHome, commonground/PtStart). A malformed
condition MUST be dropped, and the block then shows every row as before.

#### Scenario: A resolved ticket stays off the overview

- **GIVEN** the overview's "Open tickets" block keeps `status` in new, open, in_progress and
  awaiting_customer
- **AND** the organisation has a resolved ticket
- **WHEN** the client opens `/mijn`
- **THEN** the resolved ticket is not in the block and the open ones are

### Requirement: A collection block on a contributed page may pick its columns

A portal's `blockLayout` entry for a `collection` block MAY carry `columns`, the same list of field
names as an overview block. The page's table MUST then draw only the collection's columns for those
fields, in that order (board conduction/PtTickets: Ticket, Prioriteit, Status, Afspraak and
Behandelaar, no Categorie or Ingediend). The projector MUST keep field names only, each once, at
most twenty; a name the collection has no column for MUST be skipped, and without a name left the
table draws the collection's own columns.

#### Scenario: The tickets page shows the board's columns

- **GIVEN** mijn-conduction lays out pipelinq's `clientRequests` table with `columns` title, priority, status, agreement and handlerName
- **AND** the collection declares Onderwerp, Categorie, Prioriteit, Status, Ingediend and Afspraak
- **WHEN** the client opens the tickets page
- **THEN** the table draws Onderwerp, Prioriteit, Status and Afspraak, in that order
- **AND** Behandelaar joins them once the collection declares a `handlerName` column

### Requirement: A collection block on the overview may pick its columns

A `collection` block of the declared overview MAY carry `columns`, a list of field names. Its table
MUST then draw only the collection's columns for those fields, in that order, so "Open tickets" on
the overview shows Ticket, Status, Afspraak and Behandelaar while the tickets page keeps every
column (board conduction/PtHome). A name the collection has no column for MUST be skipped; when no
name is left, or `columns` is malformed, the table draws the collection's own columns as before.

#### Scenario: The overview shows the board's ticket columns

- **GIVEN** the overview's "Open tickets" block picks `title`, `status` and `agreement`
- **AND** the tickets collection declares Onderwerp, Categorie, Prioriteit, Status, Ingediend and Afspraak
- **WHEN** the client opens `/mijn`
- **THEN** the block's table draws Onderwerp, Status and Afspraak, in that order
- **AND** a tickets page whose layout picks no columns still draws all six

### Requirement: A widget block on the overview mounts a live widget

A `widget` block on the declared overview MUST mount the public live site widget its `widget`
names (`widgetKey`, `nl` and a capital, with its plain `props`), the way a side-column note mounts
one, so a card the board draws with its own layout (board commonground/PtStart "Opslag en
gebruikers": storage and licences as meters) is a placement of a generic widget, not page code. The
widget MUST read through its own subject-scoped read with the signed-in visitor's data. A `widget`
block without a public widget key MUST stay out of the overview, on the server and in the site.

#### Scenario: Storage and users on the client's overview

- **GIVEN** the overview declares a `widget` block with `widgetKey` nlOwnUsage over stackiq `clientEnvironments`
- **AND** the organisation's environment has storage and users in use
- **WHEN** the client opens `/mijn`
- **THEN** "Opslag en gebruikers" shows a line for storage and a line for users with what is in use

#### Scenario: A widget block that names no public widget

- **GIVEN** the overview declares a `widget` block whose key is missing or names an editor-only `mijn` block
- **WHEN** the portal's overview is projected
- **THEN** the block is left out
- @e2e exclude covered by PortalOverviewTest::testAWidgetBlockKeepsAPublicWidgetAndItsPlainProps (phpunit)

### Requirement: An app block on the overview may link to another page beside its heading

An app block on the declared overview (`collection`, `detail`, `tasks`, `inbox`) MAY declare a
`headLink`: its words (`label`, with `labels` per language), the id of the page it opens (`page`)
and, for a page of another app, that app (`app`), so the board's head links ("Alle tickets" beside
"Open tickets", board commonground/PtStart) are configuration on any app block, not only on a rows
block of a contributed page. The projected overview MUST keep a well-formed `headLink` and MUST
drop one without words or without a well-formed page id. The site MUST draw the link only when the
visitor is offered that page.

#### Scenario: "Alle tickets" beside the open tickets

- **GIVEN** the overview declares a `collection` block over pipelinq `clientRequests` with `headLink` `{label: "Alle tickets", labels: {en: "All tickets"}, page: "tickets"}`
- **WHEN** the portal's overview is projected
- **THEN** the block keeps `headLink` with its words in both languages and page `tickets`
- @e2e exclude covered by PortalOverviewHeadLinkTest (phpunit); the site side follows in the same change

#### Scenario: A head link without words or page

- **GIVEN** an overview block whose `headLink` has no `label`, or a `page` that is not an id
- **WHEN** the portal's overview is projected
- **THEN** the block carries no `headLink`
- @e2e exclude covered by PortalOverviewHeadLinkTest (phpunit)
