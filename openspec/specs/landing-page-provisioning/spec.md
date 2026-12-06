# landing-page-provisioning Specification

**Status**: in-progress
**Scope**: portaliq
**OpenSpec changes**:

- [contribution-landing-page-action](../../changes/contribution-landing-page-action/)

## Purpose

Defines the same-instance cross-app command a contributing app uses to ask
Portaliq to provision a draft CMS landing page with a bound lead-capture
form, and the return path — Portaliq notifying the contributing app when a
visitor submits that form, carrying UTM first/last-touch attribution. This is
the phase 0 platform prerequisite for the pipelinq marketing programme
(`pipelinq/docs/Technical/marketing-architecture.md`, phase 0). Related:
ADR-041 (cross-app commands via events, same-instance, typed, result-slot),
ADR-046 (portal contribution contract — the visitor-facing contract this is
deliberately NOT built on), ADR-085 (forms), ADR-086 (headless CMS),
ADR-005 (fail-closed security), ADR-108 (public surface placement).

## Requirements

### Requirement: A contributing app requests a landing page via a typed event

A contributing app MUST dispatch
`OCA\Portaliq\Event\LandingPageRequestedEvent` (via
`IEventDispatcher::dispatchTyped()`) to ask Portaliq to provision a landing
page. Portaliq's listener MUST handle the event synchronously and write the
outcome onto the SAME event instance's result slot
(`pageId`/`route`/`publicUrl`/`formId`/`error`/`handled`), so the producer
reads the result immediately after `dispatchTyped()` returns, with no
network hop and no new HTTP route.

#### Scenario: A valid request creates a draft page and a form

- GIVEN a `LandingPageRequestedEvent` naming an existing, published `portal`, a route not already used within that portal, a non-empty `article.summary`/`article.body`, and at least one well-formed `form.fields` entry
- WHEN the event is dispatched
- THEN the listener creates a `page` object with `status: draft` and a `form` object, and writes `pageId`, `route`, `formId`, `publicUrl` (or `null` if the portal has no domain), `error: null`, and `handled: true` onto the event
- @e2e exclude backend cross-app command contract — covered by `LandingPageProvisioningServiceTest`; no distinct portal UI flow (the caller is another app, not a browser)

#### Scenario: The created page is always draft, never published

- GIVEN any valid `LandingPageRequestedEvent`
- WHEN the page is created
- THEN its `status` is `draft` and the listener never writes `published` — publishing stays an editor's own action against the CMS designer, unaffected by this change
- @e2e exclude invariant pinned by `LandingPageProvisioningServiceTest::testCreatedPageIsAlwaysDraft`; not independently observable in a UI flow this change ships

### Requirement: Requests fail closed with a machine-readable error and no partial write plan

The listener MUST validate the full request BEFORE writing anything, and
MUST set `error` (one of `unknown_portal`, `duplicate_route`,
`invalid_article`, `invalid_form`, or `write_failed` when validation passed
but the OpenRegister write itself failed) and `handled: true` with
`pageId`/`formId` left `null` when validation fails or a write fails. It MUST
NOT create a `form` or a `page` object for a request that fails validation.

#### Scenario: An unknown or unpublished portal is rejected

- GIVEN a `LandingPageRequestedEvent` naming a `portal` slug that does not exist, or whose `status` is not `published`
- WHEN the event is dispatched
- THEN `error` is `unknown_portal`, `pageId`/`formId` are `null`, and no OpenRegister write occurs
- @e2e exclude fail-closed validation — covered by PHPUnit; no UI surface (the caller is another app)

#### Scenario: A duplicate route within the same portal is rejected

- GIVEN an existing `page` in portal `open-tilburg` at route `/campagne/x`
- AND a `LandingPageRequestedEvent` for the same portal and the same route (case-insensitive)
- WHEN the event is dispatched
- THEN `error` is `duplicate_route` and no new `page` or `form` is created
- AND a request for the SAME route in a DIFFERENT portal succeeds
- @e2e exclude fail-closed validation — covered by PHPUnit; no UI surface

#### Scenario: A malformed article or form is rejected

