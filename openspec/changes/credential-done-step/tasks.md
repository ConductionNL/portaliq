# Tasks: credential-done-step

- [x] Row actions: `thenOpen: "record"` opens the row's record page after a 2xx answer, with a unit test in tests/
- [x] Notes: `fromRecord` notes in the main column, with `whenRecord`, and a unit test
- [x] Record log from an endpoint action (`credentialLog`), with a unit test
- [x] Configure the done step in `lib/Settings/sites/mijn-commonground.json`: record head, confirmed note, what happens next, buttons, log, good to know (portaliq#5383)
- [x] Configure the same in `lib/Settings/sites/mijn-conduction.json` with its own wording (portaliq#5235)
- [x] Record page: the list's `fromRecord` notes stay on an open record in a notes-only slot (`tests/record-notes-slot.spec.mjs`)
- [ ] `npm run check:specs`, eslint on touched files, and a signed-in render at 1440 and 390 compared with the boards
