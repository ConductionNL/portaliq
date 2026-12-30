## Why

A signed-in client on mijn.commonground.nu or mijn.conduction.nl sees an empty invoices page, empty
month bars and an empty "to sign" block, while the client's invoices exist. shillinq's own-record
collection `salesInvoices` is scoped by the visitor's `shillinq.customerMasterId` claim, but on these
portals the claims come from the client link, which writes only claims in the `pipelinq` namespace
(contactId, clientId, clientOrganisation, organisationName, clientSince). Nothing writes the shillinq
claim, so the collection reads nothing. Found while comparing the invoices page with board
commonground/PtInvoices (portaliq#5268).

The data already links the two: shillinq's CustomerMaster carries the pipelinq client in
`externalReference`.

## What Changes

- A portal's `clientLink` may declare `derivedClaims`: each entry names a claim namespace (`app`), a
  claim name, and the register, schema and field of the record whose field holds the linked client's
  id. At every link refresh the link writes that record's id as the claim, and clears it when there
  is no client, no such record, two such records, or the read fails.
- A derived entry never overwrites one of the link's own claims.
- mijn-commonground and mijn-conduction declare one entry: `shillinq.customerMasterId` from
  `CustomerMaster.externalReference`.
- The `portal` schema describes `clientLink.derivedClaims`; register version 0.278.0.

## Impact

- `lib/Service/Identity/ClientDerivedClaims.php` (new), `ClientContactLink`, `ClientLinkConfig`,
  `ClientLinkConfigReader`; the two client-portal site files; `portaliq_register.json`.
- No app name, register or schema in code: the mapping is configuration (ADR-022, procedures are
  configuration).
- The organisation switch (client-organisation-switch) rewrites the link's own claims; it refreshes
  through the same link at the next sign-in, so a derived claim follows at the latest then. Writing it
  at the switch itself is a follow-up.
