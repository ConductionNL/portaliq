# portal-contribution-contract: today and what comes next

## ADDED Requirements

### Requirement: A text block on a record page may say where the record stands today and what comes next

A text block filled from the open record MAY declare `status`, the same lookup a cards block declares
(card-status-today), and `next`: a collection of the same contribution with `startField`, `titleField`
and a `recordField` or `recordGroupsField` that narrows it to the record. The normaliser MUST keep each
only whole and well formed, and only on a template block. The site MUST write the status of today as
`{today}` and the first item of `next` that starts later today as `{nextTime}` (hours and minutes in
the page's language) and `{nextTitle}`; a sentence whose value is missing (a weekend, rows still
loading, nothing left today) MUST be left out, never guessed. The block MUST wear the status's tone.
Nothing is stored.

#### Scenario: board wilgenboom/Detail
- GIVEN Vera's page with the template "{givenName} {today}. Om {nextTime} uur heeft {givenName} {nextTitle}."
- AND no absence report covers today, and groep 7 has gym at 13:15 today
- WHEN Fatima opens Vera's page at 10:00 on a school day
- THEN it reads "Vera is vandaag op school. Om 13:15 uur heeft Vera gym." in the success tone
- @e2e exclude pinned by `tests/site-today-line.spec.mjs` and `TemplateTodayKeysTest`; live check in the change's tasks

#### Scenario: Reported sick
- GIVEN an absence report for Vera that covers today
- WHEN Fatima opens Vera's page
- THEN the first sentence reads the status's label in its tone
- @e2e exclude pinned by `tests/site-today-line.spec.mjs`

#### Scenario: Half a declaration
- GIVEN a `next` on a field its collection does not project, or with no way to the record
- WHEN the contribution is normalised
- THEN `next` is dropped and the sentence that names it is left out
- @e2e exclude pinned by `TemplateTodayKeysTest::testAHalfNextIsDropped`
