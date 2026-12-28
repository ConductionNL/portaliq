# Proposal: contract-sign-action

Tracking: ConductionNL/portaliq#5254. Board: conduction/PtContractSign (and its Phone board).

## Why

A Mijn Conduction customer reads a contract on its page (portaliq#5253) but cannot agree to it there. Signing still means printing and mailing. Only someone who looks after the portal for their organisation may sign for it, so the portal needs a rule for who may invoke such an action.

## What changes

- portaliq: an action may declare `clientRole: "administrator"`. The row-scoped forward then refuses with 403, before it reads the row, unless the signed-in person's own portal account holds that role in its client organisation. The role is read from the account, never from the request. An unknown role holds for nobody. The non-row action route never forwards such an action, because it proves no role.
- pipelinq: two endpoint row actions on `clientContracts`, `signContract` (the confirmation "Ik heb dit document gelezen en ik onderteken het" and the name) and `refuseContract` (a reason), both with `clientRole: administrator` and `scopeClaim: clientId`. Pipelinq's receiver checks again that the contract is the client's, writes the signature (name and date) on the contract's signer list or the refusal with its reason, and returns 404, 409 or 422 on a refusal. The contract schema gets the refusal fields with a version bump.
- portaliq site configuration: the "Ondertekenen" block on the Mijn Conduction contract page, with the line naming the organisation the customer signs for, in Dutch and English.

## Out of scope

- A qualified electronic signature. This records an agreement in the portal, as the quote acceptance does.
- Hiding the actions from members in the browser. The server refuses them; showing the form only to administrators is a follow-up.

## ADRs

ADR-109 (the portal runs the shared manifest runtime), ADR-017 (generic widgets), ADR-005 (security: authorisation decided on the server).
