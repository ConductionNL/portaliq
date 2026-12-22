# portal-intake-form Specification

## Purpose
A citizen finds the request they need in the portal and fills in the form
that belongs to it. The form is its own object, published for the case
type, and portaliq renders it. Requested by the dossiq competitor
analysis, round 4 cluster 51.

## Requirements

### Requirement: A portal page binds to a published form, not to a field list (REQ-PIFO-001)

A portal form page SHALL store a form binding of a type tuple, an
audience and an optional form name, and SHALL resolve it against the form
leaf at render time. The page SHALL render the fields, the order and the
presets the leaf returns, and SHALL keep no field list of its own. The
binding SHALL carry the intake settings for that form: address lookup,
prefill from earlier cases, a challenge, and the confirmation text.

#### Scenario: One case type carries two forms
- **GIVEN** a case type with a `client` form and a `supplier` form published
- **WHEN** a portal page bound to the `client` audience is rendered
- **THEN** only the fields of the client form are rendered, in its order
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`

#### Scenario: An edited form reaches the portal without a portal change
- **GIVEN** a rendered portal form page
- **WHEN** a field is added to the published form and the page is opened again
- **THEN** the new field is rendered
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by PortalFormBindingResolverTest::testAnEditedFormReachesThePortalWithNoPortalChange (phpunit)

#### Scenario: The confirmation text is the form's
- **GIVEN** a binding whose confirmation text is set
- **WHEN** a citizen submits the form
- **THEN** that text is shown on the confirmation
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by PortalFormBindingResolverTest::testTheConfirmationTextIsTheFormsOwn (phpunit)

#### Scenario: A binding that resolves to no form says so in the admin
- **GIVEN** a binding naming an audience for which no form is published
- **WHEN** an administrator opens the page in the CMS admin
- **THEN** the admin surface states that the binding resolves to no form
- **AND** the portal page renders a message and no fields, such as "Dit formulier is niet meer beschikbaar"
- @e2e exclude covered by PortalFormBindingResolverTest::testABindingThatResolvesToNoFormSaysSoAndRendersNoFields (phpunit)

### Requirement: Intake can point at an externally hosted start form (REQ-PIFO-002)

A binding SHALL declare an `intakeKind` of `hosted` or `external`. An
`external` binding SHALL carry the URL of the start form, SHALL render a
start card that names the destination before the visitor leaves, and
SHALL NOT proxy or embed that form.

#### Scenario: The visitor is told where they are going
- **GIVEN** an external binding pointing at a form on another domain
- **WHEN** a visitor opens the request
- **THEN** the destination is named on the card before the link is followed
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`

#### Scenario: An external form is never proxied
- **GIVEN** the same external binding
- **WHEN** the request page is rendered
- **THEN** no request is made to the external host by the portal
- @e2e exclude covered by tests/intake-entry.spec.mjs 'an external form is read from the portal only: nothing is requested from the external host' (node --test, run by check:intake-entry; mutation-checked)

### Requirement: The applicant block is prefilled from the signed-in identity only (REQ-PIFO-003)

A form rendered for a signed-in portal identity SHALL prefill the
applicant fields from that identity's own claims. A form rendered for a
visitor with no session SHALL leave those fields empty and SHALL NOT
indicate that a value was available.

#### Scenario: A signed-in citizen does not retype their name
- **GIVEN** a portal identity carrying a name and a contact address
- **WHEN** that citizen opens a form with an applicant block
- **THEN** the name and address are filled in
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by PortalApplicantPrefillTest::testASignedInCitizenDoesNotRetypeTheirName (phpunit)

#### Scenario: An anonymous visitor gets an empty block
- **GIVEN** no portal session
- **WHEN** the same form is opened
- **THEN** every applicant field is empty
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by tests/intake-entry.spec.mjs 'an anonymous visitor sends no bearer and gets an empty applicant block' (node)

#### Scenario: Prefill never reads another identity
- **GIVEN** a signed-in citizen and a second portal identity in the same portal
- **WHEN** the form is rendered
- **THEN** no claim of the second identity appears in the response
- @e2e exclude covered by PortalApplicantPrefillTest::testPrefillNeverReadsAnotherIdentity (phpunit)

### Requirement: A submission is validated against its destination's schema before anything is stored (REQ-PIFO-004)

The portal SHALL send a submission to its destination through OpenRegister's submit service, which validates it against the destination schema. A refusal SHALL come back as an error per field. Nothing SHALL be stored for a refused submission.

#### Scenario: A missing required answer is a field error
- **GIVEN** a form whose destination requires a postcode
- **WHEN** a citizen submits without one
- **THEN** the postcode field carries the error and no object exists
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by PortalFormValidatorTest::testAMissingRequiredAnswerIsAFieldError (phpunit)

#### Scenario: Refusal happens before the case app is called
- **GIVEN** a submission that fails the portal's own checks (honeypot, challenge, statements, rate limit)
- **WHEN** it is posted
- **THEN** no submit reaches the destination and nothing is stored
- @e2e exclude Ordering at the seam; covered by PHPUnit

