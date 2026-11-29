# Proposal: submit-onto-a-closed-destination

## Why

Every portal submit reaches OpenRegister as an anonymous, unowned write. A destination that does not take an anonymous create, such as dossiq's case schema, can therefore never receive a portal form: its binding is refused at publish time (`destination-not-public`) and a submit would answer 403. Paying a fee on a filed case (buildiq `forms-fee-on-submit` T07), the Woo request that becomes a dossiq case (dossiq `woo-request-takes-over-from-opencatalogi` 6.1) and a portal-filed case that opens like a staff-created one (dossiq `a-portal-filed-case-opens-like-a-staff-created-one` 1.5) all need this.

The decision of 29 Nov 2026 (FINISH-ORDER DECISIONS, "portal submits onto a closed destination", option (a)) settles the design. OpenRegister adds an app principal for organisation writes, `ObjectService::runForOrganisationAsApp(appId, org, op)` (openregister#11435). Inside it a create is admitted only where the schema's own `create` rule names `app:<appId>`; the system scope is never entered. The destination app grants `app:portaliq` on its own schema (dossiq#7166). portaliq uses it only for bindings whose destination is closed to the public, and checks those bindings with the `portal-system` audience (decision of 28 Nov 2026, openregister#11406).

## What Changes

- A destination whose schema's `create` rule names `app:portaliq`, and does not admit `public`, is a closed destination.
- A submit onto a closed destination runs inside `runForOrganisationAsApp('portaliq', <the portal's organisation>, ...)`. It is still anonymous, unowned and under RBAC; who submitted reaches the object only through the mapping's server-set values, as before.
- When OpenRegister has no `runForOrganisationAsApp()`, or the portal's organisation does not resolve, a submit onto a closed destination writes nothing and answers 403 ("This form cannot be sent.").
- A binding onto a closed destination is checked with the `portal-system` audience, but only when OpenRegister can write that way. Otherwise it is checked as `public`, so a binding the portal could not send is never published.
- Every other destination keeps the anonymous write and the `public` check, unchanged.

## Not in this change

- OpenRegister's app principal (openregister#11435) and dossiq's grant (dossiq#7166).
- Any other verb than create: read, update and delete of the created object stay as the destination's rules say.
- The live walk of a portal form onto a dossiq case (task 3).
