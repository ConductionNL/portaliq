# Tasks

- [x] 1. `PortalFieldProjector::inReaderLanguage()` over every projected row, the language from `ContributionLanguage::languageFor()` once per request
- [x] 2. Only fields the projection keeps, non-empty text, never `id`/`uuid`/`@self`; `portalTranslations` dropped from the row
- [x] 3. PHPUnit `PortalFieldProjectorReaderLanguageTest`
- [x] 4. Live: NC 34 + PG16, OpenRegister main, dossiq with its companion change, voorbeeldzaken set, MijnOverheid (voorbeeld) as Esther: English page badge and Status "In progress", term note in English; Dutch page "In behandeling"; no collection response carries `portalTranslations`; 0 page errors
