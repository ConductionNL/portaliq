## ADDED Requirements

### Requirement: A messages block on a list page follows the picked row

On a page that is not a record page, a `messages` block MUST read the messages
of the row picked in its collection's table, and its ask button MUST appear only
once a row is picked and MUST carry that row's id as the record of the ask
action. On a record page the block keeps reading the open record.

#### Scenario: a client opens a ticket from the ticket list

- **GIVEN** the client portal's ticket page lists the organisation's tickets with a detail block and a messages block with `askAction: replyToRequest`
- **WHEN** the client picks ticket T-2026-0871 in the table
- **THEN** the messages block shows that ticket's conversation
- **AND** the reply form writes T-2026-0871 into the action's `recordField`

#### Scenario: no ticket picked

- **GIVEN** the same page
- **WHEN** no row is picked
- **THEN** no reply button is drawn
