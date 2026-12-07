## ADDED Requirements

### Requirement: A choice field may offer the account's own records (REQ-DIF-007)

A field whose `options.collection` names a collection a contributing app offers the signed-in account (and `options.app` that app, when given) SHALL offer the rows that collection shows this account, read on the server through the collection's own scoped read, both when the form renders and when it is submitted. Each option's value SHALL be the row's id, its label `options.label` (default `{title}`), its second line `options.description`, or the template in `options.descriptions` for the row's value in the `options.badge` field. A `{field}` holding an ISO date SHALL read as a date in the visitor's language, and a part between ` · ` separators whose field is empty SHALL be left out. Where `options.badgeLabels` names words for the row's badge value, the option SHALL carry that badge, in the tone `options.badgeTones` names (success, warning, else neutral), drawn beside the card's label. Without a session, for a collection the account is not offered, or with no rows, the field SHALL offer nothing and the server MUST refuse every value.

#### Scenario: Wilma picks the installation with the fault
@e2e exclude PHPUnit AccountRecordChoicesTest and node tests/choice-card-badge.spec.mjs
- **GIVEN** the Mijn Zuidwaard form "Storing melden" with a field naming planninq's collection `clientInstallations`
- **WHEN** Wilma Brands opens it signed in
- **THEN** her solar panels show as a card with "in gebruik" and her heat pump with "in aanbouw", each with its address line
- **AND** choosing a card sends that installation's id

#### Scenario: Someone else's installation
@e2e exclude PHPUnit AccountRecordChoicesTest
- **WHEN** a submit names an installation that is not one of the account's own
- **THEN** the field answers "Choose one of the options offered." and nothing is written
