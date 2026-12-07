# Tasks
- [x] T1 css/site-theme.css: `--nldesign-website-record-cards: on` draws the record head and blocks as cards
- [x] T2 mijn-kvk.json: texts, recordHeads, blockLayout and blockNotes for dossiq's case page
- [x] T3 Verify: the four portal keys survive their normalisers (PortalBlockLayout, PortalRecordHeads,
      PortalBlockNotes); headless chromium mock with the token on and off (off: no change)
- [x] T4 Measure kvk-PtStatus with thematiq feat/kvk-record-cards; zuiddrecht case page unchanged
  - Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq development ab9c12a (kvk set with #3082, #3087, #3088, #3090), workspace-demo 02085b1 kvk seed; compdiff on design-system efa639b with the workspace-demo kvk.tsv rows (`--ds kvk --chrome`). kvk-PtStatus: the head and the blocks stand as cards in two columns (main and Termijn aside), 13 of 18 paired. What still differs is the case's state, not the cards: the seed keeps HR-2026-0412 running (Beoordeling, for the movie) where the board draws it finished (Afgerond: Bevestiging downloaden in head and foot, the Afspraak block, four documents, '5 van 5 stappen klaar'). The zuiddrecht set does not set `--nldesign-website-record-cards`, so its case page keeps the plain layout (T3's off check).
- [x] T5 Measured (reports/kvk/20261206-1835, run 47683381880): 13 → 11 high; cards pair. Left: the designed
      header's flex row beat the grid (every card full width), card headings 24 vs 22/20, head gaps and button padding
- [x] T6 The two columns also under a designed header; card headings 22px (main) and 20px (aside); 12px between the
      head's meta line, title and intro; head buttons take the set's own-area button padding
- [x] T7 recordHeads button `secondary` (outlined even when first) and blockLayout `upload: false` on a documents
      block (register 0.190.0, portal 0.80.0); mijn-kvk sets both