#### Scenario: A destination constraint the form does not carry stops the publish, not the citizen
- **GIVEN** a destination property with an enum, or a tighter constraint, that the bound form's own field does not carry
- **WHEN** an administrator publishes the binding
- **THEN** the publish is refused and the preview names that property as `enum-unconstrained` or `constraint-looser` (REQ-PIFO-007)
- **AND** tightening the destination under an already published binding has the binding unpublished (REQ-PIFO-007, "The destination schema changes under a published binding"), so no citizen submits a value only the destination refuses
- @e2e exclude publish-time refusal in OpenRegister's form destination validator; PHPUnit `FormDestinationValidatorDestinationBehaviourTest`, `FormDestinationValidatorFieldFindingsGoldenTest` (openregister); the portal's preview wording in `tests/form-binding-preview.spec.mjs`

### Requirement: The case is created in the request and the citizen gets its reference at once (REQ-PIFO-005)

A valid submission SHALL create the case in the same request. The confirmation SHALL name the case reference, the received moment and, where the destination returns them, the term start and the deadline. The page behind that reference SHALL read the case.

#### Scenario: The confirmation names the case
- **GIVEN** a valid submission into a dossiq case type
- **WHEN** it is posted
- **THEN** the confirmation shows the case number, the received moment, the term start and the deadline from the response
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`

#### Scenario: A case number alone does not open the reference page
- **GIVEN** a case created by a submit, with a case number that counts up
- **WHEN** someone who is not the signed-in subject on that case asks the reference page for that number
- **THEN** the page answers that the reference is not found
- **AND** an earlier `AANVRAAG-` or `WOO-` reference, copied to `externalReference` by the drain, still finds the case for anyone who holds it
- @e2e exclude covered by DestinationLookupTest::testACaseNumberAloneFindsNothing (phpunit)

#### Scenario: The citizen is not held on the page
- **GIVEN** a valid submission
- **WHEN** it is posted
- **THEN** the confirmation appears with the response that created the case, without a later poll
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`

#### Scenario: A failed create is visible, not silent
- **GIVEN** a submission OpenRegister's submit service refuses (a published binding's destination can only refuse what the form itself checks, such as a missing required answer, because a looser form is never published)
- **WHEN** it is posted
- **THEN** the submit is refused (400) with an error on each refused field, and the form keeps the answers
- **AND** nothing is stored, so there is no failed entry for an administrator to chase
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts` (a missing answer is a field error)

#### Scenario: A destination that is down refuses, it does not queue
- **GIVEN** the destination app is unavailable
- **WHEN** a citizen submits
- **THEN** the page says the request was not sent and to try again later, and keeps the answers in the form
- **AND** nothing is stored in portaliq

### Requirement: The citizen's entry point is composed content, listing the published catalogue (REQ-PIFO-006)

The entry point SHALL be portal content: pages, topics and layouts an
editor arranges without a code change. It SHALL list the request entries
opencatalogi publishes, and starting an entry SHALL open the form its
binding resolves to.

#### Scenario: An editor adds a topic without a developer
- **GIVEN** an editor with portal content rights
- **WHEN** they add a topic and place two requests under it
- **THEN** the topic and its requests appear on the entry point
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`

#### Scenario: An entry starts the right form
- **GIVEN** a catalogue entry whose binding names the client form of a case type
- **WHEN** a visitor starts it
- **THEN** that form is rendered
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by PortalCatalogueReaderTest::testAnEntryCarriesTheRouteThatStartsItsForm (phpunit)

#### Scenario: The catalogue is read, never kept
- **GIVEN** an entry withdrawn from the published catalogue
- **WHEN** the entry point is opened
- **THEN** the entry is gone without a portal change
- e2e: `tests/e2e/portal-intake-form-as-an-object.spec.ts`
- @e2e exclude covered by tests/intake-entry.spec.mjs 'the catalogue is read, never kept: each call asks the endpoint again' (node)

### Requirement: A Woo request form submits into the dossiq Woo case

A submission from a Woo request form SHALL create the dossiq Woo case in the same request. The confirmation SHALL quote the case number, the received moment, the term start and the due date.

#### Scenario: the term is armed
- GIVEN a published Woo request form and dossiq installed
- WHEN a citizen submits it
- THEN the response carries the dossiq case number and its due date
- AND the confirmation names both

#### Scenario: the term did not start
- GIVEN dossiq cannot arm the statutory term for the new Woo case
- WHEN a citizen submits
- THEN the case is not created, the response is a refusal with the reason, and the form asks the citizen to try again or get in touch

#### Scenario: opencatalogi is not installed
- GIVEN opencatalogi is not installed and dossiq is
- WHEN a citizen submits a Woo request form
- THEN the dossiq Woo case is created as usual, because opencatalogi is no longer on this path

#### Scenario: dossiq is not installed
- GIVEN dossiq is not installed
- WHEN an administrator publishes a Woo request form
- THEN the publish is refused because the destination does not resolve

### Requirement: A request form has a settings page (REQ-FBS-001)

