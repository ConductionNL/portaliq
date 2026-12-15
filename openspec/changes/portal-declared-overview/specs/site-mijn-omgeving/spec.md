## ADDED Requirements

### Requirement: A portal may declare its own overview

A portal's site definition MAY declare `overview`: an ordered list of blocks, each naming the app
and the collection it reads. When it is present, `/mijn` MUST render those blocks, in that order,
instead of the overview composed from contributed home pages. When it is absent, `/mijn` MUST stay
as it is. A block whose app does not contribute to the portal MUST NOT show.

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

### Requirement: A figures block shows key figures and a calm empty value

The `figures` block MUST show each figure with its label and value. A figure's value MUST come from
the collection it names: a count of its rows, a count of the rows that match a filter, or one field
of its first row. A figure without a source, or whose source cannot be read, MUST show the portal's
empty value for it and MUST NOT show an error or a zero. While a figure shows its empty value it MUST
show its own `emptyNote` under it, or no note, never the note written for a value.

#### Scenario: A figure without a source

- **GIVEN** the figure "Uptime" names no collection and the empty value "Nog niet gemeten"
- **WHEN** the overview renders
- **THEN** the figure shows "Nog niet gemeten"

#### Scenario: An empty figure does not repeat itself

- **GIVEN** the figure "Facturen" has the empty value "Geen open facturen", the note "open facturen" and no `emptyNote`
- **AND** its source cannot be read
- **WHEN** the overview renders
- **THEN** the figure shows "Geen open facturen" with no note under it

#### Scenario: A figure counts open tickets

- **GIVEN** the figure "Tickets" counts the rows of `clientRequests` whose status is open
- **AND** three of the organisation's tickets are open
- **WHEN** the overview renders
- **THEN** the figure shows 3
