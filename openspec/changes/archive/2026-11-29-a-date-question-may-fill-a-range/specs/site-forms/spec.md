## ADDED Requirements

### Requirement: A date question may fill a range (REQ-SDR-001)

A `dateChoices` field MAY name a second date field of the same action as `rangeEnd`, and MAY name `openEndWhen` with a `field` and its `values`. The server MUST keep `rangeEnd` only when it is a field name other than the field itself, among the action's `fields`, with a date input on both fields, and MUST keep `openEndWhen` only with a field among the action's `fields` and at least one value. The site MUST NOT draw the end field on its own: the start field's question MUST offer, after its named days and "Een andere dag", a card "Meerdere dagen" that asks the first and the last day. A one-day answer MUST send its day as the end as well, unless the field `openEndWhen` names holds one of its values, when the end MUST be left out. An error of the end field MUST show on the question, a last day before the first day MUST be refused there, and the review MUST read the first day and, when it is another day, "tot en met" the last day.

#### Scenario: Sami is at the dentist today
- **GIVEN** the guardian's absence form asks "Wanneer?" with `rangeEnd: dateTo` and `openEndWhen` on `reasonKind` `illness`
- **WHEN** his mother picks "Vandaag" on Monday 5 October 2026 and the kind "Dokter of tandarts"
- **THEN** the form sends `dateFrom` and `dateTo` both `2026-10-05`
- @e2e exclude pure function, covered by `node --test tests/date-range-answer.spec.mjs` ("a one-day answer sends the same day as its end")

#### Scenario: Sami is ill and not better yet
- **GIVEN** the same form
- **WHEN** his mother picks "Vandaag" and the kind "Ziek"
- **THEN** the form sends `dateFrom` `2026-10-05` and no `dateTo`
- @e2e exclude pure function, covered by `node --test tests/date-range-answer.spec.mjs` ("an illness that is not over yet leaves the end out")

#### Scenario: Three days away
- **GIVEN** the same form
- **WHEN** his mother picks "Meerdere dagen" and types 5 10 2026 and 7 10 2026
- **THEN** the form sends `dateTo` `2026-10-07`, and the review reads "5 oktober 2026 tot en met 7 oktober 2026"
- @e2e exclude component and pure function, covered by `node --test tests/date-range-answer.spec.mjs` ("Meerdere dagen asks a first and a last day", "the review reads the first and the last day")

#### Scenario: The last day before the first
- **GIVEN** the same form
- **WHEN** the last day typed is 5 10 2026 and the first 7 10 2026
- **THEN** the question "Wanneer?" shows that the last day cannot be before the first day, and nothing is sent
- @e2e exclude pure function, covered by `node --test tests/date-range-answer.spec.mjs` ("a last day before the first day is refused on the question")

#### Scenario: A range end that does not fit
- **GIVEN** an app declares `rangeEnd` naming the field itself, a field outside its `fields`, or a field that is no date
- **WHEN** portaliq normalises the action
- **THEN** the field keeps its named days and loses `rangeEnd` and `openEndWhen`
- @e2e exclude normaliser, covered by PHPUnit `DateRangeKeysTest::testARangeWhoseEndDoesNotFitIsDropped`
