## ADDED Requirements

### Requirement: The strip card on the overview names itself and its last booking (REQ-CSP-012)

The own-balance card MUST show the card's reference under its heading when the placement names a reference field and the row has a value there, and MUST show "Laatst geboekt: {hours} op {date}, {note}." ("Last booked: ..." in English) above the link when the placement names the fields of a last booking and the row has hours and a date. A row without those values MUST show no such line.

#### Scenario: The card names itself
@e2e exclude covered by the node spec tests/own-balance.spec.mjs 'the card names itself by the field the placement names, in both languages' and 'mijn-conduction names the card reference on the Strippenkaart placement'
- GIVEN a client with strip card SK-2026-B
- WHEN they open the overview in Dutch or in English
- THEN the Strippenkaart block shows the card's reference under its title

#### Scenario: The last booking
@e2e exclude covered by the node spec tests/own-balance.spec.mjs 'the last booking reads as the board in Dutch' and 'the last booking reads English, and drops a missing note'
- GIVEN the card's last booking is 1,5 hours on 12 December with the note "koppeling zaaksysteem getest na de upgrade"
- WHEN the overview is opened
- THEN the block reads "Laatst geboekt: 1,5 uur op 12 december, koppeling zaaksysteem getest na de upgrade." above "Bekijk alle boekingen"

#### Scenario: No booking yet
@e2e exclude covered by the node spec tests/own-balance.spec.mjs 'a card without bookings says nothing about a last booking'
- GIVEN a card without bookings
- WHEN the overview is opened
- THEN there is no "Laatst geboekt" line and nothing is made up
