## ADDED Requirements

### Requirement: A date answer may hold a first and a last day

A `dateChoices` field MAY declare `rangeEnd`, the name of another field of the same action whose input is a date; the normaliser MUST drop it when it names the field itself, a field the action does not declare, or a field that is no date. Such a field MAY also declare `openEndLabel`, at most 200 characters, kept only with `rangeEnd`. The site MUST then ask both fields as one question in the start field's place and MUST NOT ask the end field on its own. A named day MUST answer both fields with that day. "Een andere dag" MUST open the start date and a "Laatste dag" date; while the last day is empty or before the first, choosing a first day MUST set the last day to it. The `openEndLabel` card MUST answer today as the first day and leave the last day empty. The values sent MUST be the same two dates the two fields would send.

#### Scenario: Sami is ill today and tomorrow is fine
@e2e exclude component behaviour, covered by `node --test tests/date-answer-spans-days.spec.mjs` and PHPUnit `DateRangeKeysTest`
- GIVEN the absence form's `dateFrom` with `widget: dateChoices`, `rangeEnd: dateTo` and `openEndLabel: "Tot hij weer beter is"`
- WHEN his mother opens the form on Monday 5 October 2026
- THEN "Wanneer?" offers "Vandaag", "Morgen", "Tot hij weer beter is" and "Een andere dag", and no separate question for the last day
- AND choosing "Vandaag" sends `dateFrom` and `dateTo` 2026-10-05

#### Scenario: Ill until he is better
@e2e exclude component behaviour, covered by `node --test tests/date-answer-spans-days.spec.mjs`
- GIVEN the same form on Monday 5 October 2026
- WHEN she chooses "Tot hij weer beter is"
- THEN `dateFrom` is 2026-10-05 and no `dateTo` is sent

#### Scenario: A school trip from Wednesday to Friday
@e2e exclude component behaviour, covered by `node --test tests/date-answer-spans-days.spec.mjs`
- GIVEN the same form
- WHEN she chooses "Een andere dag" and types 7 10 2026 as the first day
- THEN the last day reads 7 10 2026, and after she types 9 as its day the form sends `dateFrom` 2026-10-07 and `dateTo` 2026-10-09