Each request form binding SHALL open a settings page from the Request forms list, with the tabs Algemeen (form, sign-in, status), Bevestiging, Verklaringen, Mede-ondertekenen and Historie. Every setting the page writes SHALL be a field of `portalFormBinding`, and every choice SHALL be one of that field's allowed values.

#### Scenario: Requiring DigiD
- **WHEN** an administrator opens the Woo-verzoek form, chooses "DigiD of eHerkenning, substantieel" under Inloggen and saves
- **THEN** the binding's `minTrust` is `substantial`
- **AND** the form asks for that sign-in before it is shown

### Requirement: The intake catalogue and the address lookup answer without a sign-in (REQ-PIFO-009)

The intake catalogue (`GET /portal/api/intake/catalogue`) and the address lookup (`GET /portal/api/intake/address`) serve public data and SHALL answer a visitor without a portal session, rate limited per client. Every other intake route SHALL keep requiring a session. The exemption SHALL hold for these two methods of the intake controller only.

#### Scenario: A signed-out visitor reads the catalogue
- **GIVEN** a visitor without a portal session
- **WHEN** the entry point asks for the intake catalogue
- **THEN** the answer is the catalogue, not a 401

#### Scenario: A signed-out visitor looks up an address
- **GIVEN** a visitor without a portal session filling in an anonymous form
- **WHEN** the form looks up a postcode and house number
- **THEN** the answer is the street and town, or a 404 when there is none, never a 401

#### Scenario: The other intake routes still need a session
- **GIVEN** a visitor without a portal session
- **WHEN** they call an intake route that reads or writes their own data, such as the family list or their saved drafts
- **THEN** the answer is a 401
- The form route itself answers per its binding: an anonymous form renders, and a form that asks a sign-in answers 401 (REQ-IPS-002).
- @e2e exclude covered by PortalAuthMiddlewareTest::testTheOtherIntakeMethodsStillNeedASession (phpunit)

### Requirement: A closed destination is written as portaliq for the portal's organisation (REQ-PCD-001)

A submit onto a destination whose schema grants portaliq its create MUST run through OpenRegister's `runForOrganisationAsApp('portaliq', <organisation>, ...)`, where the organisation is that of the published portal the submit came through. The write MUST stay anonymous and unowned and run under OpenRegister's RBAC; it MUST never enter the system scope. When OpenRegister offers no app principal for organisation writes, or the portal names no organisation or it does not resolve, the submit MUST write nothing and answer 403.

#### Scenario: A resident's form becomes a case in the portal's organisation
- GIVEN dossiq's case schema with `"create": ["app:portaliq"]`
- AND a form on portal `zuid`, of organisation `zuid-org`, bound to dossiq/case
- WHEN a resident submits it
- THEN the case is created inside `runForOrganisationAsApp('portaliq', <uuid of zuid-org>, ...)`
- AND the submitter passed to OpenRegister names no Nextcloud user
- @e2e exclude backend write path; PHPUnit `DestinationSubmitClosedTest`, `ClosedDestinationWriteTest`

#### Scenario: Without the app principal nothing is written
- GIVEN the same binding on an OpenRegister without `runForOrganisationAsApp()`
- WHEN a resident submits it
- THEN the answer is 403 and OpenRegister's submit service is not called
- @e2e exclude fail-closed contract; PHPUnit `DestinationSubmitClosedTest`

#### Scenario: A portal without an organisation writes nothing
- GIVEN the same binding on a portal that names no organisation
- WHEN a resident submits it
- THEN the answer is 403 and nothing is written
- @e2e exclude fail-closed contract; PHPUnit `ClosedDestinationWriteTest`, `DestinationSubmitClosedTest`

### Requirement: Only a destination that grants portaliq its create is written this way (REQ-PCD-002)

A destination MUST be treated as closed only when its schema's `create` rule names `app:portaliq`, as a string or as a rule's `group`, and neither admits `public` nor carries `public: true`. Any other destination MUST keep the anonymous write.

#### Scenario: A public destination keeps the anonymous write
- GIVEN a destination whose create rule admits `public`
- WHEN a resident submits a form bound to it
- THEN the write runs as before, without an acting app
- @e2e exclude backend write path; PHPUnit `DestinationSubmitClosedTest`

#### Scenario: A grant to another app is not a grant to portaliq
- GIVEN a destination whose create rule names `app:shillinq`
- THEN it is not a closed destination for portaliq
- @e2e exclude pure rule; PHPUnit `ClosedDestinationWriteTest`

### Requirement: A binding onto a closed destination is checked as portal-system (REQ-PCD-003)

Publishing a binding onto a closed destination MUST validate it with OpenRegister's `portal-system` audience, and only while OpenRegister can write for an organisation as an app. Otherwise the binding MUST be validated as `public`, so a binding the portal could not send is never published.

#### Scenario: The case binding publishes once OpenRegister can write as portaliq
- GIVEN dossiq's case schema granting `app:portaliq` and an OpenRegister with `runForOrganisationAsApp()`
- WHEN the binding is checked
- THEN the validator is asked with audience `portal-system`
- @e2e exclude backend check; PHPUnit `DestinationSubmitClosedTest`

