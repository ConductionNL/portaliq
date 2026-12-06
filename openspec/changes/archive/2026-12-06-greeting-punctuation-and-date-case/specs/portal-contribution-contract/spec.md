## ADDED Requirements

### Requirement: A portal may word the greeting without a comma and the date in lower case
A portal MAY set `greetingComma` false and `greetingDateCapitalised` false. Unset, the greeting reads "Goedemorgen, Fenna" under "Donderdag 3 december 2026", as before.

#### Scenario: Mijn KVK greets without a comma
- GIVEN portal mijn-kvk with `greetingComma` false and `greetingDateCapitalised` false
- WHEN Fenna opens /mijn on Thursday 3 December 2026 at 09:00
- THEN the heading reads "Goedemorgen Fenna"
- AND the date over it reads "donderdag 3 december 2026"

#### Scenario: A portal without the keys is unchanged
- GIVEN a portal without either key
- WHEN its resident opens /mijn in the morning
- THEN the heading reads "Goedemorgen, <first name>" and the date starts with a capital
