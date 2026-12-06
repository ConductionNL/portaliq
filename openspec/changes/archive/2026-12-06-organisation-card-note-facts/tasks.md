# Tasks: organisation-card-note-facts

- [x] **T1**: organisationCardFor fills the note's placeholders from the facts — node `tests/organisation-card.spec.mjs`
- [x] **T2**: mijn-kvk note "Ingeschreven op {registeredOn|date}"
- [x] **T3**: kvk seed claim `registeredOn` (workspace-demo #181); measured on kvk-PtHome
  - Measured 6 Dec 2026 (live-3, NC 34 + PG 16, workspace-demo main seed with the `registeredOn` claim): 'Je organisatie' ends with 'Ingeschreven op 3 december 2026'; the card has 0 flags on kvk-PtHome (was a structure flag for the missing deadline line).