- GIVEN a `LandingPageRequestedEvent` whose `article.summary`/`article.body` is empty, OR whose `form.fields` is empty or contains an entry missing `id`/`label`/`type`, OR whose `form.submitLabel` is empty
- WHEN the event is dispatched
- THEN `error` is `invalid_article` or `invalid_form` respectively, and no OpenRegister write occurs
- @e2e exclude fail-closed validation — covered by PHPUnit; no UI surface

### Requirement: A landing page's form is submittable with no portal session

An active `form` object MUST be reachable through Portaliq's existing anonymous contribution-create path (`ContributionController::createAnonymous()`, `POST /portal/api/collections/{register}/{schema}`) with NO new HTTP route. Portaliq's built-in `PortalContributionProvider` MUST synthesise one `anonymous: true`, `type: create` action per active `form` object into the existing anonymous aggregate, whitelisting the form's own declared field ids plus the fixed tracking fields `utmFirstTouch`, `utmLastTouch`, `referrer`, and stamping `formId`/`pageId`/`pageRoute`/`portal`/`sourceApp`/`externalReference` as server-side `defaults` a client can never override. A form whose destination names an `endpoint` is forwarded to that endpoint (REQ-LFE-001) instead of being written as an object.

#### Scenario: A visitor submits the landing page's form anonymously
- **GIVEN** an active `form` object created by a prior `LandingPageRequestedEvent`
- **WHEN** an anonymous visitor `POST`s their field values (plus observed UTM/referrer) to the anonymous create endpoint for `portaliq`/`landingPageSubmission`
- **THEN** the form's destination object is created carrying the whitelisted values and the stamped `defaults`, or, for an endpoint destination, the endpoint receives them
- e2e: `site-form-submission.spec.ts`

#### Scenario: A field not declared on the form is dropped, never persisted

- GIVEN an active `form` object declaring fields `name` and `email` only
- WHEN a visitor's submission body also includes `isAdmin: true`
- THEN the created `landingPageSubmission.values` contains only `name` and `email` — `isAdmin` never reaches the write
- @e2e exclude whitelist invariant — covered by PHPUnit (`ContributionController`'s existing whitelist path, reused unchanged); the load-bearing half is a negative on the wire, not decidable by a browser assertion

### Requirement: A submission is relayed to the contributing app as a fail-safe, not a fail-closed, cross-app event

After a `landingPageSubmission` write succeeds, Portaliq MUST attempt to
notify the contributing app named by the submission's `sourceApp` by
resolving and dispatching `OCA\{StudlyApp}\Event\LandingPageFormSubmittedEvent`
via `class_exists()`. When that class does not exist (the consumer app is not
installed, or has not shipped its own event class yet), Portaliq MUST log and
continue — it MUST NOT throw, MUST NOT fail the visitor's request, and MUST
NOT retry synchronously. The visitor-facing write's success is never
contingent on this notification.

#### Scenario: The consumer app is installed and defines the event class

- GIVEN a `landingPageSubmission` whose `sourceApp` is `pipelinq`, and `\OCA\Pipelinq\Event\LandingPageFormSubmittedEvent` exists
- WHEN the submission write succeeds
- THEN Portaliq dispatches that event carrying the submission's values, UTM first/last touch, referrer, `submittedAt`, and `nonce`
- @e2e exclude cross-app dispatch contract — covered by `LandingPageSubmissionDispatchListenerTest` using a fixture consumer class; no distinct UI flow

#### Scenario: The consumer app's event class does not exist yet

- GIVEN a `landingPageSubmission` whose `sourceApp` names an app with no `LandingPageFormSubmittedEvent` class
- WHEN the submission write succeeds
- THEN the visitor's request still returns success, a warning is logged, and no exception propagates
- @e2e exclude fail-safe invariant — covered by PHPUnit; deliberately not a UI-observable difference (the visitor sees the same success either way)

### Requirement: UTM capture is first-party, portal-scoped, and honest about being advisory

The site renderer MUST capture `utm_source`/`utm_medium`/`utm_campaign`/
`utm_term`/`utm_content` from the landing URL's query string into a first-
party, portal-scoped `sessionStorage` entry — first touch written once per
session, last touch overwritten on every landing with UTM parameters present
— and MUST NOT load any third-party tracking script. These values MUST be
treated as advisory attribution data, never as an authorization or identity
input, consistent with `submittedAt`/`nonce` remaining server-stamped on the
same submission.

#### Scenario: First touch is captured once, last touch is overwritten

- GIVEN a visitor lands on a page with `?utm_campaign=a&utm_source=x`, then later returns via a different link carrying `?utm_campaign=a&utm_source=y` in the same browser session
- WHEN the visitor submits the form
- THEN the submission's `utmFirstTouch.source` is `x` and `utmLastTouch.source` is `y`
- @e2e site-form-submission.spec.ts — "a visitor submits the landing page form and it is recorded"

### Requirement: A select field shows words for its stored values

A form field MAY declare `optionLabels`, an object from stored option to the words shown. The form block SHALL show those words and SHALL send the stored option, and SHALL show the stored option where no words are declared.

#### Scenario: A Dutch site offers English stored types
@e2e exclude A rendering rule; tests/site-form-option-labels.spec.mjs mounts the block and asserts the shown words and the sent value.

- **GIVEN** a select field with options `Supplier` and `Municipality` and optionLabels `Leverancier` and `Gemeente`
- **WHEN** a visitor opens the form and chooses Leverancier
- **THEN** the form sends `Supplier`

### Requirement: A choice field may show its options as cards

A form field with options MAY declare `display: cards`. The form block SHALL then draw each option as a radio card instead of a select, with the option's words as the card's title and its explanation as a second line. An option MAY be a stored value, with its words from `optionLabels` and its explanation from `optionDescriptions`, or an object with `value`, `label` and `description`. The form SHALL send the stored value.

#### Scenario: A resident chooses the organisation a request goes to
@e2e exclude A rendering rule; tests/choice-card-field.spec.mjs mounts the block and asserts the cards, their second lines and the sent value.

- **GIVEN** a field `organisatie` with `display: cards` and the options Ministerie van Voorbeeldzaken and Dienst Voorbeeldregelingen, each with an explanation
- **WHEN** a resident opens the form
- **THEN** each organisation shows as a radio card with its explanation under it
- **AND** choosing the second card sends its stored value

### Requirement: A choice field may show its options as a radio list

A form field with options MAY declare `display: radios`. The form block SHALL then draw the field as a fieldset whose legend is the question, with one radio button per option and the option's words (`optionLabels`, or an option object's `label`) beside it. The form SHALL send the stored value.

