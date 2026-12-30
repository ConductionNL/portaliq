## ADDED Requirements

### Requirement: A page head button may open a row action on the first row that matches

A page head button that names an `action` MAY name `fromRow: {field, in}`. The server SHALL keep a
`fromRow` that names a well-formed field and at least one value, its values as text, and SHALL
leave out a malformed one and one on a button that names no action. When such a button is pressed
and the page offers no head call to action of that name, the own area SHALL open the row action of
that name of the first table block that offers it, on the first of its rows whose `field` is one of
`in`, as that row's own button opens it. Without a matching row, while the rows are unknown, or
when no table offers the action, the button SHALL open nothing.

#### Scenario: Bekijk wat klaarstaat opens the waiting handover
- **GIVEN** portal `mijn-commonground` whose access details head has the button "Bekijk wat klaarstaat" with `action: revealCredential` and `fromRow: {field: status, in: [sent]}`
- **WHEN** the client employee presses it and the second handover in the list is the first with status `sent`
- **THEN** keepiq's row action `revealCredential` opens for that handover, as its row's own button opens it
- @e2e exclude covered by tests/head-row-action.spec.mjs 'the button opens the row action on the first row in the named state' (node); the reveal dialog itself needs a signed-in client stack

#### Scenario: Nothing waits
- **GIVEN** the same button
- **WHEN** no handover has status `sent`, the rows are unknown, or the list offers no `revealCredential`
- **THEN** pressing it opens nothing
- @e2e exclude covered by tests/head-row-action.spec.mjs 'no matching row, no unknown rows and no offered action give nothing' (node)

#### Scenario: The server keeps only a well-formed filter
- **GIVEN** head buttons with a well-formed `fromRow`, one with a malformed field, one with no values, and a route button with a `fromRow`
- **WHEN** the portal's page heads are read
- **THEN** only the first keeps `fromRow`, its values as text; the others keep their action or route and words
- @e2e exclude covered by tests/Unit/Service/Cms/PortalHeadButtonsTest.php::testActionButtonKeepsAWellFormedFromRow and BlockNoteRowFilterTest::testFromRowKeepsOnlyAWellFormedFilter (phpunit)