#### Scenario: Without the app principal the case binding is still refused
- GIVEN the same schema on an OpenRegister without `runForOrganisationAsApp()`
- WHEN the binding is checked
- THEN the validator is asked with audience `public`
- @e2e exclude backend check; PHPUnit `DestinationSubmitClosedTest`

### Requirement: A published form with steps MUST be filled in one step at a time with visible progress (REQ-SMF-010)

When a published form declares `steps`, the site MUST show one step at a time, a progress indicator listing every step with its state, and "Vorige stap" and "Volgende stap". "Volgende stap" MUST validate only the step's visible fields; "Vorige stap" MUST NOT validate. Moving to a step MUST move focus to the step heading. A form without `steps` MUST render as one page, as before.

#### Scenario: Step 2 of 4
- GIVEN the Woo request form declares four steps: "Uw vraag", "Periode en documenten", "Uw gegevens", "Controleren en versturen"
- AND the resident has completed step 1
- WHEN step 2 renders
- THEN the progress shows step 1 as done and step 2 as current with `aria-current="step"`
- AND the heading "Stap 2 van 4: periode en documenten" has focus
- @e2e exclude covered by tests/site-form-steps.spec.mjs 'the step helpers: a review last, skipping hidden steps, the heading, a confirmation without a missing value' (node)

#### Scenario: A missing answer keeps the resident on the step
- GIVEN step 2 with the required start date empty
- WHEN the resident presses "Volgende stap"
- THEN step 3 does not open
- AND the error summary of REQ-SMF-002 names the start date

#### Scenario: The render keeps the steps over known fields
- GIVEN a published form whose `steps` hold one step over fields the form knows and one step over a field it does not know, and whose field `opmerking` is in no step
- WHEN the form render is built
- THEN it carries the step over known fields and not the other one
- AND `opmerking` is placed in a last step of its own

#### Scenario: Going back does not validate
- GIVEN step 2 with the required start date empty
- WHEN the resident presses "Vorige stap"
- THEN step 1 opens and no error summary appears

#### Scenario: A step whose fields are all hidden is skipped
- GIVEN step 3 whose fields are all hidden by the answers given so far
- WHEN the resident presses "Volgende stap" on step 2, or "Vorige stap" on step 4
- THEN step 3 is skipped in both directions
- @e2e exclude covered by tests/site-form-steps.spec.mjs 'a step whose fields are all hidden is skipped, and a refusal on send opens the step that holds it' (node)

#### Scenario: A phone shows the short progress
- GIVEN a phone-width screen
- WHEN step 2 renders
- THEN the progress reads "Stap 2 van 4" and the full list sits behind a button

### Requirement: A form with steps MUST end with a review and a confirmation (REQ-SMF-011)

A published form with steps MUST show a review step before sending. It MUST list each visible answer under its question, grouped per step, with a link that reopens that step. After changing a step from the review, "Volgende stap" MUST return to the review. After a successful submit the site MUST show a confirmation with a heading, the reference, the form's `confirmationText` and, when the portal has one, its contact line. Focus MUST move to the confirmation heading.

#### Scenario: The resident corrects the period from the review
- GIVEN the review of a Woo request
- WHEN the resident follows "Stap 2 wijzigen", changes the end date and presses "Volgende stap"
- THEN the review shows the new end date

#### Scenario: The confirmation names the reference
- GIVEN a Woo request sent successfully with reference `2026-0003`
- WHEN the confirmation renders
- THEN its heading has focus
- AND it shows `2026-0003` and the form's confirmation text

### Requirement: Save and resume MUST sit in the step navigation (REQ-SMF-012)

When drafts are available (`intake-conditional-questions-and-drafts`, REQ-ICQ-005), the step navigation MUST offer "Opslaan en later verdergaan" after "Volgende stap". A resumed draft MUST open on the first step with a missing required answer, or on the review when none is missing. The retention date shown MUST come from the saved draft, never from a fixed number.

#### Scenario: A resumed draft opens where the gap is
- GIVEN a saved Woo request draft with steps 1 and 2 complete
- WHEN the resident opens the form again
- THEN step 3 opens
- @e2e exclude covered by tests/site-form-drafts.spec.mjs 'a resumed draft opens on the step with the gap' (node)

### Requirement: A field's condition decides whether the resident sees it (REQ-ICQ-001)

Every portaliq renderer of a bound form SHALL show a field only while its
local-mode `visibleWhen` evaluates true over the answers so far, using
nextcloud-vue's `evaluateVisibleWhenLocal` or `CnFormPage`. Portaliq SHALL
NOT define a condition grammar of its own.

#### Scenario: A question appears when it applies
- **GIVEN** a published form where "Name of your partner" shows only when "Do you live together?" is "Yes"
- **WHEN** a resident on the intake page answers "Yes"
- **THEN** "Name of your partner" appears, and it disappears again when they answer "No"
- e2e: `tests/e2e/intake-conditional-questions-and-drafts.spec.ts`

