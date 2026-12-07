# Tasks: a-date-question-may-fill-a-range

- [x] 1 `DateRangeKeys` keeps `rangeEnd` and `openEndWhen` on a `dateChoices` field and drops them where they do not fit.
  - PHPUnit `tests/Unit/Contribution/DateRangeKeysTest.php`
- [x] 2 The site asks the range in one question ("Meerdere dagen"), sends a one-day answer as its own end unless the end stays open, shows the end's errors on the question and reads both days in the review.
  - `node --test tests/date-range-answer.spec.mjs`
- [x] 3 Every scenario carries a reason-bearing `@e2e exclude` naming the test that covers it; learniq's absence form is the live check (learniq `trainer-reads-whose-week-it-is` T5).