#### Scenario: A visitor says how the home is heated now
@e2e exclude A rendering rule; tests/quote-form-fields.spec.mjs mounts the block and asserts the fieldset, the radios and their words.

- **GIVEN** the Zuidwaard quote form's field `verwarming` with `display: radios` and four options
- **WHEN** a visitor opens the form
- **THEN** "Hoe verwarm je nu?" is the legend of a fieldset with four radio buttons, "Cv-ketel op gas" first
- **AND** no select and no cards are drawn for it

### Requirement: A field may be one tick

A form field MAY declare `type: checkbox`. The form block SHALL draw one checkbox with the field's label as the sentence beside it, without the "(niet verplicht)" suffix, and start it unticked. The answer SHALL be true or false; the server SHALL accept any value for it and store it as a boolean, the review SHALL show "Ja" (English "Yes") for a ticked box, and the confirmation mail SHALL leave an unticked box out.

#### Scenario: A visitor asks for the ISDE amount too
@e2e exclude A rendering and storing rule; tests/quote-form-fields.spec.mjs asserts the checkbox and its label, tests/Unit/Service/Intake/PortalFieldChecksTest.php the stored boolean.

- **GIVEN** the Zuidwaard quote form's field `isde` of type checkbox
- **WHEN** a visitor ticks it and sends the form
- **THEN** the lead's intakeAnswers hold `isde: true`

### Requirement: A step may close with a note

A form step MAY declare `note: {title, text, items}`. While that step is open, the form block SHALL show the note under the step's questions: the title as a heading, the text as a paragraph and the items as a bulleted list (board zuidwaard/PtQuote, "Goed om te weten"). A note with no words SHALL not be shown.

#### Scenario: Good to know under the first step
@e2e exclude A rendering rule; tests/quote-form-fields.spec.mjs asserts the note's heading and lines on the first step and its absence on the review.

- **GIVEN** the Zuidwaard quote form whose first step has a note "Goed om te weten" with four lines
- **WHEN** a visitor is on that step
- **THEN** the note shows under the questions with its four lines
- **AND** on the review step it does not show

