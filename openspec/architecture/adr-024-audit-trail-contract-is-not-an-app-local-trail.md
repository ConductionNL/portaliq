# ADR-024: The audit-trail contract is not an app-local audit trail

**Status:** accepted
**Date:** 2026-11-30

- **Gate 23 rules:** 2
- **Sunset:** 2027-06-30

## Context

ADR-022 (org-wide, apps consume OpenRegister's abstractions) says an app writes its audit facts through OpenRegister's audit trail, never through an audit store of its own. Hydra gate 23 checks that by name: every `*AuditTrail*.php` file is a finding unless its code writes through `AuditTrailMapper` or `createAuditTrailEntry`.

Portaliq does that. `lib/Service/AuditTrailService.php` writes every fact through OpenRegister's `AuditTrailMapper` (its `TRAIL_MAPPER` constant), and the gate already prints it as compliant.

On 13 Nov 2026 the kernel refactor gave every service called from another component a contract under `lib/Kernel/Contracts/`, so callers depend on the interface instead of the class. `lib/Kernel/Contracts/AuditTrailServiceInterface.php` (gate 23 rules: 2) is the contract of that compliant service. An interface holds method signatures only, so it can never name the mapper in code, and the gate counts it as an app-local audit trail. It is not one: it stores nothing, and its one implementation is the OpenRegister consumer above.

## Decision

- `lib/Kernel/Contracts/AuditTrailServiceInterface.php` (gate 23 rules: 2) is excepted from gate 23 rule 2 (`consume-or-audit-trail-fleet-wide`) and from no other rule.
- The exception holds only while every implementation of the contract writes through OpenRegister's audit trail. A second implementation that keeps its own rows ends it.
- `lib/Service/AuditTrailService.php` itself gets no exception: it must keep passing rule 2 on its own code.

## Consequences

- Gate 23 no longer fails portaliq on a contract file, so changes waiting on a green gate 23 can be verified.
- The sunset date makes the exception come back up for review. The lasting fix is in the gate: treat a contract as compliant when the classes implementing it are. When the gate does that, this ADR is withdrawn.

## Alternatives considered

- Rename the contract so it no longer matches `*AuditTrail*`: it would hide the file from the gate instead of stating why it is fine, and break the naming rule that a contract is named after its service.
- Mention `AuditTrailMapper` in the interface's code: it would satisfy the check without meaning anything.
