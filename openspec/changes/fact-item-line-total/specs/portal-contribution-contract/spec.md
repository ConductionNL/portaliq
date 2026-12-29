## ADDED Requirements

### Requirement: A list item with a count and an amount states its total

When a list fact of the own-facts widget draws an item whose `itemCount` is
not 1 and whose `itemAmount` is a number, the portal SHALL write its value as
the count, " × ", the amount in euros and " = " the count times the amount in
euros, rounded to whole cents, all in the page language. An item with a count
of 1 SHALL keep the amount alone, and an item without an amount the count
alone.

#### Scenario: The licences line of a contract

- **GIVEN** a contract line Licenties with 420 at € 3,00
- **WHEN** the "Je contract" card is drawn on a Dutch page and on an English page
- **THEN** it reads "420 × € 3,00 = € 1.260,00" and "420 × €3.00 = €1,260.00"

#### Scenario: A total in whole cents

- **GIVEN** a line with 3 at € 0,10
- **WHEN** the card is drawn on a Dutch page
- **THEN** it reads "3 × € 0,10 = € 0,30"

#### Scenario: A line of one

- **GIVEN** a line 2 TB extra opslag with 1 at € 80,00
- **WHEN** the card is drawn
- **THEN** it reads "€ 80,00", without a count or a total
