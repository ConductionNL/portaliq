## ADDED Requirements

### Requirement: A Mijn omgeving block may draw the sum of a field per month as bars

A site MAY place the `nlOwnMonthBars` widget with an app, a collection, a `dateField` and a `sumField`. Signed in, it MUST read only the visitor's own rows of that collection, MUST sum `sumField` per calendar month of `dateField` for the year of the newest dated row, and MUST draw twelve months, January to December, each with its short month name and its amount in the page language as text, an empty month as "–". The bar height is decoration and MUST be hidden from assistive technology. Signed out it MUST show the sign-in prompt and read nothing.

#### Scenario: invoices per month
- GIVEN a client whose invoices in 2026 are € 1.140 in March, € 1.260 in April and two in June together € 2.460
- WHEN the client opens the invoices page of mijn-commonground
- THEN "Verbruik en kosten per maand" shows twelve months of 2026, March "€ 1.140", June the highest bar "€ 2.460", and January "–"

#### Scenario: no rows
- GIVEN a client without invoices
- WHEN the block is drawn
- THEN it says there is nothing to show yet