### Requirement: A published form reads in the page's language

A published form's binding MAY carry `translations`, by language code, with the form's words in that language: `formName`, `confirmationText`, `confirmation` (`title`, `body`, `next` with `title` and `text` per step), `intro`, `fields` by name (`label`, `description`, `placeholder`, `optionLabels`, `optionDescriptions`) and `steps` by id (`title`, `description`, `note`); the form MAY carry the same, and the binding's words win. The render SHALL carry them as text only. On a page whose language has a translation (its own code, else its primary subtag) the form block SHALL show those words, and words the translation leaves out SHALL stay as written; a translated `next` replaces the steps whole. The form layer's own words (step progress, buttons, review, error summary, the optional suffix, the confirmation panel) SHALL be English on an English page and Dutch otherwise; a label a host passes to the block keeps its own words.

#### Scenario: The quote form on Mijn Zuidwaard in English
@e2e exclude A rendering rule; tests/form-in-reader-language.spec.mjs asserts the overlay and the word sets, tests/Unit/Service/Intake/FormTranslationsTest.php the cleaned render.

- **GIVEN** the Zuidwaard quote form's binding with `translations.en`
- **WHEN** a visitor opens /offerte-aanvragen in English
- **THEN** the form reads "Step 1 of 4: What you want", "Type of quote" with "Heat pump" first, and "Next step"
- **AND** in Dutch it reads as written

#### Scenario: The move form on Mijn Lindenmark confirms in English
@e2e exclude A rendering rule; tests/form-in-reader-language.spec.mjs asserts the confirmation overlay and that the Lindenmark form keeps no Dutch word in English.

- **GIVEN** Mijn Lindenmark's "Verhuizing doorgeven" binding with `translations.en.confirmation`
- **WHEN** Noor Lindqvist sends the form from /verhuizing-doorgeven/aanvragen in English
- **THEN** the confirmation reads "Your application has been submitted" with her case number and the three next steps in English
- **AND** in Dutch it reads "Uw aanvraag is ingediend"

### Requirement: Campaign fields reach only a destination that declares them

A landing-page form's submission SHALL send its campaign fields (`utmFirstTouch`, `utmLastTouch`, `referrer`) only to a destination schema that declares them, so a destination without them does not refuse the whole submission.

#### Scenario: A registration reaches a schema without campaign fields
@e2e exclude A mapping rule; tests/Unit/Service/Intake/DestinationMappingTest.php asserts the fields sent to a destination with and without them.

- **GIVEN** the registration form whose destination is stackiq's organisation schema, which has no campaign fields
- **WHEN** a visitor sends it
- **THEN** the mapping holds the form's own fields and no campaign field

### Requirement: A landing-page form may post to an app endpoint on this instance (REQ-LFE-001)

A landing-page form's `destination` MAY name an `endpoint` instead of a `register` and `schema`. The endpoint MUST be an instance-local path (it starts with a single `/` and carries no scheme or host). The anonymous submit SHALL whitelist the form's declared fields exactly as for a destination schema, put the destination's `fixed` values over them, wrap the body under `bodyKey` when the destination names one, and forward it server to server through the instance loopback as a POST with JSON. Nothing SHALL be stored in portaliq on the way. A form that has a file field and an endpoint destination SHALL NOT be submittable.

#### Scenario: An organisation registers through the portal
- **GIVEN** the Zuiddrecht site's form `organisation-registration` with destination `{endpoint: "/index.php/apps/stackiq/api/intake/register", bodyKey: "organisation", fixed: {registrationStatus: "pending"}}`
- **WHEN** a signed-out visitor fills in "Gemeente Voorbeeld", Gemeente, KvK number, contact name and e-mail and presses "Aanmelding versturen"
- **THEN** stackiq's intake receives `{organisation: {name, type, registrationNumber, registrationContactName, registrationContactEmail, website, registrationStatus: "pending"}}` and the visitor sees the success screen
- e2e: stackiq `tests/e2e/workflows/self-registration.spec.ts`

#### Scenario: A field the form does not declare never reaches the endpoint
- **GIVEN** the same form
- **WHEN** the submit body also carries `registrationStatus: "approved"` and `isAdmin: true`
- **THEN** the endpoint receives `registrationStatus: "pending"` and no `isAdmin`
- PHPUnit `ContributionControllerEndpointFormTest`

