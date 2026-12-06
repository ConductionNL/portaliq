# Tasks
- [x] T01 SchoolBlockKeys: keep `undatedWhen` on dated rows (projected field, string values, max 20)
- [x] T02 rows.js taskRows: a listed row has no due day
- [x] T03 mijn-kvk.json: `undatedWhen` kind verduidelijking
- [x] T04 tests: SchoolBlockKeysDirectTest, tasks-dated-rows.spec.mjs
- [x] T05 measure kvk-PtHome on a runner
  - Measured 6 Dec 2026 (dossiq-5): NC 34.0.6 + PostgreSQL 16.15 (php -S), OpenRegister main bd5fef94, portaliq development de73ef2, dossiq 312c77c7, thematiq fe1c0e6 (kvk set), buildiq 33d3951; Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo demos/kvk/snapshot/seed.sh's Fenna blocks (business account, overview case and requests, six messages). compdiff on design-system main with the kvk.tsv rows (`--ds kvk --chrome`). kvk-PtHome: 22 board components, 20 paired, 0 missing, 0 extra, 0 flagged; Wat moet je regelen draws its two rows as the board: the lease request dated 10 DEC, and "Kies hoe je post van KVK wilt ontvangen" without a date ("– geen datum").
