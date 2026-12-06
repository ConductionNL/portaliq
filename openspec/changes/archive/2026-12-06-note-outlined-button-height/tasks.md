# Tasks
- [x] T01 NlNote: the subtle-ground button reads `--nldesign-website-block-button-outlined-height` before `--nldesign-website-block-button-height`
- [x] T02 mijn-kvk.json: "Werkzame personen" reads `{employees} (eigenaar meegeteld)`
- [x] T03 thematiq kvk set: `--nldesign-website-block-button-outlined-height: 44px`, with its public-bridge role
  - thematiq#3087: the kvk set gives `--nldesign-website-block-button-outlined-height: 44px` with its public-bridge role.
- [x] T04 measure kvk-PtStart and kvk-PtCompany on a runner
  - Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq development ab9c12a (kvk set with #3082, #3087, #3088, #3090), workspace-demo 02085b1 kvk seed; compdiff on design-system efa639b with the workspace-demo kvk.tsv rows (`--ds kvk --chrome`). kvk-PtStart 17/17 paired, 0 flagged; kvk-PtCompany 17/17 paired, 0 flagged.
