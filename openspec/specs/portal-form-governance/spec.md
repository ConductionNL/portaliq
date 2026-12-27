# portal-form-governance Specification

**Status**: implemented
**Scope**: portaliq
**OpenSpec changes**:

- [form-governance-availability-retention-and-routing](../../changes/archive/2026-11-29-form-governance-availability-retention-and-routing/)

## Purpose

When a form takes submissions (its active period, maintenance, a limit per period, a replacement), where its submissions go, and what a resident sees and can do when a submit fails or the form is not available.

## Requirements

### Requirement: A form opens and closes on set dates and after a set number of submissions (REQ-FGV-001)

A form binding SHALL accept `availability` with `activeFrom`, `activeUntil`, `limit` (`count` per `total`, `month` or `year`), `reopensOn`, `maintenance` and `replacedBy`. Outside its active period, during maintenance, or once the limit of the current period is reached, the route SHALL show the matching situation from the FormNotAvailable board instead of the form, and the server MUST refuse a submission to it. A saved draft MUST stay when a form is closed.

#### Scenario: The 150 places are taken
- **WHEN** the front garden subsidy has `limit: {count: 150, per: "total"}`, `reopensOn: 2027-01-05` and 150 submissions
- **THEN** the route shows "Er kunnen nu geen aanvragen meer bij" and "Vanaf dinsdag 5 januari 2027 kunt u weer een aanvraag doen.", with the weekday worked out from the date
- @e2e exclude covered by tests/form-unavailable.spec.mjs 'the 150 places are taken: the count and the reopening day' and 'a day is written with the weekday worked out from the date' (node --test) and tests/Unit/Service/Intake/PortalFormAvailabilityTest.php::testTheLimitReachedIsFull (phpunit: 150 submissions of a limit of 150 make the form full and carry the reopening date, 149 do not)

#### Scenario: Maintenance keeps the draft
- **WHEN** a resident with a saved Woo draft opens the form during the maintenance window of 9 October 2026, 18:00 to 22:00
- **THEN** the route shows "Dit formulier is even niet beschikbaar" with the window "vrijdag 9 oktober 2026 van 18:00 tot 22:00 uur" and says the saved answers stay
- @e2e exclude covered by tests/form-unavailable.spec.mjs 'maintenance shows its window on one day and says the saved answers stay' (node)

#### Scenario: A replaced form points to its successor
- **WHEN** the binding has `replacedBy: "/aanvragen/woo-verzoek-2027"`
- **THEN** the route shows "Dit formulier is niet meer beschikbaar" with a link to the new form
- @e2e exclude covered by PortalFormAvailabilityTest::testAReplacedFormPointsToItsSuccessor (phpunit)

#### Scenario: The admin sees the counter
- **WHEN** an administrator opens the form's settings with 41 submissions this month and a monthly limit of 500
- **THEN** the status panel reads "Inzendingen deze maand 41 van maximaal 500"
- @e2e exclude covered in part by tests/Unit/Service/Intake/FormBindingCounterTest.php::testAMonthlyLimitCountsTheMonth and tests/Unit/Service/Intake/PortalFormAvailabilityTest.php::testTheCounterCountsTheCurrentPeriod (phpunit: 41 submissions of a monthly limit of 500 give `count` 41, `limit` 500, `per` month, counted from the start of the month); the status panel's sentence is not asserted by any test here

### Requirement: Each form names where its submissions go (REQ-FGV-002)

A form binding names its `destination { register, schema }` (REQ-PIFO-007) and MAY name `destinationRules`, a list of `{ when, destination }`. `when` SHALL use the local `visibleWhen` grammar of the form's conditional questions. Before the submit, the first rule whose `when` holds over the answers SHALL decide the destination; with no match the binding's own `destination` SHALL apply. The submit then creates the object at that destination in the same request; there is no routing step after it. A rule without a condition, with a condition the portal cannot check, or without a register and schema SHALL never route and SHALL be a finding that stops the binding from being published, and every rule's destination SHALL be checked against its schema like the binding's own. A landing-page form MAY instead name an instance-local app `endpoint` (REQ-LFE-001), which portaliq forwards to through the instance loopback. A mailbox or an external system (ZGW, StUF, a JSON endpoint on another host) is reached through a destination schema whose app forwards it (integriq), not by portaliq.

