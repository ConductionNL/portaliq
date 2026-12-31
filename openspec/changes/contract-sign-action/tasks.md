# Tasks: contract-sign-action

- [x] 1.1 portaliq: `ActionClientRole`, an action's `clientRole` read from the person's own account (REQ-CSA-001), with unit tests.
- [x] 1.2 portaliq: the row-scoped forward refuses an action whose client role the person lacks, before the row read; fail closed without a checker.
- [x] 1.3 portaliq: the non-row action route never forwards an action with `clientRole`.
- [x] 2.1 pipelinq: the contract's refusal fields (`refusedAt`, `refusedName`, `refusalReason`) with a salesContract version bump.
- [x] 2.2 pipelinq: `signContract` and `refuseContract` endpoint row actions on `clientContracts`, `clientRole: administrator`, offered while the contract waits for signature.
- [x] 2.3 pipelinq: the receiver checks the client owner again, records the signature or the refusal, with unit tests for every refusal.
- [x] 3.0 portaliq: a `detailAction` card may offer a second action (REQ-CSA-003), for "Liever niet tekenen? Weiger met deze reden".
- [x] 3.1 portaliq: the "Ondertekenen" block on the Mijn Conduction contract page, Dutch and English, with the organisation line (the card comes from pipelinq's `detailAction` under the "Het contract" block; `tests/mijn-conduction-contract-sign-block.spec.mjs` pins the page blocks).
- [x] 3.2 Render the page signed in at 1440 and 390 and compare it with the boards (pixel/portal-boards-conduction/2026-12-30-PtContractSign; the differences found are listed there).
