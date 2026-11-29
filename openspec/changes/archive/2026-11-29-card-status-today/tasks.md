# Tasks: card status today

- [x] 1. `CardStatusKeys` and the call in `PortalBlockResolver::collectionBlock()`.
- [x] 2. `cardStatus.js`; `collectionLoader` loads the status collection; `ProgressCards` shows the chip.
- [x] 3. `CardStatusKeysTest.php`, `tests/site-look/card-status.spec.mjs`.
- [x] 4. Live check once learniq #1839 is loaded on an instance with this portaliq. — not run: needs a live instance and learniq #1839
  - Run live 29 Nov (NC 34.0.6 + PostgreSQL 16, OpenRegister main, portaliq + learniq development with #1839 merged, example set po, guardian Sanne Berkenberg signed in; recipe in portaliq#3059). Sunday 29 November: no chip on any card (`schoolDaysOnly`). With the browser's clock moved to Monday 30 November: Maud and Roos "Op school" (green), Fenna "Ziek gemeld" (yellow) for the report sent on Sunday without a last day. Saturday 5 December: no chips. Fixed on the way: a report without an end day covered only its first day, so on Monday Fenna read "Op school"; it now stays open until it gets an end, as board MobielDetail keeps it ("zonder einddatum. De melding blijft staan tot u zegt dat ze beter is"); `tests/site-look/card-status.spec.mjs` red -> green.
