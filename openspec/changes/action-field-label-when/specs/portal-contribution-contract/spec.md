## ADDED Requirements

### Requirement: An action field may take another label while another answer holds
An action's field config MAY declare `labelWhen`, a list of `{when, label}` entries whose `when` is
`{field, op: eq, value}` with a string value or `{field, op: in, value}` with a list of strings. The
portal SHALL keep only entries with a non-empty label and such a condition, in their declared order,
and SHALL show the label of the first entry whose condition the answers meet, else the field's own label.

#### Scenario: A malformed entry is dropped
@e2e exclude covered by ActionConfigNormaliserTest::testALabelWhenKeepsOnlyWellFormedEntries (phpunit): entries with another op, an empty label or a non-string value are dropped
- GIVEN a field config whose `labelWhen` holds an `in` entry, an `eq` entry and entries with op `<`, an empty label or a number in `value`
- WHEN the portal shapes the action
- THEN only the `in` and `eq` entries are kept, in that order, and the field keeps its own label

#### Scenario: A bug asks what went wrong
@e2e exclude covered by tests/field-label-when.spec.mjs (node --test): labelVariant gives the first matching entry's label, else the field keeps its own
- GIVEN the description field labelled "Omschrijving" with a `labelWhen` "Wat ging er mis?" for `requestType` in bug and storing
- WHEN the client chooses Bug
- THEN the description is labelled "Wat ging er mis?"
- AND with Aanvraag, or no type chosen yet, it is labelled "Omschrijving"
