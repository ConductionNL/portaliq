## ADDED Requirements

### Requirement: The counted line may close with whether every counted row is in time

The tabs of a collection table MAY declare `clear` with a `field` (or a field
of a summary, `agreement.state`), the values `in` that flag a row, a
`sentence` and optionally `otherwise`, each per language. When the counted
line has at least one part, the portal SHALL close it with `sentence` when no
row of a tab that carries a sentence holds a flagged value, and with
`otherwise` (`{count}` the flagged rows) when some do; without `otherwise` it
SHALL add nothing then.

#### Scenario: Everything in time

- **GIVEN** tickets tabs Open and Wacht op jou with sentences and `clear` on `agreement.state` in `breached`
- **WHEN** three open tickets are loaded, one awaits the client and none is breached
- **THEN** the line reads "3 open. 1 wacht op je antwoord. Alles binnen de afgesproken tijd."

#### Scenario: One ticket late

- **GIVEN** the same tabs with `otherwise` "{count} over de afgesproken tijd."
- **WHEN** two open tickets are loaded and one is breached
- **THEN** the line reads "2 open. 1 over de afgesproken tijd."

### Requirement: A choice filter may be a chip for the signed-in person's own rows

A choice filter of a collection table MAY declare `mine: true`. The portal
SHALL draw it as a pressable chip with the filter's label. Pressed, the table
SHALL keep the rows whose field holds the signed-in person's name; pressed
again, every row. Without a name in the session the portal SHALL not draw the
chip.

#### Scenario: Gemeld door mij

- **GIVEN** a tickets table with a filter on `reporterName` labelled "Gemeld door mij" and `mine: true`
- **WHEN** Fatima el Idrissi presses the chip
- **THEN** the table keeps only the tickets whose reporterName is "Fatima el Idrissi"

### Requirement: A collection table may page its rows

A collection table MAY declare `paging` with `size` (2 to 100) and a `line`
per language with `{from}`, `{to}` and `{total}`. The portal SHALL show at
most `size` rows, the line under the table and the pages, the first and the
last always reachable and the current one marked. Choosing a tab, typing a
search or choosing a filter SHALL go back to the first page.

#### Scenario: 44 tickets, seven per page

- **GIVEN** a tickets table with `paging.size` 7 and line "{from} tot {to} van {total} tickets"
- **WHEN** 44 tickets are loaded
- **THEN** the first page shows seven, the line reads "1 tot 7 van 44 tickets" and there are seven pages