#### Scenario: The embedded form behaves the same
- **GIVEN** the same form embedded on a municipality's website
- **WHEN** a visitor answers "No"
- **THEN** "Name of your partner" is not shown
- e2e: `tests/e2e/intake-conditional-questions-and-drafts.spec.ts`

### Requirement: The server skips a hidden field (REQ-ICQ-002)

`PortalFormValidator` SHALL evaluate each field's local-mode condition over
the submitted answers. A field whose condition is false SHALL NOT be required
and its answer SHALL NOT be accepted. The server evaluator SHALL pass the same
shared fixture as nextcloud-vue's predicate.

#### Scenario: A hidden required question does not block submitting
- **GIVEN** a required field "Name of your partner" hidden because the resident answered "No"
- **WHEN** the resident submits
- **THEN** the submission is accepted without an error on that field
- e2e: `tests/e2e/intake-conditional-questions-and-drafts.spec.ts`

#### Scenario: A hidden answer never reaches the case
- **GIVEN** a hand-crafted submission that answers "No" and also fills "Name of your partner"
- **WHEN** it is submitted
- **THEN** the accepted answers do not contain "Name of your partner"
- @e2e exclude Tamper assertion on a crafted body; pinned by PortalFormValidatorTest::testHiddenAnswerIsDropped

### Requirement: A condition the portal cannot check refuses the form (REQ-ICQ-003)

A bound form whose fields carry a `visibleWhen` in `endpoint` or `source`
mode SHALL resolve to no form with the reason `unsupportedCondition`, and the
binding preview SHALL tell the administrator "This form uses a condition the
portal cannot check. Change it to a condition on another answer."

#### Scenario: An administrator sees why the form is not shown
- **GIVEN** a binding whose form has a field with an `endpoint` condition
- **WHEN** an administrator opens the binding preview
- **THEN** the preview shows that sentence and the resident sees "This form is not available"

### Requirement: A bound form can be filled in on a site page (REQ-ICQ-004)

The public site SHALL offer an `intakeForm` widget that renders the form a
binding resolves to with `CnFormPage`, runs the portal challenge, submits
through `POST /portal/api/intake/submit` and shows the reference.

#### Scenario: A resident submits a request from a site page
- **GIVEN** a site page with the intake widget bound to a request form
- **WHEN** a resident fills it in and presses "Send"
- **THEN** the page shows the reference of their request
- e2e: `tests/e2e/intake-conditional-questions-and-drafts.spec.ts`

### Requirement: A resident can save and continue later (REQ-ICQ-005)

The intake widget and the embedded form SHALL offer "Save and continue
later", which stores only the visible answers as an OpenRegister journey run
and creates no case. A signed-in resident SHALL find their own draft when they
open the same form again. An anonymous visitor SHALL receive a resume code
once. Both SHALL be told until when the answers are kept, from the run's
declared retention.

#### Scenario: A signed-in resident continues the next day
- **GIVEN** a resident signed in with DigiD who saved a half-finished form
- **WHEN** they open the same form the next day
- **THEN** they see "You have unsent answers from {date}. Continue or start again." and continuing restores their answers
- e2e: `tests/e2e/intake-conditional-questions-and-drafts.spec.ts`

#### Scenario: A visitor resumes with the code
- **GIVEN** an anonymous visitor who saved and kept the resume code
- **WHEN** they enter the code on the same form in another browser
- **THEN** their answers are restored
- e2e: `tests/e2e/intake-conditional-questions-and-drafts.spec.ts`

#### Scenario: Saving creates no case
- **GIVEN** a resident who saves a draft
- **WHEN** the case app's register is queried
- **THEN** no case exists for it until they submit
- @e2e exclude Absence in another app's register; pinned by the draft route's PHPUnit test with the run service stubbed

#### Scenario: A wrong code says nothing
- **GIVEN** a visitor with a code that belongs to no run
- **WHEN** they enter it
- **THEN** the page says "We could not find answers for this code." exactly as for a code of another run
- @e2e exclude No-oracle response comparison; pinned by the resume route's PHPUnit test

### Requirement: A catalogue entry shows what it costs and what it asks of you (REQ-CSC-001)

The catalogue read SHALL add to each entry the fee its binding's case type declares, normalised by `PortalFee::forBinding()` on the server. The block SHALL show it under the summary as "Kosten: {amount}" in the portal's language and currency format, and no cost line when no usable fee is declared. A publication's `conditions`, when a list of non-empty strings, SHALL be listed under the summary; any other shape SHALL be ignored. Neither SHALL change which form the entry starts.

#### Scenario: A parking permit with a fee
- **GIVEN** a published entry "Parkeervergunning bewoners" whose binding resolves to a case type declaring a fee of 38.50 EUR
- **WHEN** a visitor opens the catalogue
- **THEN** the entry shows "Kosten: € 38,50" under its summary
- e2e: `tests/e2e/catalogue-entry-shows-costs-and-conditions.spec.ts`

