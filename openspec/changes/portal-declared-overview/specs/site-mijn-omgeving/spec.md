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
empty value for it and MUST NOT show an error or a zero.

#### Scenario: A figure without a source

- **GIVEN** the figure "Uptime" names no collection and the empty value "Nog niet gemeten"
- **WHEN** the overview renders
- **THEN** the figure shows "Nog niet gemeten"

#### Scenario: A figure counts open tickets

- **GIVEN** the figure "Tickets" counts the rows of `clientRequests` whose status is open
- **AND** three of the organisation's tickets are open
- **WHEN** the overview renders
- **THEN** the figure shows 3

### Requirement: A portal may open its overview on a greeting band

A declared `greeting` block with `display: band` MUST draw the greeting edge to edge on the
portal's primary colour, with room at its lower edge for a figures row drawn over it. Its
`eyebrow` (per language in `eyebrows`) MUST show over the greeting, filled from the session's
company claims like the greeting line; an eyebrow with a placeholder that has no value MUST NOT
show. `showDate: false` MUST leave today's date out. The buttons beside it MUST be the portal's
`greetingActions`.

#### Scenario: The band names the client's organisation

- **GIVEN** the greeting band's eyebrow is "{organisationName}"
- **AND** Fatima signs in for Gemeente Zuiddrecht
- **WHEN** the overview renders before noon
- **THEN** the band shows "Gemeente Zuiddrecht" over "Goedemorgen, Fatima" and no date

#### Scenario: Without the company, no half eyebrow

- **GIVEN** the greeting band's eyebrow is "{organisationName}"
- **AND** the session names no organisation
- **WHEN** the overview renders
- **THEN** the band shows no eyebrow
