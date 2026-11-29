# Tasks: a-task-on-its-own-weekdays

- [x] **T1**: `lib/Contribution/TaskTodayKeys.php`: a tasks block keeps `today: {weekdays, doneDates}` only when both name a field its collection projects; `ListBlockNormaliser::tasksBlock` adds it. `TaskTitleTemplate` accepts a sentence without places. PHPUnit `TaskTodayKeysTest`, `TaskTitleTemplateTest`.
- [x] **T2**: `src/site/components/mijn/rows.js` `taskRows()` leaves out a row that is not a task today (`isTaskToday()`), with `TasksBlock.vue` passing its `today`; node test `tests/task-on-its-own-weekdays.spec.mjs`.
- [x] **T1b**: `today` may also name `from` and `until`, the row's own period (a placement that has ended asks for no hours); PHPUnit `TaskTodayKeysTest`, node test `tests/task-on-its-own-weekdays.spec.mjs`.
- [x] **T3**: Live check next to esdoornveen/MijnOverzicht once learniq declares the block (learniq `bpv-hours-per-day` T4).
  - Live 29 Nov 2026 (Sunday) on a sandbox: Nextcloud 34.0.6 on MariaDB, OpenRegister main, portaliq and learniq development (learniq#2952 declares the block), mbo set loaded. learniq `tests/e2e/portal-design/esdoornveen.spec.ts` "today's hours on his overview" (learniq#2963) passed. That test sets Milan's placement for each step and puts it back afterwards:
    - workdays without today: no "Je uren van vandaag zijn nog niet geschreven";
    - today as a workday: the line, "Bakker Techniek BV" and "Uren van vandaag schrijven";
    - today in `hourDayDates`: the line is gone.
  - The whole esdoornveen spec: 24 passed, 6 skipped, 0 failed.
