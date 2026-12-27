# Delta: portal-contribution-contract (block-value-labels)

## ADDED Requirements

### Requirement: a collection table block may name its own words per value

A portal's `collection` blockLayout entry MAY carry `valueLabels`, a map from field name to a map
from stored value to word. The portal MUST draw those words for those values in that table only,
laid over the words the app declares for the column and for the field config, so the cell, its
badge, the filter choices and the card read the same word. Values the block does not name keep the
app's words. The server MUST keep only plain field names (letters, digits and underscores, not
starting with a digit) with non-blank string words, at most twenty fields of fifty values each,
and MUST leave out anything else.

#### Scenario: the tickets table on Mijn Conduction reads priorities as P1 to P4
@e2e exclude covered by PortalBlockLayoutValueLabelsTest::testTheTicketsTableReadsPrioritiesAsP1ToP4 (phpunit) and tests/block-layout.spec.mjs 'a table block lays its own words per value over the app's' (node): the entry keeps the words and the table's column and field config read them.
- GIVEN mijn-conduction's tickets entry names `priority` words `urgent` P1, `high` P2, `normal` P3 and `low` P4
- AND pipelinq names those values Urgent, Hoog, Normaal and Laag
- WHEN a client opens Tickets
- THEN a ticket of priority `high` reads P2 in the table
- AND another portal's tickets table still reads Hoog

#### Scenario: bad words are left out
- GIVEN an entry whose `valueLabels` names a field with a space in its name, a field whose words are a string, and a blank word
- WHEN the portal keeps the entry
- THEN none of those is kept

### Requirement: a detail block may name its own words per value

A portal's `detail` blockLayout entry MAY carry `valueLabels` in the same shape and with the same
limits as a collection table's. The detail card MUST read those words for those values, laid over
the words the app declares for the field config and for the column of that field, so a record page
reads the same value as the portal chooses to word it there. Values the block does not name keep the
app's words, also when the app words the field only on its column.

#### Scenario: the ticket details on Mijn Conduction read the priority as the board words it
@e2e exclude covered by PortalBlockLayoutTest::testADetailEntryMayNameItsOwnWordsPerValue (phpunit) and tests/block-layout.spec.mjs 'a detail block carries its own words per value onto the card' (node): the entry keeps the words, the laid-out block carries them and the card's field words read them.
- GIVEN mijn-conduction's ticket detail entry names `priority` word `high` as "P2, verstoring zonder uitval"
- AND pipelinq names that value Hoog on its column
- WHEN a client opens a ticket of priority `high`
- THEN the details read "Prioriteit: P2, verstoring zonder uitval"
- AND a value the entry does not name still reads pipelinq's word
