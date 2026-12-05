# portal-notifications-and-preferences: an inbox shows a conversation once

## ADDED Requirements

### Requirement: An inbox shows a conversation once, with its earlier messages under the opened one

An inbox collection MAY name a `threadField`: the field of a message holding the id of the message
that opened its conversation. The row MUST carry that value as `thread`; a message without it opens
its own conversation. The messages page MUST list each conversation once, by its newest message,
and its tabs MUST count conversations, each tab naming its count ("Alle (6)", "Facturen (1)"). An opened message MUST show "Earlier in this conversation"
with the other messages of its conversation, newest first, each with its sender, date and text. A
collection without `threadField` MUST read as before: every message its own row.

#### Scenario: board zuidwaard/PtMessages
- **GIVEN** pipelinq declares `threadField: parentTicket` on `myMessages`
- **AND** Wilma's question of 30 November, Kees's answer of 1 December and Kees's message of today form one conversation
- **WHEN** Wilma opens Berichten
- **THEN** the list shows that conversation once, by Kees's message of today
- **AND** the tabs read "Alle (6)", "Nieuw (2)", "Over mijn project (4)" and "Facturen (1)"
- **AND** opening it shows "Eerder in dit gesprek" with Kees on 1 December and Wilma on 30 November
- @e2e exclude grouping asserted in `node --test` (tests/inbox-conversations.spec.mjs); live check recorded in pipelinq's client-messages-in-the-customer-portal T05

#### Scenario: a collection without a thread field
- **GIVEN** an inbox collection without `threadField`
- **WHEN** a resident opens Berichten
- **THEN** every message is its own row, and an opened message shows no earlier messages
- @e2e exclude asserted in `node --test`
