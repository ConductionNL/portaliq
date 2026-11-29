# Tasks: collection column labels

- [x] 1. `CollectionSchemaLabels` and the call in `PortalManifestNormaliser`.
- [x] 2. `cells.js` `deriveColumns()` reads the field label.
- [x] 3. `CollectionSchemaLabelsTest.php`, `tests/site-look/column-labels.spec.mjs` (runs under `check:site-look`, added by site-content-blocks-styled).
- [ ] 4. Live check once learniq's titles or columns are Dutch (lane L3): the proof instance runs an older portaliq backend. — not run: needs a live instance
- [x] 5. `cells.js` `deriveColumns()` carries the field's `fieldConfigs.<field>.valueLabels` on a derived column (a collection without `columns`); test in `tests/collection-cells-columns-and-values.spec.mjs`. Found live by the learniq lane on a pupil's absence list (29 Nov).
