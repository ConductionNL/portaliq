# Design: scope-by-the-session-company

## D1. Where the value comes from

The bearer is resolved once per request in `BearerSessionResolver::resolveFromBearer()`, which validates the signature, the jti, the portal and the trust floor and returns the subject with its signed `kvk` ('' unless eight digits, `SessionClaims::kvk()`).

- Actions: `PortalObjectReader::resolveScopeValue()` already receives that subject; `session.kvk` reads `subject['kvk']` there.
- Reads: `readCollection()` and its ~95 callers pass only the subject reference, audience and tenant. Rather than threading a new parameter through every caller, the resolver records the admitted subject's KVK number in a request-scoped holder, `VerifiedSessionClaims`, keyed by the subject reference. It keeps them in static storage, which PHP holds for one request only, so neither the resolver nor the reader takes a new constructor dependency (hydra gate 122). The reader asks the holder for the KVK number of the subject reference it is reading for. A reference the holder never saw (a background job, a notification run, a reader called for another subject) answers nothing, so the read fails closed.

## D2. The address

`session.kvk` parses like any `appId.claimName` address, so manifests, normalisers and the reserved-claim rule keep working unchanged. The reader checks for the `session` prefix before it looks at the account: a `session.*` address never reads `portalAccount.claims`. Only `kvk` is defined; any other `session.*` name resolves to null.

## D3. The assertion

`PortalJwtService::assertion()` names the extra claim after the bare claim name, so a forward of an action declaring `session.kvk` carries `kvk`. The frozen nine claims and the optional `branch` stay as they are (REQ "Frozen assertion wire format").
