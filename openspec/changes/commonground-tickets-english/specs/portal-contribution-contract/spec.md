## ADDED Requirements

### Requirement: A table block and the support line follow the page language

A collection table block's words per value and the site's support hours and outage line SHALL be readable per page language, falling back to the portal's own words.

#### Scenario: The tickets page in English
- GIVEN a signed-in client of mijn-commonground, page language English
- WHEN they open the tickets page
- THEN the summary sentence, the table headers, the words for status, category and priority, and the support hours line read in English

#### Scenario: Dutch stays as it is
- GIVEN the same page in Dutch
- WHEN it is opened
- THEN every word reads as it does today
