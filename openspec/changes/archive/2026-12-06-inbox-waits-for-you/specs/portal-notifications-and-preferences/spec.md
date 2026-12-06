## ADDED Requirements

### Requirement: The inbox list marks a message the sender waits on the resident for
A `portalMessage` with `waitsForYou: true` SHALL carry a "Wacht op jou" badge after its line in the
list beside the open message, drawn in the set's waiting-badge tokens. A message without the flag
SHALL carry no badge.

#### Scenario: KVK waits for Fenna's lease
- GIVEN "We hebben nog een document nodig voor Marktplein 4" has `waitsForYou: true`
- WHEN Fenna opens Berichten
- THEN that message's line ends with "Wacht op jou"
