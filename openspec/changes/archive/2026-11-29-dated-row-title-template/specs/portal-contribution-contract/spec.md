## ADDED Requirements

### Requirement: A dated row may be titled by a sentence with fields

A collection block with `display: rows` MAY declare `titleTemplate`, a sentence naming row fields in braces. Portaliq MUST keep it by the rule a task's `titleTemplate` follows (at most 200 characters, every name a field the collection projects) and MUST drop it from any other display. The site MUST title each row with the sentence filled from the row, and MUST fall back to the row's title fields joined by a dot when a name in it has no value.

#### Scenario: The student's supervisors
@e2e exclude PHPUnit DisplayKeysTest and node tests/site-school-displays.spec.mjs; the rendered page checked live on learniq's Esdoornveen portal
- GIVEN a `rows` block with `titleFields` givenName and familyName and `titleTemplate` "{givenName} {familyName}"
- WHEN a row holds Petra and Bakker
- THEN the row is titled "Petra Bakker", not "Petra · Bakker"
