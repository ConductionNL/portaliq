# Tasks

- [x] 1. `PortalFieldProjector::inReaderLanguage()` over every projected row, the language from `ContributionLanguage::languageFor()` once per request
- [x] 2. Only fields the projection keeps, non-empty text, never `id`/`uuid`/`@self`; `portalTranslations` dropped from the row
- [x] 3. PHPUnit `PortalFieldProjectorReaderLanguageTest`
- [x] 4. Live: NC 34 + PG16 with dossiq's companion change, MijnOverheid (voorbeeld) in English (see the pull request)
