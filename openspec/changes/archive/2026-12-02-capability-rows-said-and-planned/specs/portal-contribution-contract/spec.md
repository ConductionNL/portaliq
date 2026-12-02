## ADDED Requirements

### Requirement: An app joins the portal by convention alone (REQ-RSP-003)

Portaliq SHALL find a contributing app by a provider class at a conventional name in that app, and SHALL read its contribution without either app depending on the other's code. An installed app without such a class SHALL simply contribute nothing.

#### Scenario: A newly installed app appears in the portal
- **GIVEN** an app that ships a portal contribution provider at the conventional class name
- **WHEN** it is installed and enabled next to portaliq
- **THEN** its collections and actions appear for the audiences it names, with no change in portaliq or in that app
@e2e tests/e2e/portal-cross-app-contributions.spec.ts

#### Scenario: An app without a provider
- **WHEN** an app without a contribution provider is installed
- **THEN** the portal shows nothing from it and nothing fails
@e2e exclude needs an installed app without a provider on the test instance; Unit: tests/Unit/Contribution/PortalContributionRegistryFailuresTest.php

### Requirement: A contributed page is built from typed blocks (REQ-RSP-004)

A contribution SHALL be able to declare pages made of typed blocks: a data list, an action form, a detail card, rich text and a call to action. The portal SHALL render the blocks in the order given. A contribution without pages SHALL get one default page per listable collection.

#### Scenario: A page with a list, a text and an action
- **GIVEN** a contribution page with a rich text block, a collection block and an action block
- **WHEN** a resident opens that page
- **THEN** the text, the list and the form show in that order
@e2e exclude block order is a resolver contract; Unit: tests/Unit/Contribution/PortalBlockResolverTest.php

### Requirement: A contribution says how its data reads (REQ-RSP-005)

A contribution SHALL be able to say, without portaliq code, which columns a collection shows, which field reads as a badge, which value reads as an amount of money, the label of each field and where a dropdown in an action takes its options from. A setting for a field the collection does not expose SHALL be dropped.

#### Scenario: Columns, a badge and an amount
- **GIVEN** a collection declaring the columns reference, status and amount, status as a badge and amount as euros
- **WHEN** a resident opens the list
- **THEN** the list shows those three columns, the status as a badge and the amount as "€ 12,50"
@e2e exclude rendering of a declared config; Unit: tests/Unit/Contribution/CollectionConfigNormaliserTest.php

#### Scenario: A dropdown takes its options from a source
- **GIVEN** an action whose field "type" names an options source
- **WHEN** the resident opens the action form
- **THEN** the dropdown lists the options that source answers
@e2e exclude options source contract; Unit: tests/Unit/Contribution/ActionOptionsNormaliserProvidersTest.php

### Requirement: An anonymous visitor reads public contributed content (REQ-RSP-006)

Portaliq SHALL show a visitor who is not signed in the read-only content that contributing apps declare for anonymous visitors, and nothing that needs a higher trust level.

#### Scenario: Public opening hours from a contributing app
- **GIVEN** an app that declares a read-only collection for anonymous visitors
- **WHEN** a visitor who is not signed in opens the page that shows it
- **THEN** they see that collection, and no collection meant for signed-in residents
@e2e tests/e2e/site-content.spec.ts S19 and S21 (unit: tests/Unit/Contribution/PortalContributionRegistryTest.php)

### Requirement: A create action may name another resident by their citizen service number (REQ-RSP-017)

A create action MAY declare `namedResident: {bsnField, subjectField, nameField?, emailField?}` so the resident can name another resident who shares what they file (a co-applicant on a joint case, row `dem-tnd-joint-case-partner`). On a signed-in create Portaliq SHALL take the number out of the body before anything is written, SHALL check it with the elfproef, SHALL provision the named person's account for that number in the session's own organisation and audience (or find the account they already hold there, REQ-PIS-001), and SHALL write that account's pseudonymous `subjectRef` into `subjectField`. The contributing app SHALL never receive the number. Portaliq SHALL drop any value the client sent under `subjectField`. A provisioned account stays `pending` and unusable until the named person signs in with their own DigiD for that number (REQ-PIS-002), so the named person reaches what was filed only by proving who they are. A number that fails the elfproef SHALL be refused on its field with `422 invalid`, naming oneself SHALL be refused the same way, a provisioning that fails SHALL answer `502 write_failed` and write nothing, and an anonymous form that declares `namedResident` SHALL be refused, because there is no session to provision in.

#### Scenario: The applicant names her partner on a joint case
- **GIVEN** a create action declaring `namedResident` with `bsnField: coApplicantBsn` and `subjectField: coApplicantSubject`
- **WHEN** a signed-in resident files it with her partner's citizen service number and name
- **THEN** the partner has a `pending` DigiD account in her organisation and audience, the written object carries that account's `subjectRef` in `coApplicantSubject`, and nothing written carries the number
@e2e exclude cross-app provisioning on a create; Unit: tests/Unit/Service/NamedResidentTest.php::testTheNumberBecomesTheNamedPersonsSubject; the two-DigiD-session walk is the live check of T05

#### Scenario: A body cannot seat a subject of its own choosing
- **WHEN** a client sends a value under `coApplicantSubject`
- **THEN** that value is dropped, and only the subject Portaliq resolved from a checked number is written
@e2e exclude server-side body rule; Unit: tests/Unit/Service/NamedResidentTest.php::testAClientSentSubjectNeverReachesTheWrite

#### Scenario: A wrong number or one's own is refused on its field
- **WHEN** the number fails the elfproef, or resolves to the applicant's own account
- **THEN** the answer is `422` with `invalid: {coApplicantBsn: invalid|self}`, and nothing is written
@e2e exclude server-side refusal; Unit: tests/Unit/Service/NamedResidentTest.php::testANumberThatFailsTheElfproefIsRefusedOnItsField, ::testNamingOneselfIsRefused
