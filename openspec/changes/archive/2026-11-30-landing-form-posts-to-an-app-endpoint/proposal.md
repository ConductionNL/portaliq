# Proposal: landing-form-posts-to-an-app-endpoint

## Why

stackiq lets anyone register an organisation for the software catalogue through the Zuiddrecht site's form "Uw organisatie aanmelden" (`lib/Settings/sites/zuiddrecht.json`, form `organisation-registration`, board SkPubliek). Today that form names the destination `stackiq/organization`, so the submit is an anonymous OpenRegister create, and stackiq's `organization` schema must keep `public` in its create rule for it to work. Anyone can then create organisations anonymously through the objects API, without stackiq's rate limit or duplicate check.

Decided 29 Nov 2026 23:40Z (coordinator, delegated by Ruben; FINISH-ORDER DECISIONS, stackiq REQ-CLR-019 option b): `organization` drops `public` create; the portal sign-up form posts to stackiq's intake endpoint `POST /index.php/apps/stackiq/api/intake/register` (rate limit, duplicate check, saves the registration as pending) through an endpoint destination. stackiq already saves the intake without RBAC (stackiq#2359). This change is the portaliq half.

REQ-FGV-002 says today that portaliq never reaches a JSON endpoint itself, only a destination schema whose app forwards it. An app's own intake route on this instance is not an external system: portaliq already forwards signed-in actions to declared instance-local endpoints (contract v2 A6, `PortalActionForwarder`). This change lets a landing-page form use that same forward, anonymously.

## What changes

- A landing-page form's `destination` MAY be `{endpoint, bodyKey?, fixed?}` instead of `{register, schema, fixed?}`. `endpoint` is an instance-local path (the A6 rule: starts with one `/`, no scheme); `bodyKey` optionally wraps the answers under one key (stackiq reads `organisation`).
- The anonymous submit of such a form whitelists the form's fields exactly as today, adds the `fixed` values, and forwards the body through `PortalActionForwarder` (instance loopback, POST, JSON, `http_errors: false`). The endpoint's status and body reach the visitor: 2xx is the success screen, 422 shows the endpoint's per-field messages where it gives them, 429 and the rest show the existing "try again later" refusal.
- portaliq counts the anonymous submit per visitor address with its own `PortalRateLimit` before it forwards (the loopback hides the visitor's address from the endpoint).
- The binding check (REQ-PIFO-007) has no schema to check for an endpoint destination; a destination with neither a register and schema nor a valid local endpoint stays a finding.
- The landing submission drain and the intake queue drain skip endpoint destinations (nothing was stored in portaliq).
- The Zuiddrecht site's `organisation-registration` form posts to stackiq's intake.

## Out of scope

- Dropping `public` from stackiq's `organization` create and `OrganisationCreateRuleTest` (stackiq, capability-rows-the-code-does-not-yet-meet Task 12 step 2, after this lands).
- File fields on an endpoint form (an endpoint destination with a file field is a finding).
- External endpoints: other hosts stay behind a destination schema whose app forwards them (integriq).
