# Proposal: details-from-linked-record

## Why

Board kvk/PtCompany draws Mijn gegevens as the company's own record: a muted line above the title
("Handelsregister · bijgewerkt vandaag, 09.14 uur"), the trade name as the title, a sentence, the
organisation button, two buttons, and two columns of square cards (Onderneming, Vestiging with a
pending branch, Activiteiten with SBI codes, Eigenaar en bevoegdheid; Contactgegevens, Andere
registers, Wat je hier niet wijzigt, Wie gebruikt deze gegevens). The live page says "Bij deze
manier van inloggen kan het portaal geen geregistreerde gegevens tonen": the registered-details
source answers only DigiD/eIDAS (BSN) and eHerkenning (KvK number) accounts, and a company account
a clerk created for its register object (`accounts/for-object`, claims `objectRegister`,
`objectSchema`, `objectId`) has neither. compdiff flags 9 high / 2 medium.

## What changes

- The registered-details answer for an account without a registration identifier that is linked
  to a register object is `{available: true, kind: record, record}`: that object's data (its own,
  read with the account's claims, never from the request) with `_updated`.
- A portal key `detailsRecord` (register 0.184.0, portal 0.76.0) lays the record out: `meta`,
  `title`, `intro`, `organisation` (the overview's `greetingOrganisation` button), `actions`, and
  `main` / `aside` lists of sections (rows, a list with code and badge, people with a mark, a
  notice, notes, a note, a link, a tinted tone). Texts carry `{path}` placeholders with `|date`,
  `|moment`, `|lower` and `|initials`, and per-language maps. Empty rows and sections are left out.
  PortalShell passes it as plain data.
- Without `detailsRecord`, or for a BSN or KvK-number account, My details is as it was.

## Impact

portaliq only: LinkedRecord, PortalRegisteredDetailsService, PortalShell, the register,
RegisteredDetailsPage (a branch), recordDetails.js, site-theme.css under `.pq-record-details`.
The kvk example site sets `detailsRecord`; the kvk demo seed writes the board's fields on Bakkerij
De Gouden Korst's company record (workspace-demo, separate PR).

Also, under the opt-in account ground (account-ground), an outlined (secondary) button in the own
area keeps the card colour instead of the grey ground showing through, as boards kvk/PtHome and
PtCompany draw it. Sets without the ground are untouched (style query).
