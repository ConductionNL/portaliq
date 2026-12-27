## ADDED Requirements

### Requirement: A split inbox names a listed sender without the role

A sender written as "Name, role" (pipelinq's `portalSender`) MUST head a
listed conversation (`inboxSplit.itemHead: "sender"`) with the text before
the first comma, trimmed, and the sender badge (`inboxSplit.itemAvatar`) MUST
carry the initials of that name. A sender without a comma MUST be shown and
abbreviated whole, as before. The hexagonal badge MUST be a pointy-top
hexagon filled to its edges, 36 by 41 pixels before a listed conversation and
40 by 46 pixels beside the open text.

#### Scenario: The list shows the sender's name and its initials

- **GIVEN** mijn-conduction's inbox with a conversation whose sender is "Noor de Vries, consultant"
- **WHEN** the inbox lists it
- **THEN** the row's head reads "Noor de Vries", without the role
- **AND** its hexagonal badge reads "NV"

#### Scenario: A sender without a role is unchanged

- **GIVEN** a conversation whose sender is "Conduction support"
- **WHEN** the inbox lists it
- **THEN** the row's head reads "Conduction support" and its badge reads "CS"
