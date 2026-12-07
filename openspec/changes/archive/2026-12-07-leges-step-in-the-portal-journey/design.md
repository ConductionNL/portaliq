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

## D5. Mounting the journey: an in-process proxy, the subject as owner

OpenRegister's journey-run API is a Nextcloud route that knows a Nextcloud
user or an anonymous token holder; a resident is neither. Portaliq already
saves a form's answers as a journey run by calling `JourneyRunService` in
process with the asserted owner `portal:<subjectRef>` (`FormRunDrafts`), and
OpenRegister's run service treats an asserted owner as signed in. The journey
page does the same for the whole run: `PortalJourneyRuns` resolves the service
by name (503 without OpenRegister) and every route reads the subject from the
bearer (401 without one). The journey itself is read through `resolve()`, so
OpenRegister keeps deciding whether it is published and who may run it.
Anonymous runs are not proxied: the page lives in the signed-in area.

## D6. CnJourney runs in a bundle of its own

`CnJourney` renders with @nextcloud/vue. As a lazy chunk of the site it
measured 1.28 MiB, and one module alone (@nextcloud/vue's l10n chunk, 504 KiB)
is larger than the site's 433 KiB asset limit, so no split fits the budget.
Like the editor, the journey is its own bundle (`portaliq-journey`, own Vue,
own chunk prefix and runtime global), loaded with a script tag only when a
resident opens a journey page; the visitor's entry and chunks do not change.
The site's page (`JourneyPage.vue`, kind `journey`, `page.journey` names the
journey) reads the journey through the proxy and mounts the bundle in place.

Two things must share `CnJourney`'s module copies, so they live in the bundle:
the run store's transport (cnFetch's public transport: the portal bearer to
the proxy, no Nextcloud request token) and the portal's `payment` renderer,
which the bundle registers again so it renders with the bundle's Vue (D2).
The renderer registry sits on `globalThis`, so the bundle's registration
replaces the site's for provider `shillinq`.

## D7. Only a bound journey runs, and its writes are stamped by the portal

Decision 7 Dec 2026 (coordinator for Ruben, option a of b-portaliq's question):
OpenRegister's run service takes the asserted owner but stamps nothing on the
written objects, and the forward the `payment` step uses reads the written row
under the collection's subject scope, so an unstamped write is invisible to
its own resident. `JourneyWriteStamps` closes that without an OpenRegister
change. It finds the published `portalFormBinding` whose `journeyRef` is the
journey (none: 404 on every route, nothing reached), and after a step commits
it re-saves every committed object of the binding's destination register and
schema with `destination.subjectField` = the bearer's subject and the values
`destination.fromAccount` reads from the resident's account
(`AccountStampedValues`, as the form submit does). The stamp is applied after
OpenRegister's answer, so nothing the browser sent can outlast it.

A step that writes one object is saved as the subject's draft before it is
answered when the run has no draft yet: OpenRegister commits a draftless
write as the session user and refuses it for a resident (403, seen live),
while a draft the subject saved leaves draft under its owner. A step with
several or repeating writes is answered as asked (a draft is one object).
