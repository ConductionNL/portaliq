## ADDED Requirements

### Requirement: A split inbox may show the sender's initials before each conversation

A portal's `inboxSplit` MAY set `itemAvatar` to `round` or `hex`; any other
value MUST draw nothing. With it, each listed conversation that has a sender
MUST start with a decorative badge (hidden from assistive technology) holding
the sender's initials: the first letter of the first word and of the last
word, in capitals, punctuation left out; the badge of an unread conversation stands in the
portal's primary colour and that of a read one is pale. The open conversation MUST show the same badge beside its text. A conversation without a sender
MUST draw no badge.

#### Scenario: The list shows the sender's initials in a hexagon

- **GIVEN** mijn-conduction's inbox with `inboxSplit.itemAvatar: "hex"`
- **WHEN** a conversation from "Noor de Vries" is listed
- **THEN** it starts with a hexagonal badge reading "NV"
- **AND** a conversation from "Conduction support" reads "CS"
- **AND** the open conversation shows the same badge beside its text

#### Scenario: Without the option no badge is drawn

- **GIVEN** a portal whose `inboxSplit` has no `itemAvatar`, or an unknown one
- **WHEN** its inbox lists conversations
- **THEN** no badge is drawn and the rows keep their earlier layout
