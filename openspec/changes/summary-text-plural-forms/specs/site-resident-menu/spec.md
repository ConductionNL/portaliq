## ADDED Requirements

### Requirement: A dropdown summary text may have a singular and a plural form

A `residentMenu.summaries` text for a language MAY be `{one, other, by}` instead of a string. The line SHALL use `one` when the count named by `by` (`count` when `by` is absent) is 1 and `other` otherwise. A plain string text SHALL read as before. A plural text without both forms, or with a `by` that is not shaped like a count name (letters only), SHALL be left out.

#### Scenario: One ticket waits on the client
@e2e exclude covered by tests/resident-menu-in-header.spec.mjs
- GIVEN a summary text `{by: waiting, one, other}` for the language
- WHEN a client has 3 open tickets and 1 waits on them
- THEN the line reads "3 open, waarvan 1 wacht op jou" in Dutch

#### Scenario: Several tickets wait on the client
@e2e exclude covered by tests/resident-menu-in-header.spec.mjs
- GIVEN the same summary
- WHEN 2 tickets wait on the client
- THEN the line reads "3 open, waarvan 2 wachten op jou"

#### Scenario: A summary without plural forms
@e2e exclude covered by tests/resident-menu-in-header.spec.mjs
- GIVEN a summary whose texts are plain strings
- WHEN its dropdown has counted rows
- THEN the line reads as before
