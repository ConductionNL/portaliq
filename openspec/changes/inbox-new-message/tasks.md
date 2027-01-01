# Tasks

## 1. Portal

- [x] 1.1 compose.js `endpointActionOf`, `missingField` (tests/inbox-new-message.spec.mjs); InboxPage `openFromAction`, `sendCompose` and the form.
- [x] 1.2 mijn-conduction `pageHeads.inbox.actions` "Nieuw bericht" (sendMessage).
- [x] 1.3 compose.js `fieldInvalid`; the form marks an empty field `aria-invalid` and describes it by the error line after a failed send, focuses the subject on open, and closes when a message opens (portaliq#5225).

## 2. Verification

- [ ] 2.1 Render signed in at 1440 and 390 next to the board, pipelinq#5568 merged on 25 Dec 2026.
  (31 Dec 2026, local stack: not rendered; pipelinq on this stack is a build of 20 Dec 2026, older than pipelinq#5568 (24 Dec) and #5718 (26 Dec), which brings the conversation start this needs.)
