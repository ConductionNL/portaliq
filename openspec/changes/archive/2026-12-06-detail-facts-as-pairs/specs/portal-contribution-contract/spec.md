## ADDED Requirements

### Requirement: A portal may draw a detail block as pairs with a heading link
A portal's `blockLayout` entry for a `detail` block MAY set `display: 'pairs'` and MAY carry `link` (`{label, labels,
route}`). With `pairs` the site SHALL draw the block's facts as label-over-value pairs in two columns, without a rule
over the list and with a light rule under each fact (board kvk/PtStatus: 16 under the heading, rows 12 apart, 10 above
each 1px rule, a 13 label over a 15 value of weight 500). The site SHALL draw the link at the end of the block's heading and open its in-site route. A link whose
route is not an in-site path SHALL be left out, and `link` on another block type SHALL be dropped. A detail block
without these keys SHALL draw as before.

#### Scenario: Fenna reads what KVK recorded as two columns
- GIVEN mijn-kvk's layout entry for dossiq `mijnZaken` detail with `display: 'pairs'` and link "Al je gegevens"
  (/mijn/details)
- WHEN Fenna opens HR-2026-0412
- THEN "Wat KVK heeft vastgelegd" shows its facts two to a row, each label over its value, with no rule under the
  heading and a light rule under each fact
- AND "Al je gegevens" stands at the right of the heading and opens /mijn/details

#### Scenario: A link out of the site is not drawn
- GIVEN a detail entry with link route "//example.com"
- WHEN the layout is normalised
- THEN the block has no link

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose layout sets neither key
- WHEN a resident opens a case
- THEN the facts draw as ruled rows, as before
