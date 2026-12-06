# Tasks

- [x] 1. Link items in the PHP projection (PortalResidentMenu::linkItem) with a unit test
- [x] 2. Link items in the site layout (residentMenu.js linkItem, laidOut) with tests/resident-menu-link-items.spec.mjs
- [x] 3. mijn-kvk: menu in the header bar as board kvk/PtHeader names it; page /uittreksel-bestellen
- [ ] 4. Measure kvk-PtHome and the other Mijn boards once their rows are in workspace-demo kvk.tsv
  - Measured 6 Dec 2026 (live-3) with the kvk.tsv rows for kvk-PtHome, kvk-PtMessages and kvk-PtCompany on NC 34 + PG 16 and the kvk seed: PtHome 3 flagged components (Berichten tile lacks the unread count, 'Je organisatie' deadline line, the task date), PtMessages lists no message: the seed writes Fenna's six messages to portaliq `portalMessage` (subjectRef), but the Berichten page answers `{"messages": []}` and its declared inbox is dossiq's `portaalBericht`; PtCompany misses the Onderneming and Contactgegevens cards. Stays open on those (NOTE in COORDINATOR-QUEUE.md).
