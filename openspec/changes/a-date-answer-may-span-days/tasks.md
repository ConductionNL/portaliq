# Tasks: a-date-answer-may-span-days

- [ ] **T1**: `lib/Contribution/DateRangeKeys.php`: a `dateChoices` field keeps `rangeEnd` (another date field of the action) and `openEndLabel` (only with `rangeEnd`); `FieldWidgetNormaliser` applies and reconciles them. PHPUnit `DateRangeKeysTest`.
- [ ] **T2**: the site asks the two fields as one question: `ActionFields.vue` leaves the end field out where its start field is shown (`rangeEndsOf()` in `forms.js`), `SchemaField.vue` hands the end value to `DateChoices.vue`, which answers both. Node test `tests/date-answer-spans-days.spec.mjs`.
- [ ] **T3**: live check on the Wilgenboom absence form once learniq declares the keys (learniq `trainer-reads-whose-week-it-is` T3).
