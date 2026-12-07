## ADDED Requirements

### Requirement: A portal may draw only the steps a case reached, with a count
A portal's `blockLayout` entry for a `steps` block MAY set `reached: true` and MAY carry `count` (with `counts` per
language). With `reached` the site SHALL draw only the steps whose state is done or current. With `count` the site
SHALL draw the template at the end of the block's heading row, with `{done}` replaced by the number of steps done and
`{total}` by the number of steps drawn, at 14px and weight 300 in the muted text colour. On another block type both keys SHALL be dropped. A steps block without these
keys SHALL draw every step, as before.

#### Scenario: Fenna sees only the steps her registration went through
- GIVEN mijn-kvk's layout entry for dossiq `mijnZaken` steps with `reached: true` and count
  "{done} van {total} stappen klaar"
- AND HR-2026-0412 has three steps done, one current and five not reached
- WHEN Fenna opens HR-2026-0412
- THEN "Zo is het gegaan" lists the four reached steps only
- AND "3 van 4 stappen klaar" stands at the right of the heading, 14px light and muted

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose layout sets neither key
- WHEN a resident opens a case
- THEN every step of the case type is drawn, without a count line
