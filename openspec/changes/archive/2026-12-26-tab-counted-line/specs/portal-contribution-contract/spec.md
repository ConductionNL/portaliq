## ADDED Requirements

### Requirement: Tabs may write a counted line over a table

A tab of a collection table MAY declare `sentence` (per language in
`sentences`) with `{count}` for the number of loaded rows it holds. The portal
SHALL write over the tabs one line made of the sentence of every tab that has
one and holds at least one row, in the tabs' order. A tab that holds no row
SHALL leave its sentence out; when none is left the portal SHALL write no line.

#### Scenario: Open and waiting tickets

- **GIVEN** a tickets table with tab Open (`{count} open.`) and tab Wacht op jou (`{count} wacht op je antwoord.`)
- **WHEN** the page has loaded three open tickets and one awaiting the client
- **THEN** the line over the tabs reads "3 open. 1 wacht op je antwoord."

#### Scenario: Nothing waits for the client

- **GIVEN** the same tabs
- **WHEN** the page has loaded one open ticket and none awaiting the client
- **THEN** the line reads "1 open."
