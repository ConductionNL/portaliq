## ADDED Requirements

### Requirement: A record reads in the reader's language

A contributing app MAY hand, on a row, the words of its own fields in other languages in the field `portalTranslations` (`{"<language>": {"<field>": "<text>"}}`), declared among the collection's `fields` like any other field. When the portal projects a row, every field the projection keeps SHALL take its non-empty text from the translations for the reader's language (the language the contribution call speaks: the site's chosen language among the portal's locales, else the portal's first; `en_GB` also accepts `en`). A translation SHALL NOT bring back a field the projection left out, nor change `id`, `uuid` or `@self`, and `portalTranslations` itself SHALL NOT reach the page. Without a reader language, without an entry for it, or with malformed translations, the row SHALL keep its own words.

#### Scenario: An English reader reads the status in English
- **GIVEN** dossiq hands MVZ-2026-1187 with `statusPublicLabel` "In behandeling" and `portalTranslations.en.statusPublicLabel` "In progress"
- **WHEN** a resident opens the case on MijnOverheid (voorbeeld) in English
- **THEN** the record head's badge reads "In progress"
- **AND** in Dutch it reads "In behandeling", and neither page receives `portalTranslations`
- @e2e exclude a projection rule over another app's field; covered by PHPUnit `PortalFieldProjectorReaderLanguageTest`
