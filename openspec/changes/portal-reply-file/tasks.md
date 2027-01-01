# Tasks: portal-reply-file

- [x] **T1**: the conversation's `askForm` names `attachmentIds` with the label "Bestand toevoegen" / "Add a file"
  - Files: lib/Settings/sites/mijn-commonground.json
  - Test: `node --test tests/portal-reply-file.spec.mjs`
- [ ] **T2**: Signed-in render check at 1440 (nl, en) and 390, once pipelinq#5718 is merged
  (31 Dec 2026, local stack: the ticket waiting on Sanne shows no reply form; pipelinq on this stack is a build of 20 Dec 2026, older than pipelinq#5568 (24 Dec) and #5718 (26 Dec), so the file field cannot be rendered here.)
