# Tasks: reply-help-names-record-field

- [x] 1.1 `helpForRecord` / `askFormFor` (src/site/components/mijn/caseMessages.js) fill `{field}` from the open record, else `fallbackHelp`, else no help line.
- [x] 1.2 `askBlockOf` / `askBlockForRow` take the open record; ContributionPage passes it.
- [x] 1.3 `actionFormIn` keeps `fallbackHelp` in the page language; `PortalBlockLayoutForm` keeps `fallbackHelp` / `fallbackHelps`.
- [x] 1.4 tests/case-messages.spec.mjs and PortalBlockLayoutFormTest.
- [ ] 2.1 mijn-commonground reply form names `{handlerName}` (after portaliq#4976), rendered signed in next to the board.
