# Tasks
- [x] T1 css/site-theme.css: `--nldesign-website-record-cards: on` draws the record head and blocks as cards
- [x] T2 mijn-kvk.json: texts, recordHeads, blockLayout and blockNotes for dossiq's case page
- [x] T3 Verify: the four portal keys survive their normalisers (PortalBlockLayout, PortalRecordHeads,
      PortalBlockNotes); headless chromium mock with the token on and off (off: no change)
- [ ] T4 Measure kvk-PtStatus with thematiq feat/kvk-record-cards; zuiddrecht case page unchanged
- [x] T5 Measured (reports/kvk/20261206-1835, run 47683381880): 13 → 11 high; cards pair. Left: the designed
      header's flex row beat the grid (every card full width), card headings 24 vs 22/20, head gaps and button padding
- [x] T6 The two columns also under a designed header; card headings 22px (main) and 20px (aside); 12px between the
      head's meta line, title and intro; head buttons take the set's own-area button padding
- [x] T7 recordHeads button `secondary` (outlined even when first) and blockLayout `upload: false` on a documents
      block (register 0.190.0, portal 0.80.0); mijn-kvk sets both
