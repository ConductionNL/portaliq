# Tasks: site-block-notes-limit

- [x] 1.1 Raise `PortalBlockNotes::MAX` and the register schema's `blockNotes.maxItems` to 24; register 0.258.0, portal schema 0.141.0.
- [x] 1.2 Unit tests: `PortalBlockNotesTest` cuts above the new limit, `PortaliqRegisterConfigTest` pins the limit and the versions.
- [x] 1.3 `npm run check:site-schema-valid` passes for mijn-conduction.
