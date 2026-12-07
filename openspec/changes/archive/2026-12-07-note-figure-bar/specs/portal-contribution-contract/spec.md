## ADDED Requirements

### Requirement: A note figure may draw as a line with a bar of the term
A portal's `blockNotes` entry filled from the record MAY set `figureDisplay: 'bar'`. The site SHALL then draw the
figure as a line with the figure note at its end and, when the note counts a running term, a bar under it filled to
the term's day over its number of days. The bar SHALL be decorative; the line says the same in words. A note without
`figureDisplay`, or with `large`, SHALL draw its figure as before. On a note not filled from the record the key SHALL
be dropped.

#### Scenario: Fenna sees how far her term has run
- GIVEN mijn-kvk's Termijn note with `figureDisplay: 'bar'`
- AND HR-2026-0412 started on 1 December with its deadline on 15 December
- WHEN Fenna opens it on 9 December
- THEN Termijn reads "Dag 9 van 14" with "uiterlijk 15 december" at the end of the line
- AND the bar under it is filled for 9 of 14 parts

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose notes set no `figureDisplay`
- THEN its figures draw large, as before
