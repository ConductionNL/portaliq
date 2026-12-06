## ADDED Requirements

### Requirement: A set may draw the header as one block that holds its bands

A set that opts in with `--nldesign-website-header-one-ground: on` SHALL see the header element
painted in the header colour with the lockup band transparent, so the header is drawn as one block
holding the utility bar, the lockup and the navigation. The colours a reader sees MUST stay the
same. A set that does not opt in MUST see no change.

#### Scenario: Mijn KVK header on the grey account ground
- **WHEN** the kvk set opts in and Fenna opens Mijn KVK
- **THEN** the header element carries the header colour and stands as one block on the grey ground

#### Scenario: A set without the opt-in
- **WHEN** the zuiddrecht set does not opt in
- **THEN** the lockup band keeps the header colour and the header element stays transparent
