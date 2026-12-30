## ADDED Requirements

### Requirement: The client link derives claims in other apps' namespaces (REQ-CLD-001)

A portal's `clientLink` MAY declare `derivedClaims`, a list of entries with `app`, `claim`, `register`,
`schema` and `field`. When the link refreshes an account's client claims, it MUST also write, for each
entry, the id of the one record in `register`/`schema` whose `field` equals the linked client's id, as
`claim` in the namespace `app`. It MUST write null, which removes the claim, when the account links to
no client, when no record or more than one record carries the client, or when the read fails. An
entry naming one of the link's own claims in the link's own namespace MUST be ignored, and a malformed
entry MUST be left out.

#### Scenario: A client's debtor becomes a claim
- GIVEN the portal mijn-commonground whose client link derives `shillinq.customerMasterId` from
  `CustomerMaster.externalReference`
- AND an account whose verified address is a pipelinq contact of client Zuiddrecht
- AND one CustomerMaster whose `externalReference` is Zuiddrecht's client id
- WHEN the account signs in
- THEN the account carries `shillinq.customerMasterId` with that CustomerMaster's id
- AND the invoices page lists Zuiddrecht's sent invoices

#### Scenario: No link, no derived claim
- GIVEN an account that carried `shillinq.customerMasterId` from an earlier link
- WHEN it signs in and no contact carries its address
- THEN `shillinq.customerMasterId` is removed and the account's other shillinq claims stay

#### Scenario: Two records carry the client
- GIVEN two CustomerMaster records with the same `externalReference`
- WHEN the account signs in
- THEN no `shillinq.customerMasterId` is written, so one client never reads another's invoices

#### Scenario: A derived entry cannot replace the link's own claim
- GIVEN a derived entry naming `pipelinq.clientId`
- WHEN the account signs in
- THEN the entry is ignored and `pipelinq.clientId` is the contact's client
