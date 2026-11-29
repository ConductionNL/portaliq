## ADDED Requirements

### Requirement: A task may hold only on its own weekdays until it is done for the day

A tasks block MAY declare `today: {weekdays, doneDates}`, each the name of a field its collection projects; the normaliser MUST drop the key when either does not fit. The site MUST then show a row as a task only when the visitor's current ISO weekday (1 is Monday, 7 is Sunday) is listed in the row's `weekdays` field and the visitor's current date (`YYYY-MM-DD`) is not listed in the row's `doneDates` field, where a listed date-time counts by its date. A row whose `weekdays` field is empty or absent MUST NOT be a task. The key MAY also name `from` and `until`, date fields of the row (each kept only when it fits); the row is then a task only on and between those dates, and an empty bound is open.

#### Scenario: Hours not yet written on a workday
@e2e exclude pure function, covered by `node --test tests/task-on-its-own-weekdays.spec.mjs` and PHPUnit `TaskTodayKeysTest`
- GIVEN Milan's placement with `workdays` [1, 2, 3] and `hourDayDates` ["2026-10-05"]
- AND the overview's tasks block declares `today: {weekdays: workdays, doneDates: hourDayDates}`
- WHEN he opens his overview on Tuesday 6 October 2026
- THEN the task shows; on Monday 5 October and on Thursday 8 October it does not

#### Scenario: A placement that has ended
@e2e exclude pure function, covered by `node --test tests/task-on-its-own-weekdays.spec.mjs` and PHPUnit `TaskTodayKeysTest`
- GIVEN the same block with `from: periodFrom` and `until: periodTo`, and a placement that ended on 5 October 2026
- WHEN he opens his overview on Tuesday 6 October 2026
- THEN the task does not show

## MODIFIED Requirements

### Requirement: A task may be titled by a sentence with fields

A tasks block MAY declare `titleTemplate`, at most 200 characters, whose `{name}` places each name
a field of the rows or a lookup. The site MUST title a task with the filled sentence, and with the
joined title fields when a place stays empty. A sentence without places MUST be kept and titles every task of the block.

#### Scenario: The parent-teacher conversation
@e2e exclude Unit tests in node: tests/site-look/lookup-by-row-field.spec.mjs; PHPUnit LookupByRowFieldTest
- GIVEN a conference task for Sami and the template "Kies een tijd voor het oudergesprek van {childName}"
- WHEN the overview renders the task
- THEN the card reads "Kies een tijd voor het oudergesprek van Sami"

#### Scenario: A sentence without fields
@e2e exclude pure function, covered by PHPUnit `TaskTitleTemplateTest`
- GIVEN the template "Je uren van vandaag zijn nog niet geschreven"
- WHEN the overview renders the task
- THEN the card reads "Je uren van vandaag zijn nog niet geschreven"
