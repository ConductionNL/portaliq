## ADDED Requirements

### Requirement: A set may draw the footer as one block that holds its bands

A set that opts in with `--nldesign-website-footer-one-ground: on` SHALL see the footer element
painted in the footer colour with the content band transparent, so the legal band is drawn inside
the footer block. The colours a reader sees MUST stay the same. A set that does not opt in MUST see
no change.

#### Scenario: Mijn KVK footer
- **WHEN** the kvk set opts in and Fenna opens Mijn KVK
- **THEN** the footer element carries the footer colour and the colophon bar sits inside it

#### Scenario: A set without the opt-in
- **WHEN** the zuiddrecht set does not opt in
- **THEN** the content band keeps the footer colour and the footer element stays transparent
