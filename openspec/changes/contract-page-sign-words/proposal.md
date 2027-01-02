# The contract page's head and facts are worded as board conduction/PtContractSign

## Why
The signed-in render for ConductionNL/portaliq#5794 showed the head with the contract status ("Lopend") while the contract waits for the customer, and "In het kort" with raw numbers and start and end as two rows.

## What changes
- The contract head shows the signature status first: "Wacht op je handtekening" ("Waiting for your signature") for an awaiting contract, "Getekend" and "Geweigerd" after.
- "In het kort" is the facts widget `nlOwnFacts` instead of a plain detail block: one "Looptijd" row (start, then end) and values that carry their units ("4 uur", "99,8 % per maand", "€ 1.250,00 per maand", "14 dagen"). The detail block stays for the signing card and omits the fields the facts now show.

## Not in this change
- The intro line's date to sign by: no field carries it yet.
- The English label of pipelinq's contract papers block (`PortalOrganisationPages::CONTRACT_PAPERS_BLOCK`): that is a change in ConductionNL/pipelinq.

Story: ConductionNL/portaliq#6210.
