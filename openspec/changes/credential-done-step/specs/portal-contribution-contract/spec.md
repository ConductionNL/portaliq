# portal-contribution-contract: delta for credential-done-step

## ADDED Requirements

### Requirement: An endpoint row action MAY open its row's record page when it succeeds

An endpoint row action MAY say `thenOpen: "record"`. A row without an `id` SHALL be run and opened under the value of the action's `rowField` (keepiq's handover rows carry `itemId`), and a sourced collection MAY name `source.idField` so its rows without an `id` take it from that field and a record page can open them. When the action answers 2xx, the site SHALL read the collection again and open the record page of the row the action ran on, at `<collection route>/<row id>`. A refused or failed answer SHALL keep the dialog and its message as before. Without `thenOpen` an action SHALL behave as before.

#### Scenario: Confirming a handover opens its done step

- GIVEN keepiq's `confirmCredential` row action on `credentialHandovers` with `thenOpen: "record"`
- WHEN a signed-in client confirms that they stored "API-sleutel koppeling zaaksysteem" and keepiq answers `{status: "confirmed", confirmedByName, confirmedAt}`
- THEN the site opens that item's record page, where its status reads "Opgeslagen en bevestigd"

#### Scenario: A refused confirm stays on the step

- GIVEN the same action
- WHEN keepiq answers 422 because the statement was not ticked
- THEN the confirm step stays open with keepiq's message and no page is opened

### Requirement: A main-column note MAY be filled from the open record and shown for some of its states

A `blockNotes` entry with `fromRecord: true` MAY be placed in the main column, filled as an aside note filled from the open record is. It MAY carry `whenRecord: {field, in}` (a field name and at most twelve values): it SHALL then be drawn only when the open record's value of that field is one of them. Without an open record, or when the value is not one of them, it SHALL not be drawn.

#### Scenario: PtCredentialDone

- GIVEN board commonground/PtCredentialDone
- WHEN the done step of one confirmed item is opened signed in at 1440 px in Dutch and in English
- THEN its head, blocks, labels and order match the board, with every figure read from real data (keepiq's `credentialHandovers`) and none made up

#### Scenario: Phone width

- GIVEN the same page at 390 px wide
- WHEN it is compared with its Phone board where one is drawn
- THEN it matches, and nothing overflows the screen

#### Scenario: An item that is not confirmed shows no done note

- GIVEN a handover with status `sent`
- WHEN its record page is opened
- THEN the "Opgeslagen en bevestigd" note is not drawn

#### Scenario: The list's record notes stay when its record is open

- GIVEN a collection page whose list carries a `fromRecord` note, and one of its records open
- WHEN the record page is drawn
- THEN the list itself leaves the page, its notes filled from the open record still stand above the record's blocks, and its other notes do not

### Requirement: A record page MAY show its log from an endpoint action

A sourced collection MAY name `source.log: {action, rowField}`, an endpoint action that answers the record's log as `{results: [{event, at, actorName, text}]}`. The site SHALL call it with the open record's id under the action's `rowField` and draw the lines newest first, each with its text and its date in words in the page language. A refused or failed read, or an empty answer, SHALL draw no log. The log SHALL never draw a value the answer does not carry.

#### Scenario: The item's log

- GIVEN keepiq's `credentialLog` action named as the log of `credentialHandovers` records
- WHEN the done step of a confirmed item is opened
- THEN its "Logboek van deze sleutel" lists keepiq's lines for that item, newest first
