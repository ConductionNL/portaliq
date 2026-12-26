## ADDED Requirements

### Requirement: An action field may take its options from a collection the subject reads
An action's field config MAY carry `optionsFrom` naming an app, a collection, a value field and a label field,
and optionally extra options. When portaliq serves the form it SHALL offer as options the rows of that
collection as the signed-in subject reads it, followed by the extra options, and SHALL offer no row the subject
cannot read. With `list` and `dependsOn` it SHALL offer the entries of that list field on the row the
`dependsOn` field has chosen. When the collection is not offered to the subject the field SHALL stay a text
input. On submit portaliq SHALL refuse with 422 a value that is neither an offered option nor an extra option.

#### Scenario: A client picks one of their own environments
- GIVEN client `org-1` with environments `werkplek.noorderwaard.nl` and `test.noorderwaard.nl` in stackiq `clientEnvironments`
- AND the ticket form's `environment` field with `optionsFrom` on that collection and extras "Anders" and "N.v.t."
- WHEN a contact of `org-1` opens the form
- THEN `environment` offers the two hosts, then "Anders" and "N.v.t."

#### Scenario: The apps follow the chosen environment
- GIVEN the field `affectedApp` with `optionsFrom` list `apps` depending on `environment`
- WHEN the contact chooses `werkplek.noorderwaard.nl`
- THEN `affectedApp` offers that environment's apps, then "Anders" and "N.v.t."

#### Scenario: A value the subject was not offered is refused
- GIVEN the same form
- WHEN a contact of `org-1` submits the id of an environment of `org-2`
- THEN the answer is 422 and nothing is forwarded
