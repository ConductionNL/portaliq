# embedded-intake-form Specification

## Purpose
A municipality embeds a portal intake form on its own website, a visitor
submits without an account, and the submission arrives as a case through
the contribution contract. Requested by the dossiq competitor analysis,
register row Q1.16.

## Requirements

### Requirement: A portal form is publishable as an embed (REQ-EIF-001)

A portal page of type form SHALL carry `allowedOrigins[]` and SHALL offer
an embed snippet naming that form. The snippet SHALL mount the form in an
iframe served from the portal's own origin. A form whose `allowedOrigins`
is empty SHALL serve to no origin, and the admin surface SHALL say so
beside the snippet.

#### Scenario: An admin copies a snippet for one form
- **GIVEN** a portal form with `allowedOrigins: ["https://www.gemeente.nl"]`
- **WHEN** the admin opens the page in the CMS admin
- **THEN** the snippet is shown with that origin named beside it
- e2e: `tests/e2e/embedded-intake-form.spec.ts`
- @e2e exclude covered by tests/Unit/Controller/FormBindingAdminControllerTest.php::testABindingWithAllowedOriginsGetsAnEmbedSnippet (the snippet and its origins), tests/Unit/Service/Intake/PortalEmbedSnippetDescriptionTest.php::testOneOriginReadsAsASentence (the origin named beside it) (phpunit) and tests/form-binding-embed.spec.mjs 'posts the binding without bookkeeping keys and opens the dialog' (node); the e2e file has no test that opens the admin dialog

#### Scenario: A form with no allowed origins serves nobody
- **GIVEN** a portal form with an empty `allowedOrigins`
- **WHEN** any page frames it
- **THEN** the frame renders a message and no form
- **AND** the admin surface states that the form is not embeddable yet
- e2e: `tests/e2e/embedded-intake-form.spec.ts`
- @e2e exclude covered by PortalEmbedGuardTest::testAFormWithNoAllowedOriginsServesNobody (phpunit)

### Requirement: The origin list is the boundary, and it fails closed (REQ-EIF-002)

The frame route SHALL set `Content-Security-Policy: frame-ancestors` from
the allowed origins of the form being served, never a wildcard. A request
whose framing origin is not on that list SHALL be refused before any
schema is read, and SHALL render a plain message rather than a form.

#### Scenario: A disallowed origin gets no form
- **GIVEN** a form allowing `https://www.gemeente.nl` only
- **WHEN** a page on another origin frames it
- **THEN** the frame renders a message and no form field is present
- @e2e exclude covered by PortalEmbedControllerTest::testADisallowedOriginIsRefusedBeforeTheFormIsRead (phpunit)
- e2e: `tests/e2e/embedded-intake-form.spec.ts`

#### Scenario: The refusal reads no schema
- **GIVEN** the same disallowed origin
- **WHEN** the frame route runs
- **THEN** no schema is read and no contribution provider is consulted
- @e2e exclude Fail-closed ordering, observable only at the seam; covered by PHPUnit

### Requirement: A submission from an embed is an ordinary contribution create (REQ-EIF-003)

A submission from the frame SHALL go through the same anonymous
contribution create the portal's own form uses, with the same schema
validation, the same throttle and the same audit entry. It SHALL record
the origin it came from. The case app SHALL need no change for a
submission to arrive.

#### Scenario: A submission arrives as a case
- **GIVEN** a form embedded on an allowed origin and a case app declaring that intake
- **WHEN** a visitor submits it
- **THEN** a case is created through the contribution contract
- **AND** the submission records the origin it came from
- @e2e exclude covered by PortalEmbedControllerTest::testASubmissionRecordsTheOriginItCameFrom (phpunit)
- e2e: `tests/e2e/embedded-intake-form.spec.ts`

#### Scenario: Validation is the schema's, not the frame's
- **GIVEN** a form whose schema requires a postcode
- **WHEN** a visitor submits without one
- **THEN** the submission is refused with the schema's message and no case is created
- @e2e exclude covered by PortalEmbedControllerTest::testValidationIsTheSchemasNotTheFrames (phpunit)

#### Scenario: A burst from one origin is throttled
- **GIVEN** an embedded form under a burst of submissions from one origin
- **WHEN** the configured rate is passed
- **THEN** further submissions are refused and no case is created
- @e2e exclude Throttling per ADR-082; covered by PHPUnit

### Requirement: The visitor needs no account and gets something to come back with (REQ-EIF-004)

After a submission the frame SHALL show the case reference and a one-time
follow link. The frame SHALL NOT host a login. A portal that requires an
identified submission SHALL link the visitor to its own page instead of
authenticating inside the frame.

