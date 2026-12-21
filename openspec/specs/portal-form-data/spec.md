# portal-form-data Specification

## Purpose
A portal form uses the data the government already holds and checks what a resident types: street and town from postcode and house number (BAG), Dutch formats checked while typing and again on the server, reference lists held in OpenRegister, family members from the BRP, a fetch from another system during the form (with an outage that keeps the draft), and price options from the catalogue.

## Requirements

### Requirement: A form fills in street and town from postcode and house number (REQ-DIF-001)

A field of type `addressNL` on a binding with `addressLookup: true` SHALL look up street and town in OpenRegister's BAG register once postcode and house number are filled, fill them in, and leave them editable. When no address is found it SHALL say so and let the resident type street and town.

#### Scenario: Sanne's address
- **WHEN** Sanne enters 3311 AB and 12
- **THEN** Straat shows Lindelaan and Plaats shows Zuiddrecht, with "Wij vonden dit adres bij uw postcode en huisnummer."

#### Scenario: No match
- **WHEN** the postcode and number match no BAG address
- **THEN** the form says no address was found and Straat and Plaats stay empty and editable

### Requirement: Dutch formats are checked while typing and on the server (REQ-DIF-002)

A field with `format` set to `bsn`, `iban`, `nl-licence-plate`, `phone-nl`, `phone-international`, `postcode`, `kvk` or `kvk-branch` SHALL be checked when the resident leaves it and again by the server on submit. The server MUST refuse a value that fails its format. A licence plate SHALL be accepted with or without dashes and stored in capitals without dashes.

#### Scenario: A wrong IBAN
- **WHEN** the resident enters NL91 ABNA 0417 1643 01
- **THEN** the field shows "Dit IBAN klopt niet. Controleer de cijfers."
- @e2e exclude covered by tests/dutch-formats.spec.mjs 'the form stops on a wrong IBAN and says what the board says' (node)

#### Scenario: A BSN that fails the elfproef
- **WHEN** a submission sends BSN 123456780
- **THEN** the server refuses it and names the field

#### Scenario: A plate with dashes
- **WHEN** the resident enters gz-482-k
- **THEN** the submission stores GZ482K
- @e2e exclude covered by PortalFormValidatorTest::testTheSpecsBsnIsRefusedAndItsPlateIsStoredWithoutDashes (phpunit)

### Requirement: Choices can come from a central reference list (REQ-DIF-003)

A field whose `options.referenceList` names a list SHALL offer the active items of that list as held in OpenRegister when the form renders. The server MUST refuse a value that is not an active item of the list.

#### Scenario: A new housing type
- **WHEN** the municipality adds "Tiny house" to the list woningtypen
- **THEN** every form that uses the list offers "Tiny house" within an hour, without a form change
- @e2e exclude covered by PortalReferenceListsTest::testANewItemIsOfferedOnceTheHourIsOver and PortalFormFieldsTest::testReferenceLists (phpunit)

### Requirement: A resident can choose family members from the BRP (REQ-DIF-004)

A field of type `familyMembers` SHALL, for a resident signed in with DigiD, list the partner and children the BRP registers (on the same address when `sameAddressOnly`), showing name, relation and birth year only, as checkbox cards. The server MUST check every chosen person against the BRP on submit. Without a DigiD session the field SHALL NOT render its list.

#### Scenario: Moving with the family
- **WHEN** Sanne opens "Wie verhuist er mee" and chooses Henk, Noor and Daan
- **THEN** the submission names the three as moving with her
- @e2e exclude covered by PortalSubmissionChecksTest::testTheChosenFamilyMembersMoveWithTheSubmission and PortalFamilyMembersTest::testOnlyMembersOnTheSameAddressComeBackWithTheMinimalFields (phpunit)

#### Scenario: A forged person
- **WHEN** a submission names a person reference the BRP does not link to the resident
- **THEN** the server refuses it

### Requirement: A step can fetch data from a connection (REQ-DIF-005)

