## ADDED Requirements

### Requirement: The overview may show a balance of the visitor's own record

The balance widget (`nlOwnBalance`) SHALL read the collection its placement
names through the visitor's own subject-scoped read and draw the first row
whose `totalField` is a positive number as a card: the value of `valueField`
over the total as one figure with the unit in the page language (`units`
before `unit`), a bar for the share left, the amount used (total minus what
is left) and, when `untilField` holds a date, "valid until" that date. A
missing value SHALL count as nothing used. The share SHALL stay between 0
and 1. Without such a row the widget SHALL draw nothing. Signed out it SHALL
show the sign-in prompt and read nothing.

#### Scenario: The overview shows the strip card
@e2e exclude rendered signed in on a local stack with the conduction example set; the node spec covers the card
- GIVEN Fatima el Idrissi's client account is linked to Gemeente Zuiddrecht
- AND shillinq holds a prepaid pool for Zuiddrecht of 40 hours with 14.5 left, valid until 1 September 2027
- WHEN she opens the overview of mijn-conduction
- THEN the right column shows the Strippenkaart card between Volgende stap and Berichten
- AND it reads "14,5 / 40 uur", a bar, "25,5 uur gebruikt" and "geldig tot 1 sep 2027"

#### Scenario: No card without a pool
@e2e exclude covered by tests/own-balance.spec.mjs
- GIVEN a client with no prepaid pool
- WHEN the overview opens
- THEN no Strippenkaart card is drawn and nothing else moves

#### Scenario: English
@e2e exclude covered by tests/own-balance.spec.mjs
- GIVEN the same overview in English
- WHEN it opens
- THEN the card reads "14.5 / 40 hours", "25.5 hours used" and "valid until 1 Sep 2027"
