## ADDED Requirements

### Requirement: A reply form's help line may name a field of the open record

A field of a messages block's reply form (`blockLayout[].askForm.fields.<field>`)
MAY write `{name}` in its help line, where `name` is a field of the open record
(the record page's record, or the row picked in the table on a list page). The
site MUST fill each such token with that field's value when it is a filled
string or a number. When one named field has no such value, or there is no
record, the field's `fallbackHelp` (per language in `fallbackHelps`) MUST stand
instead, and without a `fallbackHelp` the help line MUST be left out. A
`{name}` token MUST never be shown as text. A help line without tokens stands
as written.

#### Scenario: the reply line names the ticket's handler

- **GIVEN** mijn-commonground's ticket page with a reply form whose description help is "Je antwoord gaat naar {handlerName}. Iedereen met de rol Beheerder leest mee." and whose fallbackHelp is "Je antwoord gaat naar je behandelaar. Iedereen met de rol Beheerder leest mee."
- **WHEN** the client opens a ticket whose handlerName is "Joris"
- **THEN** the line under the reply field reads "Je antwoord gaat naar Joris. Iedereen met de rol Beheerder leest mee."

#### Scenario: a ticket without a handler yet

- **GIVEN** the same reply form
- **WHEN** the client opens a ticket without a handlerName
- **THEN** the line reads "Je antwoord gaat naar je behandelaar. Iedereen met de rol Beheerder leest mee."
- **AND** no "{handlerName}" shows anywhere
