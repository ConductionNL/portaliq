## ADDED Requirements

### Requirement: A split inbox may show the whole thread in the open conversation

A portal's `inboxSplit` MAY set `threadPosts` to true; any other value MUST
keep the open conversation as one bubble. With it, an open conversation that
holds more than one loaded message MUST show every one of them, oldest first,
one post per message: the sender's badge when `itemAvatar` draws one, the
sender's name in bold and the role after it (a sender "Name, role" split at
the first comma; without a sender the source app's label), the moment it came
in, and its text. A conversation of one message MUST keep its single bubble.

#### Scenario: The open thread shows each post with its sender

- **GIVEN** mijn-conduction's inbox with `inboxSplit.threadPosts: true`
- **AND** Noor's opening message (sender "Noor de Vries, consultant") and Fatima's later reply (sender "Jij") in one thread
- **WHEN** the client opens the conversation
- **THEN** both messages are shown, Noor's first
- **AND** Noor's post is headed by "Noor de Vries" in bold with "consultant" after it and its moment

#### Scenario: A single message keeps its bubble

- **GIVEN** the same inbox
- **WHEN** the client opens a conversation of one message, or the portal has no `threadPosts`
- **THEN** the open conversation shows that message in one bubble, as before
