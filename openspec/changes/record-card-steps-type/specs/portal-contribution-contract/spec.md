## ADDED Requirements

### Requirement: The steps in a record card take the set's step type
On a record page drawn as cards (`--nldesign-website-record-cards: on`), a step's title SHALL follow
`--nldesign-website-record-step-heading-font-size` and `-font-weight` (16px, 500) in every state, the title and its
date SHALL start `--nldesign-website-record-step-gap` (16px) right of the marker, and the line between markers SHALL
be `--nldesign-website-record-step-line-width` (2px) wide in the set's denhaag connector colours. A set without
record cards SHALL see its steps unchanged.

#### Scenario: Fenna's case steps
- GIVEN the kvk set with `--nldesign-website-record-cards: on`
- WHEN Fenna opens her case
- THEN every step title reads 16px at weight 500, its date starts on the title's left edge and the line under a done step is 2px green

#### Scenario: Zuiddrecht's steps are unchanged
- GIVEN the zuiddrecht set, which does not define `--nldesign-website-record-cards`
- WHEN a resident opens a case
- THEN the steps draw exactly as before
