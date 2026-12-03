## ADDED Requirements

### Requirement: A create action may run a row action on the record it wrote

A `type: create` action MAY declare `followUp: {action, collection, skipLabel, note?}`. `action` and
`collection` SHALL be plain identifiers naming a row action and a collection of the same contribution,
and `action` MUST NOT be the create action itself; `skipLabel` and `note` SHALL be non-empty texts of
at most 300 characters. A declaration that breaks any of these SHALL be dropped whole and the action
kept. The follow-up SHALL run as the ordinary row-action forward, so the server reads the new record
under the collection's scope and checks the action's `rowWhen` on it; the key widens nothing.

#### Scenario: A hand-in declares its follow-up
- **WHEN** learniq's `createSubmission` declares `followUp: {action: handIn, collection: studentSubmissions, skipLabel: "Bewaren als concept"}`
- **THEN** the normalised action carries that follow-up unchanged

#### Scenario: A follow-up on an update
- **WHEN** an update action declares a `followUp`
- **THEN** the key is dropped and the action is offered without it
