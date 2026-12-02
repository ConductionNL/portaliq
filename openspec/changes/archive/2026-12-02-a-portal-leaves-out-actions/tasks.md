# Tasks

- [x] 1. Portal property `hiddenActions` in the register (array of `app:actionId`)
- [x] 2. `ActionChoice` drops the listed actions from the aggregate the serving portal sends a signed-in resident
- [x] 3. Unit test `tests/Unit/Contribution/ActionChoiceTest.php`
- [x] 4. `mijnoverheid-voorbeeld` leaves out `dossiq:startParkeervergunningBewoners` and `dossiq:startBezoekersurenKopen`
- [x] 5. Live: Esther van Dam's overview on MijnOverheid (voorbeeld) shows no parking actions; Sanne's on Zuiddrecht still does
  - Live 2 Dec 2026 (helper-portaliq-1; Nextcloud 34 on PostgreSQL 16, OpenRegister main, portaliq development, dossiq with packages subsidie, kamervragen and beleidsnota, sites zuiddrecht and mijnoverheid-voorbeeld, sets zuiddrecht and voorbeeldzaken, both residents by the demo sign-in). First run red: Esther's "Wat kan ik regelen" still offered both, because its tiles open dossiq's start pages (one `action` block each), which stayed in the aggregate. Fixed here: a page whose blocks are all hidden actions leaves with them (`ActionChoice::withoutStartPages`, PHPUnit). After: Esther's tiles are "Informatie opvragen (Woo-verzoek)" only; Sanne's still list "Parkeervergunning aanvragen" and "Bezoekersuren kopen".
