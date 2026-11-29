# Tasks: site-messages-per-record

- [x] **T1**: `MessageContactsKeys` (collection key `contacts`, provider answer shape), called from `CollectionConfigNormaliser`
  - PHPUnit `MessageContactsKeysTest` (through the real `PortalManifestNormaliser`)
- [x] **T2**: `MessageContactReader` (`contactsFor`, `contactFor` proven through the scoped reader); `GET /api/messages/contacts`; `POST /api/messages/threads` with `recordRef`, `title`, `body`; `createContactThread` on the messaging leaf; `summary` on the thread list; messageThread 0.2.0, register 0.68.0
  - PHPUnit `MessageContactReaderTest` (7: per-row contacts, trust, proof, refusal, stored contact, 400s, summary), `InAppMessagingLeafTest` (2 new)
- [x] **T3**: the site: `messaging()` on the portal API; `conversations.js`; `MessagesPage.vue` with tabs, cards, reply and the form
  - node `tests/site-messages-per-record.spec.mjs` (`check:site-messages-per-record`, in `check:specs`); `tests/site-inbox-pages.spec.mjs` updated (cards instead of action rows; a thread opens on its button)
- [x] **T4**: live check next to the Wilgenboom and Vaartveld `Berichten` boards, once learniq declares `contacts` (learniq `portal-message-contacts`)
  - Live 28 Nov 2026, twice (sandbox NC 34.0.6 + PostgreSQL 16, OpenRegister main dc43417a, portaliq development 9097bc1, learniq development with portal-message-contacts; po and vo sets; the guardian through a stub DigiD broker). `GET /api/messages/contacts` answers the guardian Meester Daan for Vera and Juf Esra for Sami, and the vo pupil her enrolment's teachers, mentor first, with Dutch `composeLabel`/`composeHint`. `POST /api/messages/threads` with `recordRef` stores the thread for both, it lists in the resident's own threads and in the teacher's `/api/staff/messages/threads`, and a staffRef that is not a contact is refused with 403. On both sites the Gesprekken page shows the card ("over Vera" on Wilgenboom, tabs per child) and the compose form. Seen: on Wilgenboom the parent's Gesprekken menu item is missing on the account page right after sign-in and appears when the overview is opened again. Recorded in learniq#2866.
- [ ] **T5** (follow-up): a staff screen for these threads (today staff reply through `/api/staff/messages/*` only) — not run: follow-up, needs a staff screen design
- [x] **T6**: `openspec validate site-messages-per-record --strict`