#### Scenario: A visitor submits without an account
- **GIVEN** an anonymous visitor on the municipality's website
- **WHEN** they complete the embedded form
- **THEN** they see the case reference and a follow link
- **AND** at no point are they asked to sign in
- e2e: `tests/e2e/embedded-intake-form.spec.ts`

#### Scenario: An identified intake redirects rather than logs in
@e2e exclude covered by tests/Unit/Controller/PortalEmbedControllerTest.php::testAnIdentifiedIntakeLinksToThePortalRatherThanLoggingIn (phpunit)
- **GIVEN** a form whose portal requires an identified submission
- **WHEN** a visitor opens the embed
- **THEN** the frame offers a link to the portal's own page and renders no login field
- @e2e exclude covered by PortalEmbedControllerTest::testAnIdentifiedIntakeLinksToThePortalRatherThanLoggingIn (phpunit)
- e2e: `tests/e2e/embedded-intake-form.spec.ts`

### Requirement: Nothing in the frame carries a session (REQ-EIF-005)

The frame route SHALL set no cookie and SHALL read none, and the form
inside it SHALL read no data belonging to a signed-in visitor. A visitor
signed in to the portal in another tab SHALL be anonymous inside the
frame.

#### Scenario: A signed-in visitor is anonymous in the frame
- **GIVEN** a visitor with an active portal session in another tab
- **WHEN** they open a page carrying the embed
- **THEN** the frame shows an empty form and no personal data
- e2e: `tests/e2e/embedded-intake-form.spec.ts`

#### Scenario: No cookie crosses the frame
- **GIVEN** a request to the frame route
- **WHEN** the response is inspected
- **THEN** it sets no cookie
- @e2e exclude Header assertion; covered by PHPUnit

### Requirement: Without an Origin header the Referer's origin is the framing origin (REQ-EIF-006)

A browser sends no `Origin` header on an iframe's document request. The frame route and the frame's submit SHALL take the framing origin from the `Origin` header when the request carries one, and otherwise from the origin (`scheme://host[:port]`) of its `Referer`. The same allowed-origins list SHALL judge either, before any schema is read. A request with neither header, or with a `Referer` that is not an absolute URL, SHALL be refused as a disallowed origin. An `Origin` header that is present SHALL decide on its own. A submission SHALL record the origin only, never the Referer's path or query.

#### Scenario: A frame on an allowed site renders the form
- **GIVEN** a form allowing `https://www.gemeente.nl`
- **WHEN** a page at `https://www.gemeente.nl/loket/verhuizen` frames it and the browser sends a Referer and no Origin
- **THEN** the frame renders the form's fields
- @e2e tests/e2e/embedded-intake-form.spec.ts ("the frame actually renders the form, not just a div for it")

#### Scenario: A frame on another site shows no field
- **GIVEN** the same form
- **WHEN** a page on `https://www.elders.nl` frames it, without Origin
- **THEN** the visitor sees no form field, and no schema is read
- **AND** the refusal answer is a message, not the form, and keeps the form's own `frame-ancestors`, so a browser on that other site may show the frame blank (decided 28 Nov 2026: a refusal framable by any site adds clickjacking surface for no gain)
- @e2e tests/e2e/embedded-intake-form.spec.ts ("a frame on a page of another origin gets words, judged by its Referer"; "a page on the allowed origin frames the form in a real browser, and a page elsewhere gets no field")

#### Scenario: No Origin and no Referer serves nobody
- **GIVEN** the same form
- **WHEN** the frame route is requested with neither header
- **THEN** the frame renders a message and no form
- @e2e tests/e2e/embedded-intake-form.spec.ts ("without Origin or Referer the frame serves nobody"); also `PortalEmbedControllerTest::testAFrameWithNeitherOriginNorRefererServesNobody`

#### Scenario: An Origin header wins over the Referer
- **GIVEN** the same form
- **WHEN** a request carries `Origin: https://www.elders.nl` and a Referer on `https://www.gemeente.nl`
- **THEN** the request is refused
- @e2e tests/e2e/embedded-intake-form.spec.ts ("an Origin header that is sent wins over an allowed Referer"); also `PortalEmbedControllerTest::testAnOriginHeaderWinsOverTheReferer`

#### Scenario: A submission records the origin, not the page
- **GIVEN** the same form
- **WHEN** a submission arrives without Origin from a page at `https://www.gemeente.nl/loket/verhuizen?bsn=1`
- **THEN** the case records origin `https://www.gemeente.nl`
- @e2e tests/e2e/embedded-intake-form.spec.ts ("a submission without Origin records the Referer origin, not the page"); also `PortalEmbedControllerTest::testASubmissionWithoutOriginRecordsTheReferersOriginOnly`
