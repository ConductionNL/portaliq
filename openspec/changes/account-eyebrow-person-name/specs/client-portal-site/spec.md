## ADDED Requirements

### Requirement: A heading's eyebrow may name the signed-in person

A heading's eyebrow MAY name the signed-in person with `{personName}`, beside the signed-in organisation with `{organisationName}`. A placeholder without a value MUST be left out together with the separator before it. The signed-in account page of mijn-conduction MUST carry the eyebrow "Account · {personName}" in Dutch and in English, as board conduction/PtAccount does.

#### Scenario: Fatima opens her account page
- GIVEN Fatima el Idrissi is signed in to mijn-conduction
- WHEN she opens the account page in Dutch or in English
- THEN the line above the heading reads "Account · Fatima el Idrissi"
- @e2e exclude covered by tests/heading-eyebrow.spec.mjs (node) until the signed-in render

#### Scenario: No name is known
- GIVEN a session without a display name
- WHEN the account page is opened
- THEN the line above the heading reads "Account", without a trailing separator
- @e2e exclude covered by tests/heading-eyebrow.spec.mjs (node)
