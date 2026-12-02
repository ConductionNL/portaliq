# Tasks: staff-screen-for-record-messages

- [ ] **T1**: the board: a staff "Gesprekken" screen drawn on identity.conduction.nl/screens next to the school `Berichten` boards; decide where it lives (portaliq app page or a widget for learniq's staff dashboard)
- [ ] **T2**: the spec delta from the board (`specs/`), with a scenario per state (list, opened thread with reply, empty, not found)
- [ ] **T3**: the screen: the staff member's record threads with record, who wrote, when, subject, preview and unread count; opening shows the messages and a labelled reply form and marks the thread read, over the existing `/api/staff/messages/*` endpoints
  - node spec for the view's logic; Playwright for the screen
- [ ] **T4**: live check next to the board, with learniq declaring `contacts`
- [ ] **T5**: `openspec validate staff-screen-for-record-messages --strict`
