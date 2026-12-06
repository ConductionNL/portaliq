# Tasks
- [x] T01 site-theme.css: the site takes the account ground under both opt-ins, signed-in pages only
- [x] T02 verify: headless chromium mock (both on: site #efefef, header white; one or none: unchanged; sign-in page: unchanged)
- [x] T03 measure kvk-PtHome, kvk-PtMessages, kvk-PtCompany: header paired
  - Measured 6 Dec 2026 (dossiq-5): NC 34.0.6 + PostgreSQL 16.15 (php -S), OpenRegister main bd5fef94, portaliq development de73ef2, dossiq 312c77c7, thematiq fe1c0e6 (kvk set), buildiq 33d3951; Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo demos/kvk/snapshot/seed.sh's Fenna blocks (business account, overview case and requests, six messages). compdiff on design-system main with the kvk.tsv rows (`--ds kvk --chrome`). header and nav pair with 0 flags on kvk-PtHome (20/20 paired, 0 flagged), kvk-PtMessages and kvk-PtCompany (17/17 paired); the site ground is the account ground on all three.
