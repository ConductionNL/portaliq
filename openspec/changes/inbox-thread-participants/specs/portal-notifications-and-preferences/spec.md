## ADDED Requirements

### Requirement: The open conversation names who takes part in it

A portal's `inboxSplit` MAY set `threadParticipants: true`; any other value
MUST read as off. When it is on, the open conversation of the split inbox MUST
list under its title one chip per person who wrote in its thread, each name
once, in the order they first wrote. A name MUST be the post's head name: the
sender before the first comma, else the source app's label. A post without a
name MUST add no chip.

#### Scenario: Each writer once, first writer first

- **GIVEN** mijn-conduction with `inboxSplit.threadParticipants: true`
- **AND** an open thread with posts by Noor de Vries, Fatima el Idrissi, Noor de Vries again and Bram Kok
- **WHEN** the client opens the conversation
- **THEN** under its title the chips read Noor de Vries, Fatima el Idrissi and Bram Kok, in that order

#### Scenario: Chips only when the portal asks

- **GIVEN** a portal whose `inboxSplit` does not set `threadParticipants` to true
- **WHEN** a client opens a conversation
- **THEN** no participant chips are drawn
