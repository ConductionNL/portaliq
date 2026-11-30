# Spec delta: landing-page-provisioning

## ADDED Requirements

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

## MODIFIED Requirements

### Requirement: A landing page's form is submittable with no portal session

An active `form` object MUST be reachable through Portaliq's existing anonymous contribution-create path (`ContributionController::createAnonymous()`, `POST /portal/api/collections/{register}/{schema}`) with NO new HTTP route. Portaliq's built-in `PortalContributionProvider` MUST synthesise one `anonymous: true`, `type: create` action per active `form` object into the existing anonymous aggregate, whitelisting the form's own declared field ids plus the fixed tracking fields `utmFirstTouch`, `utmLastTouch`, `referrer`, and stamping `formId`/`pageId`/`pageRoute`/`portal`/`sourceApp`/`externalReference` as server-side `defaults` a client can never override. A form whose destination names an `endpoint` is forwarded to that endpoint (REQ-LFE-001) instead of being written as an object.

#### Scenario: A visitor submits the landing page's form anonymously
- **GIVEN** an active `form` object created by a prior `LandingPageRequestedEvent`
- **WHEN** an anonymous visitor `POST`s their field values (plus observed UTM/referrer) to the anonymous create endpoint for `portaliq`/`landingPageSubmission`
- **THEN** the form's destination object is created carrying the whitelisted values and the stamped `defaults`, or, for an endpoint destination, the endpoint receives them
- e2e: `site-form-submission.spec.ts`
