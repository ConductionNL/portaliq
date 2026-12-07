## ADDED Requirements

### Requirement: A choice field may show its options as cards

A form field with options MAY declare `display: cards`. The form block SHALL then draw each option as a radio card instead of a select, with the option's words as the card's title and its explanation as a second line. An option MAY be a stored value, with its words from `optionLabels` and its explanation from `optionDescriptions`, or an object with `value`, `label` and `description`. The form SHALL send the stored value.

#### Scenario: A resident chooses the organisation a request goes to
@e2e exclude A rendering rule; tests/choice-card-field.spec.mjs mounts the block and asserts the cards, their second lines and the sent value.

- **GIVEN** a field `organisatie` with `display: cards` and the options Ministerie van Voorbeeldzaken and Dienst Voorbeeldregelingen, each with an explanation
- **WHEN** a resident opens the form
- **THEN** each organisation shows as a radio card with its explanation under it
- **AND** choosing the second card sends its stored value

