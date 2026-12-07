# Tasks: header-one-ground

- [x] **T01**: style query `--nldesign-website-header-one-ground: on` moves the header colour from the lockup band to the header element (site-theme.css); headless chromium check with and without the opt-in
- [x] **T02**: kvk set opts in (thematiq) and the header pairs on kvk-PtHome, kvk-PtMessages and kvk-PtCompany
  - thematiq#3082 opts the kvk set in (`--nldesign-website-header-one-ground: on`). Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq development ab9c12a (kvk set with #3082, #3087, #3088, #3090), workspace-demo 02085b1 kvk seed; compdiff on design-system efa639b with the workspace-demo kvk.tsv rows (`--ds kvk --chrome`). The header pairs with 0 flags on kvk-PtHome (21/22 paired; the one flag is the Berichten card's count pill), kvk-PtMessages (11/11, 0 flagged) and kvk-PtCompany (17/17, 0 flagged).
