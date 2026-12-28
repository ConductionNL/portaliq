## ADDED Requirements

### Requirement: The apps block may draw as a table with an action per app

The apps block (`nlOwnApps`) MAY take `display: table`. It SHALL then draw the
heading, the `lede` and the `link` as the card does, and a table with the
columns App, Version, Available, State and Use, translated in the page
language. Each row's state SHALL have a kind: `planned`, `trial`, `update`,
`current`, or none. When `actions` holds a link (`{kind, label, labels?, href}`,
a path in the site) of a row's kind, or of kind `default`, the table SHALL draw
an Action column with that link in the row; without any such link it SHALL draw
no Action column. On a narrow screen the table SHALL scroll inside its block,
so the page never scrolls sideways.

#### Scenario: Board conduction/PtEnvironment

- **GIVEN** mijn-conduction's environment page with the apps table on stackiq `clientEnvironments`
- **WHEN** the client's environment has Dossiq 2.4.1 with 2.5.0 planned and Filinq 1.8.2 with 1.9.0 ready
- **THEN** the table has the columns App, Versie, Beschikbaar, Status, Gebruik and Actie, "Plan alle updates" stands beside the heading, Dossiq's action is "Bekijk het plan" and Filinq's is "Plan de update"

#### Scenario: No action authored for a state

- **GIVEN** an apps table whose `actions` hold only a link of kind `update`
- **WHEN** an app is up to date
- **THEN** its row has no action, and a table where no app has one has no Action column

#### Scenario: Phone width

- **GIVEN** the same page at 390 px wide
- **WHEN** the table is wider than the screen
- **THEN** the table scrolls inside its block and the page does not overflow
