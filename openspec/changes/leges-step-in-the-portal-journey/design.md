# Design: leges-step-in-the-portal-journey

## D1. Reuse the row-action forward, add no route

The decision (b) asks portaliq to proxy "through its existing forward
assertion". The row-action forward is exactly that: it resolves the subject
from the bearer, finds the endpoint row action (own or attached, REQ-WJE-004),
checks `minTrust` and that the endpoint is instance-local, reads the row under
the subject's scope (so a resident cannot ask for the fee of someone else's
application), audits, and forwards with the signed assertion. A dedicated
`/portal/api/journey/payment-step` route would repeat every one of those
checks. The step names its row action with `action` (default
`journeyPaymentStep`) and may name `collection` when several collections sit on
the subject's schema.

## D2. The renderer is a component of the site bundle

The registry lives on the page global. A component is right here because the
journey that renders it will be mounted by the same (site) bundle and the same
Vue copy; shillinq's mount pair is for journeys in other bundles. Shillinq's
every-page init script does not run on the public portal page, so there is no
race between the two registrations there; if it ever did, the portal's
registration must win, so the site registers after its own imports run.

## D3. Fail closed

The renderer emits an outcome only when the forward answered 2xx with one of
the four outcomes. A 401/403/404/409/502/504, a network failure or an unknown
outcome shows "could not be looked up" with a retry, and the journey stays on
the step. `blocked` keeps the resident on the step with "check again".

## D4. Words

The site's form words are Dutch constants in a words module, as the intake
form's are (`draftWords.js`); this renderer follows them.
