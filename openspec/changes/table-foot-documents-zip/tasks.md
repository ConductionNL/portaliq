# Tasks: table-foot-documents-zip

- [x] 1.1 `footIn` keeps well formed `download` / `downloads` words; `PortalBlockLayoutFoot` keeps them; register schema documents them (en/nl), with a register and portal schema version bump above main's.
- [x] 1.2 `footLine` returns the download word in the page language, empty when the collection has no documents provider.
- [ ] 1.3 (packer done: `CollectionDocumentsZip`, `PortalFileReader::fileOf`, `CollectionDocuments::packableEntries` with the opened/terms filter and download record; controller, route left) `PortalCollectionDocumentsController::zip` + route: proves every id, lists each row's documents, packs one zip within 100 rows / 50 MB, 413 above it, terms-bound documents left out.
- [ ] 1.4 ContributionPage draws the link in the foot and posts the held row ids; a refused answer shows its sentence.
- [x] 1.5 mijn-commonground invoices foot: "alles downloaden (zip)" / "download all (zip)".
- [ ] 1.6 PHPUnit for the packer and the controller (own rows only, bounds, names), node spec for the foot word (check:table-foot-documents-zip), render signed in at 1440 / 390 next to the board.
