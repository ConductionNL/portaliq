## MODIFIED Requirements

### Requirement: A collection may name who a resident may write to about each row

A collection MAY declare `contacts: {provider, recordLabelFields?, composeLabel?, composeHint?, recordLink?}`. `provider` MUST pass the rule of a timeline provider (a lower-camel method name that is not a contract method), or the whole key MUST be dropped. `recordLabelFields` MUST keep only fields the collection projects, at most three. `composeLabel` and `composeHint` are authored words of at most 200 characters. `recordLink` is a path of this Nextcloud instance that starts with `/apps/`, holds `{id}` once and is at most 200 characters, or it MUST be dropped; it names the page where a staff member opens one row of the collection. A provider's answer for one row MUST be held to `{staffRef, name, role}`: an entry without a person or a name MUST be dropped, a person named twice counts once, at most 30 per row. When a thread starts with a `recordRef` and the declaring collection has a `recordLink`, the thread MUST store `recordUrl`, the link with `{id}` replaced by the record's id (messageThread 0.3.0).

#### Scenario: A school names the teacher of each child's group
- GIVEN a parent collection over enrolments with `contacts: {provider: messageContactsFor, recordLabelFields: [learnerName, cohortName]}`
- WHEN the manifest is normalised
- THEN the key keeps its provider and the two label fields

#### Scenario: A contract method is never a provider
- GIVEN `contacts: {provider: getContribution}`
- WHEN the manifest is normalised
- THEN the collection has no `contacts`

#### Scenario: A school links the staff view of an enrolment
- GIVEN `contacts: {provider: messageContactsFor, recordLink: "/apps/learniq/#/enrolments/{id}"}`
- WHEN Fatima starts a thread about enrolment `e-412`
- THEN the thread stores `recordUrl` "/apps/learniq/#/enrolments/e-412"

#### Scenario: A link outside this instance is dropped
- GIVEN `contacts: {provider: messageContactsFor, recordLink: "https://example.org/{id}"}`
- WHEN the manifest is normalised
- THEN the key keeps its provider and has no `recordLink`
