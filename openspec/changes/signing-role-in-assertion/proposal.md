## Why

A client administrator's role is enforced by portaliq only. A receiver (pipelinq's contract sign and refuse
actions) cannot check it, so a valid assertion for a non-administrator contact is accepted if it ever reaches
the receiver by another route (ConductionNL/pipelinq#6287).

## What changes

The assertion for an action that declares `clientRole` carries one more optional claim, `clientRole`, holding
the role portaliq checked before forwarding. `clientRole` is reserved: no action may use it as its `scopeClaim`.

## Impact

`ScopeClaims`, `PortalJwtService::createAssertion()`, `SubjectAssertionIssuer`, `PortalActionForwarder`.
