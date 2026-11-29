# Tasks: a-date-answer-may-span-days

- [x] **T1**: `lib/Contribution/DateRangeKeys.php`: a `dateChoices` field keeps `rangeEnd` (another date field of the action) and `openEndLabel` (only with `rangeEnd`); `FieldWidgetNormaliser` applies and reconciles them. PHPUnit `DateRangeKeysTest`.
- [x] **T2**: the site asks the two fields as one question: `ActionFields.vue` leaves the end field out where its start field is shown (`rangeEndsOf()` in `forms.js`), `SchemaField.vue` hands the end value to `DateChoices.vue`, which answers both. Node test `tests/date-answer-spans-days.spec.mjs`.
- [x] **T3**: live check on the Wilgenboom absence form once learniq declares the keys (learniq `trainer-reads-whose-week-it-is` T3).
  - Green live 29 Nov 2026 on a sandbox (NC 34, MariaDB, OR main, learniq with learniq#2964, this branch with #3053, po set): Fatima's form asks one "Wanneer?" with Vandaag, Morgen, "Tot mijn kind weer beter is" and "Een andere dag", and no separate last-day question; through "Een andere dag" the report is stored with `dateFrom` and `dateTo` 2026-10-01. learniq e2e `po-parent-flows.spec.ts` b0 passed.
