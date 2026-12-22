## ADDED Requirements

### Requirement: A split inbox may head each conversation with its sender and moment

A portal's `inboxSplit` MAY set `itemHead` to `sender`; any other value MUST
keep the subject as the first line. With it, each listed conversation MUST
start with a head line holding its sender (the sender's role, else the source
app's label) on the left and when it came in on the right, with the subject
under it; the grey line under the subject MUST then hold only the record, so
the sender and moment are not written twice. A conversation with neither a
sender nor a moment MUST draw no head line.

#### Scenario: The list heads a conversation with its sender and moment

- **GIVEN** mijn-conduction's inbox with `inboxSplit.itemHead: "sender"`
- **WHEN** a conversation from "Noor de Vries" about "T-2026-0871" that came in today at 10:12 is listed
- **THEN** its first line reads "Noor de Vries" on the left and "vandaag 10:12" on the right
- **AND** the subject stands under it
- **AND** the grey line reads only "T-2026-0871"

#### Scenario: Without the option the subject comes first

- **GIVEN** a portal whose `inboxSplit` has no `itemHead`, or an unknown one
- **WHEN** its inbox lists conversations
- **THEN** no head line is drawn and the rows keep their earlier layout
