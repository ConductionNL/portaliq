# Tasks: a-task-on-its-own-weekdays

- [x] **T1**: `lib/Contribution/TaskTodayKeys.php`: a tasks block keeps `today: {weekdays, doneDates}` only when both name a field its collection projects; `ListBlockNormaliser::tasksBlock` adds it. `TaskTitleTemplate` accepts a sentence without places. PHPUnit `TaskTodayKeysTest`, `TaskTitleTemplateTest`.
- [x] **T2**: `src/site/components/mijn/rows.js` `taskRows()` leaves out a row that is not a task today (`isTaskToday()`), with `TasksBlock.vue` passing its `today`; node test `tests/task-on-its-own-weekdays.spec.mjs`.
- [x] **T1b**: `today` may also name `from` and `until`, the row's own period (a placement that has ended asks for no hours); PHPUnit `TaskTodayKeysTest`, node test `tests/task-on-its-own-weekdays.spec.mjs`.
- [ ] **T3**: Live check next to esdoornveen/MijnOverzicht once learniq declares the block (learniq `bpv-hours-per-day` T4). — not run: needs a live instance with learniq's half
