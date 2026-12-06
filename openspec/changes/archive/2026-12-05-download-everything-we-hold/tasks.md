# Tasks

- [x] 1. Server: `AccountExport` (zip of the screen rows, one-time token store in app data, 7 days, one per hour) and its mail; `ContributionController::exportAll` / `downloadExport`, routes; PHPUnit
- [x] 2. `detailsCards` rows keep `action: "exportAll"` (normaliser, register schema)
- [x] 3. Site: the row and the "Alles downloaden" button ask for the export; `#download=` kept through the sign-in and saved on My details; node spec
- [x] 4. Mijn Zuidwaard declares the row, nl and en
- [x] 5. Live: Wilma asks, gets the mail, opens the link signed in and saves a zip with her details, jobs, invoices and messages; a second ask within the hour is refused; the link a second time, or under another resident, opens nothing

Live (NC 34.0.6, PostgreSQL 16, OpenRegister main, pipelinq/shillinq/thematiq development, set zuidwaard, site mijn-zuidwaard) as Wilma Brands in Dutch: the row answers 202 and says the link is on its way; the mail "Je gegevens bij Mijn Zuidwaard" carries `#download=<token>`; opening it signed in saves `export-2026-12-05.zip` with `index.json` and 17 collection files (pipelinq quotes, quote lines, messages; shillinq contact, billing, consents, invoices, ...; planninq was not enabled, so no jobs); "Alles downloaden" within the hour answers 429 and says so; the same link again says it no longer works; the zip is gone from app data after its one download; 0 page errors. A foreign session is refused by the store's subject hash (`AccountExportStoreTest`).