#### Scenario: An environment question goes to the environment register
- **WHEN** a Woo request answers `onderwerp: milieu` and the binding has a rule `{when: {field: onderwerp, op: eq, value: milieu}, destination: {register: milieu, schema: melding}}`
- **THEN** the submit creates a `milieu/melding` object and no dossiq case
- @e2e exclude covered by DestinationRulesTest::testTheSubmitGoesWhereTheRuleSendsItAndEveryDestinationIsChecked (phpunit)

#### Scenario: No rule holds
- **WHEN** the same form answers `onderwerp: verkeer`
- **THEN** the submit creates the object at the binding's own destination
- @e2e exclude covered by DestinationRulesTest::testTheFirstRuleThatHoldsDecides (phpunit)

#### Scenario: A sign-up form posts to its app's intake
- **WHEN** a landing-page form names `endpoint: "/index.php/apps/stackiq/api/intake/register"`
- **THEN** the submit is forwarded to that route on this instance and no object is written by portaliq
- @e2e exclude covered by ContributionControllerEndpointFormTest::testTheAnswersReachTheEndpointUnderItsKeyWithTheFixedValuesOnTop (phpunit)

#### Scenario: A broken rule stops publishing
- **WHEN** a binding has a rule without register or schema
- **THEN** the binding cannot be published and the finding names `destinationRules.<n>`
- @e2e exclude covered by DestinationRulesTest::testABrokenRuleNeverRoutesAndIsAFinding (phpunit)

### Requirement: A failed submit is reported and can be sent again (REQ-FGV-003)

Rewritten onto the direct submit (Ruben, 25 Nov 2026: form-governance T04-T08 rewritten onto the direct submit). Nothing is queued and nothing is retried in the background: a submit either creates the destination object in the request or does not. When the destination does not answer (503), the server SHALL give the failure an error code `OF-` plus four characters, write one evidence line in the server log with that code, the form and the destination's status, and answer the code with the 503. The form SHALL keep the answers and show "Het versturen is niet gelukt", the error code and "Opnieuw proberen". Every send of one filled-in form SHALL carry the same Idempotency-Key, so a retry after an answer that got lost creates no second object. A refused answer (422) and a form that cannot be sent (403, 404) SHALL carry no error code. Once a day at 07:00 the portal's administrators SHALL get one mail listing the forms whose submits failed in the past 24 hours with their error codes, and no mail when there is nothing to list.

#### Scenario: The resident retries
- **WHEN** a submit fails because the destination does not answer, and the resident chooses "Opnieuw proberen" once the destination answers again
- **THEN** the page shows the reference of the created object, the server log has one line with the error code the resident saw, and both sends carried the same Idempotency-Key

#### Scenario: A refused answer is not a failure
- **WHEN** the destination refuses an answer with 422
- **THEN** the refusal comes back on its field and no error code is given or logged
- @e2e exclude covered by DestinationIntakeTest::testARefusalAndASuccessCarryNoErrorCode (phpunit)

#### Scenario: One digest a day
- **WHEN** two submits of the Woo form failed yesterday and nothing else failed
- **THEN** the administrators get one mail at 07:00 naming the Woo form and both error codes
- @e2e exclude covered by FormFailureDigestTest::testOneDigestNamesTheFormAndItsCodes (phpunit)

#### Scenario: A quiet day
- **WHEN** nothing failed in the past 24 hours
- **THEN** no digest is sent
- @e2e exclude covered by FormFailureDigestTest::testNothingBeforeSevenAndNothingOnAQuietDay (phpunit)

### Requirement: Submissions are kept and removed by the destination's own rules (REQ-FGV-004)

Amended by `submit-creates-the-case-directly` (decision 179; Ruben, 25 Nov 2026 19:30 CET). A submit creates the destination object in the same request, and portaliq keeps no submission store of its own. Retention of what a form submitted SHALL follow the destination app's own rules on the destination object (the case, the lead); portaliq SHALL NOT expire, delete or anonymise submissions itself.

#### Scenario: Nothing for portaliq to expire
- **WHEN** a Woo request was submitted 31 days ago
- **THEN** its case lives on in the destination app under that app's retention rules, and portaliq holds no copy to remove

### Requirement: Submissions are exported from the destination (REQ-FGV-005)

Amended by `submit-creates-the-case-directly` (decision 179). Exporting what a form submitted SHALL read the destination objects, by the destination app's own rules and rights; portaliq SHALL offer no export route of its own over a submission store.

#### Scenario: September's Woo requests
- **WHEN** the form manager needs the Woo requests of September
- **THEN** they export the cases from the destination app, under its rights and audit
