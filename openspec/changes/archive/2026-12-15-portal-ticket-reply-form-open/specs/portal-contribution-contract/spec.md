## ADDED Requirements

### Requirement: A messages block may keep its reply form open under the conversation

A portal's `blockLayout` entry for a `messages` block MAY set `askOpen: true`
(only a boolean true counts) and MAY name the ask form's heading in `askLabel`,
per language in `askLabels`. With `askOpen` the ask form MUST stand under the
messages, open from the start, without a button before it, and cancelling or
sending MUST leave an empty form in its place. Without `askOpen` the ask stays a
button above the messages.

#### Scenario: a client answers on a ticket

- **GIVEN** mijn-conduction's ticket page with pipelinq's messages block (`askAction: replyToRequest`) and a blockLayout entry with `askOpen: true` and `askLabel: Je antwoord`
- **WHEN** the client picks ticket T-2026-0871
- **THEN** the conversation shows, with the form 'Je antwoord' open under it
- **AND** sending the reply writes it on T-2026-0871 and leaves an empty form

#### Scenario: a portal without the option

- **GIVEN** a messages block whose layout entry has no `askOpen`
- **THEN** the ask is a button above the messages, as before
