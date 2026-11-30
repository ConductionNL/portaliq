# Tasks: landing-form-posts-to-an-app-endpoint

- [x] **T1**: `FormSubmitActions::destinationOf()` keeps a destination `{endpoint, bodyKey?, fixed?}` when `endpoint` passes the A6 local-path rule (`PortalActionForwarder::isForwardable()`); a form with a file field and an endpoint destination is logged and not submittable (REQ-LFE-001).
  - Files: lib/Portal/FormSubmitActions.php
  - Test: PHPUnit `FormSubmitActionsTest` (endpoint kept; absolute URL, `//host` and scheme refused; file field refused)
- [x] **T2**: `ContributionController::writeAnonymous()` forwards an endpoint destination: whitelisted answers, `fixed` on top, wrapped under `bodyKey`; 2xx answers `{object: <endpoint body>}`, 400/409/422 relay the endpoint's field messages or its message (stackiq's intake answers a duplicate with 400 `{message}`), other statuses the existing refusal; portaliq's per-visitor rate limit runs first (REQ-LFE-001, REQ-LFE-002).
  - Files: lib/Controller/ContributionController.php
  - Test: PHPUnit `ContributionControllerEndpointFormTest` (body shape, fixed values win over answers, an undeclared field never reaches the endpoint, 422 and 503 relayed, 429 before any forward)
- [x] **T3**: `DestinationIntake::check()` raises no schema finding for a valid endpoint destination and keeps `destination-missing` for neither form; `LandingSubmissionDrain` and `IntakeQueueDrain` skip endpoint destinations (REQ-LFE-003).
  - Files: lib/Service/Intake/DestinationIntake.php, lib/Service/Intake/DestinationMapping.php, lib/Service/Intake/LandingSubmissionDrain.php, lib/Service/Intake/IntakeQueueDrain.php
  - Test: PHPUnit `DestinationIntakeTest`, `LandingSubmissionDrainTest`
- [x] **T4**: The Zuiddrecht site's `organisation-registration` form posts to `/index.php/apps/stackiq/api/intake/register` with `bodyKey: organisation` and `fixed: {registrationStatus: pending}` (REQ-LFE-001).
  - Files: lib/Settings/sites/zuiddrecht.json
  - Test: PHPUnit site-config test that the form validates
- [ ] **T5**: Live: a signed-out visitor registers an organisation on the Zuiddrecht site's Softwarecatalogus page; stackiq shows it pending in its review list; a second registration with the same KvK number gets the duplicate message (stackiq `tests/e2e/workflows/self-registration.spec.ts` with portaliq installed).
- [ ] **T6**: Archive with the specs synced (`openspec validate landing-form-posts-to-an-app-endpoint --strict` first).
