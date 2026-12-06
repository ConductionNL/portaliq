# Tasks: details-from-linked-record

- [x] **T1**: LinkedRecord + registered-details answer `kind: record` for a linked account without an identifier — PHPUnit `LinkedRecordTest`
- [x] **T2**: Register and shell: `detailsRecord` on portal (0.184.0 / 0.76.0), projected as plain data — PHPUnit `PortalShellTest`, `PortaliqRegisterConfigTest`
- [x] **T3**: recordDetails.js + RegisteredDetailsPage record branch — node `tests/details-from-linked-record.spec.mjs`
- [x] **T4**: Styles under `.pq-record-details` / `.pq-record-card`, tokens only (board kvk/PtCompany measures)
- [x] **T5**: kvk example site sets `detailsRecord`
- [x] **T6**: kvk seed writes the board's fields on the company record (workspace-demo); measured on kvk-PtCompany: live 6 Dec 2026 (live-3, NC 34 + PG 16, workspace-demo kvk seed.sh): Onderneming, Vestiging, Activiteiten, Eigenaar en bevoegdheid, Contactgegevens, Andere registers, Wat je hier niet wijzigt, Wie gebruikt deze gegevens all pair; 16 of 17 paired (the missing one is the header the board draws as a card), 3 -> 2 flagged after the notice ground fix; left: Werkzame personen reads "3" where the board writes "3 (jijzelf en 2 medewerkers)" (seed data), and the "Dat ben jij" pill line