A step that declares `fetch` SHALL call the named integriq source from the server at the step change, with the declared answers, and show the outputs as read-only fields or a check line. When the call fails the step SHALL show "Er is een storing" with "Opnieuw proberen", and the draft MUST stay.

#### Scenario: Ownership from the Kadaster
- **WHEN** the address step is done and the Kadaster source answers that the building is Sanne's
- **THEN** the next step shows "Volgens het Kadaster staat dit pand op uw naam."
- @e2e exclude covered by PortalFormFetchTest::testTheFetchSendsTheNamedAnswersAndFillsTheDeclaredFields (phpunit) and tests/form-step-fetch.spec.mjs 'the step that fetches runs its fetch before it opens' (node)

#### Scenario: The connection is down
- **WHEN** the source does not answer
- **THEN** the step shows "Er is een storing" and "Uw concept blijft bewaard"
- @e2e exclude covered by tests/form-step-fetch.spec.mjs 'a fetch that does not answer keeps the step and the answers, and a retry opens it' (node) and PortalFormFetchTest::testARefusalAnUnhandledCommandAndAThrowAreUnavailable (phpunit)

### Requirement: A form can offer the variants of a product with their price (REQ-DIF-006)

A field of type `productVariant` SHALL offer the variants of its product from the portal's product catalogue with name and price. When the form is paid on submit, the amount SHALL be the chosen variant's catalogue price, read on the server. The server MUST ignore any amount the browser sends.

The field names its product with `product` (the catalogue entry's uuid, id or route on the portal). A published catalogue entry MAY carry `variants`, a list of `{id, name, price, currency?, per?, description?}` (the Kosten block of board PtProduct); a variant without an id, a name or a positive price of at most two decimals is left out. The case type's fee stays the default and keeps its pay action; only a form with a `productVariant` field pays the chosen variant's price (decision 29 Nov 2026). A chosen variant the catalogue does not price SHALL charge nothing. A product without usable variants closes the field, so no value is accepted.

#### Scenario: A parking permit for the first car
- **WHEN** the resident picks "Eerste auto, € 62,40 per jaar"
- **THEN** the pay step asks for € 62,40
- @e2e exclude covered by ProductVariantsTest::testTheFeeOfTheChosenVariant (phpunit)

### Requirement: A choice field may offer the account's own records (REQ-DIF-007)

A field whose `options.collection` names a collection a contributing app offers the signed-in account (and `options.app` that app, when given) SHALL offer the rows that collection shows this account, read on the server through the collection's own scoped read, both when the form renders and when it is submitted. Each option's value SHALL be the row's id, its label `options.label` (default `{title}`), its second line `options.description`, or the template in `options.descriptions` for the row's value in the `options.badge` field. A `{field}` holding an ISO date SHALL read as a date in the visitor's language, and a part between ` · ` separators whose field is empty SHALL be left out. Where `options.badgeLabels` names words for the row's badge value, the option SHALL carry that badge, in the tone `options.badgeTones` names (success, warning, else neutral), drawn beside the card's label. Without a session, for a collection the account is not offered, or with no rows, the field SHALL offer nothing and the server MUST refuse every value.

#### Scenario: Wilma picks the installation with the fault
@e2e exclude PHPUnit AccountRecordChoicesTest and node tests/choice-card-badge.spec.mjs
- **GIVEN** the Mijn Zuidwaard form "Storing melden" with a field naming planninq's collection `clientInstallations`
- **WHEN** Wilma Brands opens it signed in
- **THEN** her solar panels show as a card with "in gebruik" and her heat pump with "in aanbouw", each with its address line
- **AND** choosing a card sends that installation's id

#### Scenario: Someone else's installation
- **WHEN** a submit names an installation that is not one of the account's own
- **THEN** the field answers "Choose one of the options offered." and nothing is written
- @e2e exclude covered by AccountRecordChoicesTest::testSomeoneElsesInstallationIsRefusedAndAnOwnOneTaken (phpunit)
