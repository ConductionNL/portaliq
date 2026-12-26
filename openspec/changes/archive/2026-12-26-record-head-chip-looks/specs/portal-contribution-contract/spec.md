# Delta: portal-contribution-contract (record-head-chip-looks)

## ADDED Requirements

### Requirement: a record head chip may take its look from the portal's tokens

Each chip over the title of an open record MUST carry its field and its stored value beside its
words. Its mark colour and words colour MUST follow the portal's tokens for its value
(`--nldesign-website-record-badge-<value>-color`, falling back to the tickets table's
`--nldesign-website-table-badge-<value>-color`, and `-<value>-text-color`), and its pill, type and
mark MUST follow the portal's tokens for its field over the head-wide tokens. Field and value MUST
be reduced to lower-case letters, digits and dashes before they name a token. A portal that sets
none of these tokens MUST see its chips as before.

#### Scenario: the ticket head on Mijn Conduction draws its chips as the board does
@e2e exclude covered by tests/record-head-chips.spec.mjs (node) and the signed-in render in the PR: the look is the portal's tokens applied to a pure function of the head and the record.
- GIVEN mijn-conduction's `clientRequests` head shows status, priority and category as chips and the portal sets the record-badge tokens
- WHEN a client opens ticket T-2026-0871, waiting for the client, priority high, app OpenCatalogi
- THEN "Wacht op jou" reads with an orange hexagon and no pill
- AND "P2" reads in an outlined mono pill with an orange hexagon
- AND "OpenCatalogi" reads in the same pill without a mark

#### Scenario: a portal without record-badge tokens keeps its chips
@e2e exclude covered by tests/record-head-chips.spec.mjs (node): with no tokens set the custom properties fall back to the chip's earlier look.
- GIVEN a portal whose tokens name no `--nldesign-website-record-badge-*`
- WHEN a resident opens a case with a status chip
- THEN the chip reads as a filled tag without a mark, as before
