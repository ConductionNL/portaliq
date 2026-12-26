## ADDED Requirements

### Requirement: a collection table block may word its values per language

A portal's `collection` blockLayout entry MAY carry `valueLabelsByLanguage`, a map from a two or three letter language code to a map in the shape of `valueLabels` (field name to stored value to word). The server MUST keep the same fields, values and limits as for `valueLabels`, at most ten languages, and MUST leave out a malformed language code or words. The site MUST lay the words of the page language over the entry's `valueLabels`, field by field, and MUST read the entry's `valueLabels` alone for a language without words. The entry MAY also carry `lead` and `leads`, kept as an overview block keeps them.

#### Scenario: The tickets page in English
- **GIVEN** Sanne de Vries signed in to mijn-commonground with the `conduction` example set, page language English
- **WHEN** she opens the tickets page
- **THEN** the table heads, the words for status, category and priority, and the summary sentence read in English
- @e2e exclude covered by tests/block-layout.spec.mjs 'a table block words its values in the page language' (node) and PortalBlockLayoutValueLabelsTest::testWordsPerLanguageAreKept (phpunit)

#### Scenario: Dutch stays as it is
- **GIVEN** the same page in Dutch
- **WHEN** it is opened
- **THEN** every word reads as it does today
- @e2e exclude covered by tests/block-layout.spec.mjs 'a table block words its values in the page language' (node)
