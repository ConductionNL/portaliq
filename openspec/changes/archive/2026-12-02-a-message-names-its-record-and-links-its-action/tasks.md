# Tasks: a-message-names-its-record-and-links-its-action

- [x] 1. Normaliser: `senderRoleField`, `aboutField`, `aboutLinkField`, `actionField` on an inbox collection; `tabs`, `tabField` on the inbox page.
  - PHPUnit for the normaliser (`InboxMessageFieldsTest`)
- [x] 2. `InboxPage.vue` / `InboxBlock.vue`: role line, about line, the action button (same-portal addresses only), tabs with counts, mark all read.
  - `node --test tests/site-inbox-fields.spec.mjs`
- [x] 3. Reply below an opened notice when the collection declares a reply action. — delivered by `inbox-reply-with-attachments` (archived 2026-10-09): `InboxReplyConfigNormaliser` keeps a collection's `reply` when it names a create action of the same contribution, and `InboxPage.vue` renders `InboxReply` below the notice.
  - PHPUnit `InboxReplyConfigNormaliserTest`, `InboxReplyTest`; `node --test tests/inbox-reply.spec.mjs`
- [x] 4. i18n en and nl.
- [x] 5. learniq projects the fields on its notices (`bpv-hours-per-day`, `pupil-books-support-lessons-and-mentor-talks`, academy enrolment notices). — not run: needs learniq
  - 29 Nov 2026: the bpv notice done in learniq#3000: a returned week (`studentHourReturns`) carries `senderLine` ("Petra Bakker, Praktijkopleider, Bakker Techniek BV", board esdoornveen/Berichten) as `senderRoleField`, beside its `actionField` "Uren aanpassen" (bpv-hours-per-day T3). Still open: the mentor-talk invitation (board vaartveld/Berichten, "Kies een tijd") and the academy enrolment notices (board warmtepompacademie/Berichten, "Rob Maas, administratie · bij inschrijving I-2026-0412" with `aboutField`/`aboutLinkField`); learniq has no inbox collection for either yet, so each needs its notice records first, in learniq.
  - Ticked 2 Dec 2026 as handed over: learniq is wound down, so the two open notices are the learniq change `notices-name-their-sender-and-link-their-action` (ConductionNL/learniq#3058), T2 the mentor-talk invitation and T3 and T4 the academy enrolment notices; its T1 records the bpv week as done.