#### Scenario: No fee declared
- **GIVEN** an entry whose case type declares no fee
- **WHEN** the catalogue renders
- **THEN** the entry shows no cost line
- @e2e exclude covered by PortalCatalogueCostsTest::testAnEntryWhoseCaseTypeDeclaresNoFeeHasNone (phpunit)

#### Scenario: Conditions as a list
- **GIVEN** a publication with `conditions` ["U woont in de gemeente", "U heeft een auto op uw naam"]
- **WHEN** the catalogue renders
- **THEN** both lines are listed under the entry's summary
- @e2e exclude covered by PortalCatalogueCostsTest::testConditionsAreListedTrimmed (phpunit)

### Requirement: A public form takes a submit without a session (REQ-PFS-001)

The portal MUST accept a submit to a form whose portal, binding and form ask no sign-in from a visitor without a portal session. It MUST decide per binding with the same sign-in gate the form render uses. A form that asks a sign-in MUST answer 401 `sign_in_required` to a visitor without a session, and 403 to a session below its level. The other intake routes that read or write a resident's own data keep the bearer gate.

#### Scenario: A visitor sends the public Woo request
- **GIVEN** the Woo-verzoek form on the Zuiddrecht portal, public, bound to a destination that takes an anonymous write
- **WHEN** a visitor without a session chooses "Doorgaan zonder in te loggen", fills it in and sends it
- **THEN** the destination holds the request and the visitor reads the confirmation, not "Het versturen is niet gelukt"

#### Scenario: The answers can travel as one object
- **GIVEN** a binding whose destination names `answersAt: intakeAnswers`
- **WHEN** the form is sent
- **THEN** the destination receives the form's answers as one object at `intakeAnswers`, and the tracking fields stay flat
- @e2e exclude covered by DestinationMappingTest::testAnswersAtGathersTheAnswersIntoOneObject (phpunit)

#### Scenario: A form that asks a sign-in still refuses
- **GIVEN** the Buurtfeest form, which asks a sign-in
- **WHEN** a visitor without a session sends answers to it
- **THEN** the answer is 401 `sign_in_required` and nothing is written
- @e2e exclude covered by PortalIntakeControllerTest::testAFormRequiringDigidAcceptsNothingFromAnAnonymousVisitor (phpunit)

### Requirement: A binding may stamp values from the signed-in account

A portal form binding MAY declare `destination.fromAccount`, a map of destination
property to a dotted path in the signed-in account. At submit the server MUST
write each value it finds as a fixed value of the destination, and MUST NOT
take it from the visitor's answers. An anonymous submit or a missing path MUST
stamp nothing.

#### Scenario: A business moves its own registration

- GIVEN a business account with claims.portaliq.kvkNumber 90001234
- AND a binding with fromAccount {kvkNummer: claims.portaliq.kvkNumber}
- WHEN the business submits the form
- THEN the created object carries kvkNummer 90001234
- @e2e exclude covered by AccountStampedValuesTest::testValuesLandBesideTheFixedOnes (phpunit)

#### Scenario: An anonymous visitor

- GIVEN the same binding
- WHEN a visitor without an account submits
- THEN no kvkNummer is stamped

### Requirement: A binding may name the field that holds the session's party

A form binding's destination MAY declare `partyField`, a property of the destination. On a submit by a signed-in session the portal SHALL write the party that session files for into it: `kvk:<8 digits>` for an eHerkenning session carrying its company's number, else `subject:<subjectRef>`. It SHALL write nothing there for an anonymous visitor or for a desk employee filling in the form for an applicant.

#### Scenario: A company's form files as the company
- **GIVEN** a binding into dossiq's case with `partyField: portalParty`
- **WHEN** an employee of KVK 12345678 signed in with eHerkenning submits the form
- **THEN** the case's `portalParty` is "kvk:12345678"
- @e2e exclude covered by DestinationMappingTest::testABindingMayNameTheFieldThatHoldsTheSessionsParty (phpunit)

#### Scenario: The desk employee is not the party
- **GIVEN** the same binding, allowing staff
- **WHEN** a desk employee submits it for a resident
- **THEN** the case carries no `portalParty` from the employee
- @e2e exclude covered by PortalIntakeControllerTest::testAnEmployeeSendsTheFormForAResidentAndBothAreRecorded (phpunit)

### Requirement: A destination may keep the answers it has no place for as one summary (REQ-DAS-001)

A binding's destination MAY name `summaryAt`, a property of the destination. On submit, and in the check before a binding is published, each answer whose property the destination schema does not declare SHALL be left out of the mapping and written as a line "Label: answer" into `summaryAt`, an option as its words and a file answer as its file names. An answer whose property the schema declares SHALL be written as before. A file answer whose property is a file SHALL be sent as the data address of its first file, and one whose property is a list of files as the data addresses of all its files, so the destination stores them as files. Without `summaryAt` only the file rule applies.