#### Scenario: An address on another host is refused
- **GIVEN** a form whose destination names `endpoint: "https://example.org/register"`
- **WHEN** the site's actions are built
- **THEN** the form is not submittable and a warning names the form

### Requirement: The endpoint's answer is the visitor's answer (REQ-LFE-002)

A 2xx answer of the endpoint SHALL be the success screen. A 400, 409 or 422 SHALL show the endpoint's message per field where its body names the field (`errors: {field: message}`), else its `message` above the form. A 429, any other status and no answer SHALL show the existing refusal that keeps the answers and says to try again later. portaliq SHALL count anonymous submits per visitor address before it forwards and answer 429 itself past its limit, without calling the endpoint.

#### Scenario: The same organisation registers twice
- **WHEN** the endpoint answers 400, 409 or 422 with "Deze organisatie is al aangemeld"
- **THEN** the visitor sees that message and the answers stay in the form

#### Scenario: One visitor floods the form
- **WHEN** one address submits past portaliq's anonymous limit
- **THEN** portaliq answers 429 and the endpoint is not called

### Requirement: An endpoint destination is checked and drained as such (REQ-LFE-003)

The binding check SHALL raise no schema finding for a destination with a valid local `endpoint`; a destination with neither a register and schema nor a valid endpoint SHALL stay the `destination-missing` finding. The landing submission drain and the intake queue drain SHALL skip a form with an endpoint destination.

#### Scenario: An endpoint form is checked and drained as an endpoint
- **GIVEN** a landing-page form whose destination is a valid local `endpoint`, with a waiting submission
- **WHEN** the binding check runs and the drain runs
- **THEN** the check raises no schema finding and the drain skips the submission and keeps it
- @e2e exclude Covered by PHPUnit `DestinationIntakeTest::testAnEndpointDestinationIsNoFindingAndAForeignOneIsMissing`, `LandingSubmissionDrainTest::testARowOfAnEndpointFormIsSkippedAndKept` and `IntakeQueueDrainTest::testAnEntryOfAnEndpointFormIsSkipped`

### Requirement: A landing page's form sends its files with a one-time token

A `form` row MAY declare fields of type `file` with `accept`, `maxSizeMb` (at most 50, twenty when absent) and `multiple`. The submit SHALL never write a file field's value from the request body. A successful submit of a form with file fields SHALL answer an `uploadToken`: random, kept only by its hash, valid for thirty minutes, bound to the object the submission created and to the form's file fields, one file per field or ten for a field that allows several. `POST /portal/api/form-upload/{field}` SHALL take one file with that token, without a portal session, rate limited per client; it SHALL check the file against the field's size and type before anything is written, and SHALL attach an accepted file to the created object's own folder, tagged with its field. A missing, unknown, expired or used token and a field the form does not declare SHALL get one and the same refusal. The file SHALL be written through Nextcloud's filesystem, so an installed antivirus scans it; a refused write SHALL keep nothing.

#### Scenario: A visitor sends a file with a landing-page form
- **GIVEN** an active form with a text field and a file field taking `.png` up to 1 MB
- **WHEN** a visitor without a session submits the form and then sends a small PNG with the answer's token
- **THEN** the submit answers an `uploadToken` and the upload answers the attached file and its field

#### Scenario: A token takes one file per field
- **GIVEN** the same submission, its file field already sent
- **WHEN** a second file is sent with the same token to the same field
- **THEN** the upload is refused and nothing is written

#### Scenario: A file the field does not take is refused before it is written
- **GIVEN** a fresh submission of the same form
- **WHEN** a PDF is sent to the field that takes `.png`
- **THEN** the upload is refused as a type the field does not take, and the token keeps its upload

#### Scenario: An upload without a valid token is refused
- **GIVEN** no token, or a token nobody minted
- **WHEN** a file is sent to the upload route
- **THEN** the answer is a 403 and nothing is read or written

## Notes

- This spec was created by the `contribution-landing-page-action` change
  (delta:
  `openspec/changes/contribution-landing-page-action/specs/landing-page-provisioning/spec.md`);
  keep both in sync until the change archives.
