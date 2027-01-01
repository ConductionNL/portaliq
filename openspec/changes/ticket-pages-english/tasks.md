## Tasks

- [x] 1. The ticket page's conversation heading, reply field label and Details labels and priority words have an English form in mijn-conduction (tests/mijn-conduction-ticket-english.spec.mjs).
- [x] 2. A form words the action's own button and its submit button per language (`label`, `submitLabel`), and mijn-conduction words the reply buttons (tests/action-form.spec.mjs, PortalBlockLayoutFormTest).
- [x] 2b. The timeline event names come from pipelinq's `RequestConversation` in Dutch; split into ConductionNL/pipelinq#6249.
- [ ] 3. Render both pages signed in with `lang=en` at 1440 and 390 px.
  (31 Dec 2026, local stack, mijn-conduction `lang=en`: the tickets list is English at 1440 and 390 px; the ticket panel keeps "Tijdlijn" and "Ontvangen", words pipelinq supplies, and pipelinq on this stack is a build of 20 Dec 2026, older than pipelinq#5568 (24 Dec) and #5718 (26 Dec). Open until a current pipelinq is rendered.)