#### Scenario: A fault report becomes a work item
- **GIVEN** a form bound to planninq's task with `summaryAt: description`
- **WHEN** Wilma reports "De omvormer geeft een foutmelding" with code "Grid fault 32" and a photo
- **THEN** the task's installation is the one she chose, its photo is stored as a file of the task
- **AND** its description reads "Wat is er mis?: De omvormer geeft een foutmelding" and "Foutcode op het display: Grid fault 32" on lines of their own
- @e2e exclude covered by DestinationAnswerFitTest::testAnswersTheDestinationHasNoPlaceForBecomeOneSummary and DestinationAnswerFitTest::testAFileForAListOfFilesTravelsAsItsDataAddresses (phpunit)

### Requirement: A form in parts may show its parts as a task list beside the form (REQ-FTL-001)

A portal form binding MAY declare `progress: tasks`. The render MUST carry `settings.progress`
as `tasks` for that value and `steps` for any other or none. A form with steps rendered with
`tasks` MUST show, beside the current part, every part numbered with its
state as a tag in words: done parts 'Klaar', the current part 'Bezig' with
`aria-current="step"`, later parts 'Nog doen', and the review step last as 'Daarna' (unnumbered).
Above the list it MUST say how many parts are done ('2 van 4 onderdelen klaar'), and above the
part 'Onderdeel n van m'. A done part MUST open again from the list; the next 'Volgende stap'
then goes on to the part after it, not to the review. Without `tasks` the form keeps the
progress list above it (REQ-SMF-010).

#### Scenario: board frankendesk/PtForm, part 3 of 4

- GIVEN Mijn Lindenmark's 'Verhuizing doorgeven' bound with `progress: tasks`
- WHEN Noor is on part 3, 'Nieuw adres'
- THEN beside it the list reads '2 van 4 onderdelen klaar', '1. Wie verhuist Klaar',
  '2. Verhuisdatum Klaar', '3. Nieuw adres Bezig', '4. Bewijs van het adres Nog doen' and
  'Controleer uw antwoorden Daarna'
- AND the part is headed 'Onderdeel 3 van 4' and 'Nieuw adres'

#### Scenario: back to a finished part

- GIVEN Noor on part 3
- WHEN she chooses '1. Wie verhuist' in the list
- THEN part 1 opens, and 'Volgende stap' brings her to part 2

### Requirement: A form binding names its destination and is valid against it (REQ-PIFO-007)

