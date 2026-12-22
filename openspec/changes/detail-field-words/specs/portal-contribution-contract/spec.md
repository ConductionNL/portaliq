# Delta: portal-contribution-contract (detail-field-words)

## ADDED Requirements

### Requirement: a detail block may word and render its own fields

A portal's `detail` blockLayout entry MAY carry `fieldWords`, a map from field name to that field's
`label`, `labels` per language tag and `render`. The detail card MUST read the label in the page
language (`labels[<language>]`, else `label`) and the render for that field, laid over the label and
render the app declares on its column and field config. A render MUST be one of `text`, `date`,
`datetime` or `moment`; `moment` writes the day and month in words, the year only when it is not the
current year, then the time ("9 december, 11:20"). The server MUST keep only plain field names
(letters, digits and underscores, not starting with a digit) with a non-blank label, labels whose
keys are language tags and whose values are text, and a known render, at most twenty fields, and
MUST leave out anything else.

#### Scenario: the ticket details on Mijn Conduction read the reported moment as the board words it
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testTheTicketDetailsReadTheReportedMomentAsTheBoardWordsIt (phpunit) and tests/detail-field-words.spec.mjs (node): the entry keeps the words, the laid-out block carries them in the page language and the card's field reads them.
- GIVEN mijn-conduction's ticket detail entry words `occurredAt` as "Gemeld" (en "Reported") with render `moment`
- AND pipelinq words that field "Ingediend" with render `date`
- WHEN a client opens a ticket reported on 9 December of this year at 11:20
- THEN the details read "Gemeld" with "9 december, 11:20"
- AND another portal's ticket details still read "Ingediend"

#### Scenario: bad field words are left out
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testBadFieldWordsAreLeftOut (phpunit): the server's sanitiser is not visible in a browser.
- GIVEN a detail entry whose `fieldWords` names a field with a space in its name, words that are a string, an unknown render, a blank label and a label per language that is no text
- WHEN the portal keeps the entry
- THEN none of those is kept

#### Scenario: a meter field reads the portal's own sentence under a pause
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testAMeterFieldKeepsItsPausedNote (phpunit) and tests/detail-field-words.spec.mjs (node): the entry keeps the note per language and the card hands it to the meter.
- GIVEN mijn-conduction's ticket detail entry gives `agreement` the note "De klok staat stil zolang het ticket op jou wacht." (en "The clock stands still while the ticket waits on you.")
- WHEN a client opens a ticket that waits on them, its agreement meter paused
- THEN the meter reads that sentence under it (board conduction/PtTicket Afspraak)
- AND a meter that runs carries no sentence
- AND a portal without a note keeps the site's own sentence
