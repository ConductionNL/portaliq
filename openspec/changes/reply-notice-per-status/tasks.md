# Tasks: reply-notice-per-status

- [ ] 1.1 `PortalBlockLayoutHistory::conversation()` keeps `askNotices` (status => `{text, texts?}`, at most twelve, plain text).
- [ ] 1.2 `applyMessages` (src/site/lib/blockLayout.js) resolves each notice to the page language.
- [ ] 1.3 The messages block draws the notice for the open record's `status` above the reply form (src/site/components/mijn/caseMessages.js and its component).
- [ ] 1.4 mijn-commonground's ticket page sets `askNotices.awaiting_customer` in Dutch and English.
- [ ] 1.5 Node spec (tests/reply-notice-per-status.spec.mjs) and PortalBlockLayoutHistory PHPUnit test, one test per scenario.
- [ ] 2.1 Render check signed in on mijn-commonground at 1440 (Dutch and English) and 390, next to board commonground/PtTicket.
