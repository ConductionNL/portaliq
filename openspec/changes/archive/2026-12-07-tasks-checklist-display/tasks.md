# Tasks

- [x] T1 blockLayout.js and PortalBlockLayout.php keep `display: 'checklist'` and `doneWhen` on a tasks block only; rowIsDone
- [x] T2 TasksBlock draws the checklist (square box, tick, struck-through done title, line with link), tokens with board fallbacks
- [x] T3 register 0.195.0, portal 0.85.0: display enum `checklist`, `doneWhen`
- [x] T4 mijn-kvk: case page tasks block `display: 'checklist'`
- [x] T5 tests: block-layout.spec.mjs, PortalBlockLayoutTest, PortaliqRegisterConfigTest, site-look/record-cards-finished-case.spec.mjs
- [x] T6 kvk set: checklist done colour #1e6b34 (thematiq), measure kvk-PtStatus (lane KPS)
  Live 7 Dec 2026 (NC34 + PG16, OpenRegister main, portaliq/dossiq/thematiq development, kvk set, mijn-kvk site, HR-2026-0412 as Fenna at 1440, one open and one answered request): against board kvk/PtStatus .k-todo every measure matches after the kvk checklist tokens (thematiq) and the six new reads here: rows 12 apart on the #efefef divider, text 15/1.5; box 22, 2 under the row top, 2px #757575 edge; done box #1e6b34 with a white tick; title 15/500, struck through in #757575 when done; line 15/300, 2 under the title, link 500; text starts 38 from the box (board 24 + 14). mijn-kvk sets `doneWhen: {field: state, in: [answered]}` so an answered request reads ticked.
