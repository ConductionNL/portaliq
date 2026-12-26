# Tasks

- [ ] 1. (logic done: `asideIn`, `asideFor`, and `withActionForm` puts the aside on the action; the column, drawn in `SchemaForm` which holds the answers, is open) `aside` (summary and next) on the action form: `src/site/lib/actionForm.js` keeps it to declared fields, `ActionBlock` renders the column (beside the steps at desktop width, under them on a phone)
- [x] 2. `PortalBlockLayoutForm` keeps `aside`; the register declares it
- [ ] 3. Configure `/aanvragen` (nl and en) in `lib/Settings/sites/mijn-conduction.json` as pipelinq `createRequest`, category Sales, with the board's three steps and the aside
- [ ] 4. Tests: `tests/action-form.spec.mjs` and `PortalBlockLayoutFormTest` for the aside; a Playwright test per scenario
- [ ] 5. Render at 1440 and 390 on the sandbox stack, compare with PtRequest, screenshots in the story's progress comment
