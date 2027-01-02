# Strip card reference and last booking on the overview

## Why
The overview's Strippenkaart block shows the hours, but not which card it is or where the hours went. Board conduction/PtHome draws the card's reference ("SK-2026-B") under the title and a line "Laatst geboekt: 1,5 uur op 12 december, ..." above "Bekijk alle boekingen".

## What changes
- `nlOwnBalance` reads an optional `referenceField` and an optional `lastBooking` (`{hoursField, dateField, noteField}`) from the placement, and draws both in the page language (Dutch, English, French, German).
- mijn-conduction names `poolId` as the card's reference.
- The last booking is not named on the placement yet: shillinq's `myStripCards` collection does not expose it. A story in shillinq asks for those fields; until they exist the line is left out and nothing is made up.

## Out of scope
Exposing the bookings from shillinq.
