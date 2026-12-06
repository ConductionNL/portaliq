## ADDED Requirements

### Requirement: A record head may carry a trail and links under the record
A portal's record head MAY declare `trail` (in-site links) with `trailCurrent` (a template filled from the open
record) and `foot` (in-site links). The site SHALL draw the trail as a breadcrumb above the head, ending in the
record's own crumb, and the foot's links outlined under the record's blocks. A link whose route is not an in-site
path SHALL be left out. A head without these keys SHALL draw as before.

#### Scenario: Fenna's case has a trail and a way back
- GIVEN mijn-kvk's head for dossiq `mijnZaken` with trail "Mijn KVK" (/mijn), "Mijn zaken" (/mijn/cases),
  `trailCurrent` "{identifier}" and foot "Terug naar het overzicht" (/mijn)
- WHEN Fenna opens HR-2026-0412
- THEN the page starts "Mijn KVK > Mijn zaken > HR-2026-0412", the last crumb not a link
- AND it ends with "Terug naar het overzicht", which opens /mijn
- AND the head shows no "Terug naar Mijn zaken" of its own: the foot is the way back

#### Scenario: A link out of the site is not drawn
- GIVEN a trail link with route "https://example.com" or "//example.com"
- WHEN the head is normalised
- THEN that link is left out
