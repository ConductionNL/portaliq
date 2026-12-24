# Tasks

- [x] 1.1 `PortalInboxEmptyState` (title, lede, mark, at most two in-site buttons, per language), carried by `PortalInboxSplitLayout`; PHPUnit
- [x] 1.2 `emptyState.js` + `InboxEmptyState.vue`, drawn by the inbox while empty; `tests/inbox-empty-state.spec.mjs`
- [x] 1.3 Register `inboxSplit.empty`, register 0.239.0 / portal 0.122.0
- [x] 1.4 mijn-conduction `inboxSplit.empty`
- [x] 2.1 A new-message route on mijn-conduction for "Stuur je eerste bericht": `/bericht` (nl, en), a `contactForm` on pipelinq `createRequest` filed under Support, so the message becomes a ticket that keeps its own conversation; the empty inbox leads with it as its primary button. `tests/inbox-empty-state.spec.mjs`; `tests/example-site.spec.mjs` now counts the empty inbox buttons as links
- [x] 2.2 "Wie leest je bericht" beside the empty inbox: `inboxSplit.empty.aside`, a public live site widget (`PortalNoteWidget` / `noteWidgetOf`), drawn by `InboxEmptyState.vue` beside the card (under it below 900 px); mijn-conduction places nlOwnPeople on its team. Register 0.240.0 / portal 0.123.0; PHPUnit and `tests/inbox-empty-state.spec.mjs`