A `portalFormBinding` SHALL store `destination { register, schema }`, and MAY name `subjectField` (the property that holds the signed-in resident's subject reference), `paymentField` (the property the payment state is read from), `fields` (a form field written into a differently named property) and `fixed` (values every submit writes). Saving or publishing a binding SHALL run OpenRegister's form destination validator over the bound form. A binding with findings SHALL NOT be published, from the first release (decision 181); a binding in `draft` MAY be saved with its findings, which the preview shows (decision 189). When OpenRegister asks which published forms write into a schema that is about to change (`FormDestinationDependentsEvent`), portaliq SHALL announce every published binding, of every portal, whose destination is that schema and that renders a form here, and SHALL set a binding back to `draft` when OpenRegister has it unpublished (decision 181).

#### Scenario: A draft binding saves with its findings
- **GIVEN** a binding in status `draft` whose form misses a required property of its destination
- **WHEN** an administrator saves it
- **THEN** it is saved, and the preview names the finding
- @e2e exclude covered by BindingDestinationGuardListenerTest::testADraftBindingSavesWithItsFindings (phpunit)

#### Scenario: A binding to a case type missing a required field is refused
- **GIVEN** a form that does not ask for `communicationChannel`, bound to a case type requiring it before creation
- **WHEN** an administrator publishes the binding
- **THEN** the publish is refused and the preview names `communicationChannel` as `required-unmapped`
- @e2e exclude covered by BindingDestinationGuardListenerTest::testPublishingABindingWithFindingsIsRefusedAndNamesThem and PortalBindingPreviewTest::testAResolvedBindingShowsWhatStopsItBeingPublished (phpunit)

#### Scenario: The destination schema changes under a published binding
- **GIVEN** a published binding whose form writes `toelichting` into its destination schema
- **WHEN** OpenRegister is about to save that schema without `toelichting` and asks which published forms write into it
- **THEN** portaliq announces the binding as a form of app `portaliq`, with the mapping a submit of it sends and audience `public`
- **AND** when OpenRegister has the form unpublished, the binding goes back to `draft` and keeps everything else
- @e2e exclude covered by FormDestinationDependentsListenerTest::testEachPublishedBindingOfTheSchemaIsAnnounced and FormDestinationDependentsListenerTest::testABreakingSchemaChangeUnpublishesTheBinding (phpunit, needs PORTALIQ_OPENREGISTER_LIB)

### Requirement: A saved form is a draft of its destination object (REQ-PIFO-008)

"Save and carry on later" SHALL save the destination object with OpenRegister metadata status `draft` (decision 180). The draft MAY miss required answers. It SHALL NOT hold a type-invalid answer; such an answer SHALL be refused on its field. Sending SHALL move the object out of `draft` through OpenRegister's submit service, with full validation; only then SHALL it get its reference and received moment. portaliq SHALL keep no draft store of its own. The draft's owner SHALL be `portal:<subjectRef>` (decision 195): only that signed-in resident reads, saves, sends or discards it. A draft SHALL read as gone, and be discarded, once the action's retention has passed since its last change (`updatedAt`): `draft.retentionDays`, 30 days by default (decision 201). Picked files SHALL be uploaded into the draft object. The site SHALL label a saved draft "Voorlopig" (decision 200).

#### Scenario: A resident saves half a form
- **GIVEN** a form into a dossiq case type whose description is required
- **WHEN** a signed-in resident saves it with the description still empty
- **THEN** a case exists in status `draft`, without a case reference shown to the resident and without a received moment
- **AND** no `portalDraft` object is written

#### Scenario: A wrong value is refused even in a draft
- **GIVEN** a date field mapped to a date-time property
- **WHEN** the resident saves a draft with a phone number in it
- **THEN** that field shows the error and nothing is saved
- @e2e exclude covered by DestinationDraftTest::testATypeInvalidDraftKeepsItsFindingsAndNoOwnerOrServiceIsTryAgainLater (phpunit)

#### Scenario: Sending the draft makes it a received case
- **GIVEN** a saved draft that now holds every required answer
- **WHEN** the resident sends it
- **THEN** the case leaves `draft`, and the confirmation names its reference, received moment, term start and deadline

#### Scenario: A draft past its retention is gone
- GIVEN a draft last changed 31 days ago on an action without its own retention
- WHEN the resident opens the form
- THEN no draft is offered and the draft object is discarded
- @e2e exclude covered by ActionDraftTest::testADraftPastItsRetentionOrWithoutAMomentIsDiscardedAndReadsAsNone (phpunit)

#### Scenario: Someone else's draft stays out of reach
- GIVEN a draft owned by `portal:sanne`
- WHEN another resident saves, reads or sends the same form
- THEN they see no draft and Sanne's draft is unchanged
- @e2e exclude covered by DestinationDraftTest::testEveryDraftCallIsScopedToTheCallersOwnOwnerOnly (phpunit)

#### Scenario: A file picked before saving stays with the draft
- GIVEN a resident picked a file and saved the form as a draft
- WHEN she sends the form later
- THEN the file is on the case and is not uploaded twice

### Requirement: A form may open with a step 0 beside cards, as its board draws it

Board rijkshuisstijl/PtForm opens the Woo request at step 0 "Voordat u begint": the parts on one
numbered line from 0, the organisation as radio cards, "Goed om te weten" as the step's note, the two
statements the board puts there, "Start: uw verzoek" and "Terug naar het overzicht", and beside the
form the cards "Dit heeft u nodig", "En dan?", "Al eerder openbaar?" and "Hulp nodig?". All of it is
the binding's configuration; no code knows the Woo request.

- `progress: line` draws the parts on one line, each a number in a square and its title, the current
  one filled; `progressFrom: 0` starts the numbers at 0. The step's heading is its title.
- `aside` lists cards drawn beside the form at every step, the form then standing in a card of its
  own: a title, a text and/or lines, `ordered` numbering the lines, `tone: tint`, and `links` turning
  the first occurrence of a text into a link. A site route links to that page of the site.
- `stepButtons.<stepId>` gives a step its own `next` label and a `back` link out of the form.
- `helpLink: false` drops "Hulp nodig?" at the form's title when a card offers the help.
- A statement may name its `step`: it is asked on that step and, when required, the step cannot be
  left without it. A statement whose step the form lacks stays on the review. The portal's wording
  may carry `links`, `{name}` (the signed-in resident's own name, never an employee's, a reference or
  a number) and `translations` per language; the version recorded stays the wording's.
- A translation of the cards and the step buttons carries words only: a card keeps its numbering and
  tone in every language.

#### Scenario: Esther opens the Woo request at step 0
- **GIVEN** Esther van Dam is signed in on MijnOverheid (voorbeeld)
- **WHEN** she opens Woo-verzoek indienen
- **THEN** the line reads 0 Voordat u begint, 1 Uw verzoek, 2 Uw gegevens, 3 Controleren en versturen, with 0 filled
- **AND** she reads "Ik dien het verzoek in als **Esther van Dam**, niet namens iemand anders." with "privacyverklaring" a link in the second statement
- **AND** the four cards stand beside the form, "En dan?" numbered and "Al eerder openbaar?" on the tint

#### Scenario: Step 0 is not left without its statements
- **GIVEN** Esther chose the ministry and ticked no statement
- **WHEN** she presses "Start: uw verzoek"
- **THEN** she stays on step 0 and each statement says to tick it to go on
- **AND** once both are ticked she reaches Uw verzoek, and the review asks no statement again

#### Scenario: The English page reads the cards in English
- **GIVEN** the binding translates the cards and the step buttons into English
- **WHEN** the form opens on the English page
- **THEN** every card, the note, both statements and "Start: your request" read in English, "And then?" still numbered
- @e2e exclude covered by tests/form-step-zero-cards.spec.mjs 'the cards and the step buttons read in the page language, keeping numbering and tone' (node)
