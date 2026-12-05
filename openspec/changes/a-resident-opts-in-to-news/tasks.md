# Tasks

- [x] 1. `NotificationChannels`: kind `news` for an `<app>.news` rule key, off until chosen; the settings answer and a save carry it (REQ-NAP-014)
  - PHPUnit `NewsNoticeKindTest`
- [x] 2. `NotificationDispatchJob`: a news rule is news whatever record it points at; subject "News from %1$s", body "%1$s has news for you in the portal. Read it: %2$s" (nl: "Nieuws van %1$s")
  - PHPUnit `NotificationDispatchJobTest::testNewsIsSentOnlyAfterTheResidentOptsIn`
- [x] 3. Inbox settings: a News row, unchecked by default, only when a contribution declares a news rule (`src/shared/newsChoice.js`)
  - `node --test tests/news-choice.spec.mjs` (in `check:specs`)
- [ ] 4. Live: Nextcloud 34 + PostgreSQL 16 with pipelinq declaring `pipelinq.news`: Wilma sees News off on Berichten, switches it on, a news message from pipelinq reaches her by e-mail; with it off, none
