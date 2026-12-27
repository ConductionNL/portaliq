## ADDED Requirements

### Requirement: A split inbox may name a conversation after its opening message

A portal's `inboxSplit` MAY set `threadTitle` to true; any other value MUST
leave the list as it is. With it, a listed conversation MUST show the subject,
and with `itemPreview` the preview, of the message that opened it: the loaded
message of the same conversation that names no `thread`, else the earliest
loaded one. Its sender, moment and unread state MUST stay those of its newest
message. A conversation whose opening message is not loaded, or that holds one
message, MUST show its listed message's own subject.

#### Scenario: A thread with a reply keeps its opening subject

- **GIVEN** mijn-conduction's inbox with `inboxSplit.threadTitle: true`
- **AND** Noor's message "Plan voor de upgrade naar Nextcloud 32" and a later reply "Bericht: draaiboek upgrade" in the same thread
- **WHEN** the inbox lists the conversation
- **THEN** its row reads "Plan voor de upgrade naar Nextcloud 32" with the start of Noor's text as its preview
- **AND** its moment is that of the reply

#### Scenario: Without the option the newest message names the row

- **GIVEN** a portal whose `inboxSplit` has no `threadTitle`
- **WHEN** its inbox lists the same conversation
- **THEN** the row reads the reply's subject, as before
