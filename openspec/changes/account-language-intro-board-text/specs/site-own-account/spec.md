## ADDED Requirements

### Requirement: The language intro follows the board (REQ-SOA-002)

The language cards on the account page say that the choice applies to the person on every device and that the language button in the header changes only the current session.

#### Scenario: The language intro matches board PtAccount

- GIVEN board conduction/PtAccount and the Dutch or English `/account` page of Mijn Conduction
- WHEN the `nlLanguageNav` intro is read
- THEN it says the choice applies on every device and that the header button changes only this session
