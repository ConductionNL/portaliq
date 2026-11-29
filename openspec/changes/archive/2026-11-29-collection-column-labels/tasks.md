# Tasks: collection column labels

- [x] 1. `CollectionSchemaLabels` and the call in `PortalManifestNormaliser`.
- [x] 2. `cells.js` `deriveColumns()` reads the field label.
- [x] 3. `CollectionSchemaLabelsTest.php`, `tests/site-look/column-labels.spec.mjs` (runs under `check:site-look`, added by site-content-blocks-styled).
- [x] 4. Live check once learniq's titles or columns are Dutch (lane L3): the proof instance runs an older portaliq backend.
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development (current backend), learniq example set vo, signed in as Fenna de Jong. No table reads a row key as words any more: Cijfers "Vak | Datum | Cijfer" (vaartveld/MijnLijst draws "Cijfers"), Afwezig melden "Van | Tot en met | Reden | Soort afwezigheid | Status | Besloten op | Gezien op | Acties", Inleveren "Opdracht | Inleveren voor". The board's grades per subject with an average and period tabs is not this change (student-portal-reads-like-the-boards).
- [x] 5. `cells.js` `deriveColumns()` carries the field's `fieldConfigs.<field>.valueLabels` on a derived column (a collection without `columns`); test in `tests/collection-cells-columns-and-values.spec.mjs`. Found live by the learniq lane on a pupil's absence list (29 Nov).
