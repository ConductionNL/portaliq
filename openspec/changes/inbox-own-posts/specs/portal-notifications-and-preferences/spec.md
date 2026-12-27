## ADDED Requirements

### Requirement: The open thread draws the client's own posts apart

An inbox collection MAY name a `directionField`; each row MUST then serve that
field's value as `direction`, and a malformed field name MUST be dropped. In
the open thread of a split inbox (`inboxSplit.threadPosts`), a post whose
`direction` is `inbound` (written by the client) MUST be drawn with a pale
badge and a pale bubble; every other post keeps the primary colour.

#### Scenario: The client's own reply is pale

- **GIVEN** pipelinq's portal messages collection naming `directionField: "direction"`
- **AND** an open thread with Noor's message (direction outbound) and Fatima's reply (direction inbound)
- **WHEN** the client opens the conversation in mijn-conduction
- **THEN** Fatima's reply has a pale badge and a pale bubble
- **AND** Noor's message keeps the primary colour

#### Scenario: Without a direction field nothing changes

- **GIVEN** an inbox collection without `directionField`
- **WHEN** its rows are served
- **THEN** no row gains a `direction` key and every post is drawn as before
