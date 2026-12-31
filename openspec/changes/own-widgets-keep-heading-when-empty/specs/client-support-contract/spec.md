## ADDED Requirements

### Requirement: The support line may speak each language of the site
A site's `support` MAY carry `translations[locale]` with `hours` and `outage: {text, href?}`. The server SHALL
project each language as it projects the block itself, leaving out a language without words and a key that
is not a language. The signed-in area SHALL show the words of the page language (or of its language, `en`
for `en-GB`), each part falling back to the site's own words when that language does not name it. An outage line in another language without its own destination SHALL keep the site's own.

#### Scenario: Mijn commonground.nu shows its support line in English
- GIVEN mijn-commonground's support line with English words
- WHEN a signed-in visitor opens the overview at `/mijn` in English
- THEN it reads "Working days 8:00 to 18:00" and "Outages: 24 hours a day, support@commonground.nu"
