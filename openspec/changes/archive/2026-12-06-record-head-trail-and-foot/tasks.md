# Tasks
- [x] T1 PortalRecordHeadLinks: trail and foot held to in-site links (no scheme, no `//`), labels per language
- [x] T2 PortalRecordHeads: `trailCurrent` among the head's words; a head with only links is kept
- [x] T3 recordHead.js headLinks/trailCurrentOf; ContributionPage draws the trail and the foot
- [x] T4 mijn-kvk: trail Mijn KVK, Mijn zaken; trailCurrent {identifier}; foot Terug naar het overzicht
- [x] T5 Tests: PortalRecordHeadsTest (6), record-head.spec.mjs (10), register config
- [x] T6 thematiq kvk: --nldesign-website-record-trail-offset -24px; measure kvk-PtStatus
  - thematiq#3090 sets `--nldesign-website-record-trail-offset: -24px` in the kvk set. Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq development ab9c12a (kvk set with #3082, #3087, #3088, #3090), workspace-demo 02085b1 kvk seed; compdiff on design-system efa639b with the workspace-demo kvk.tsv rows (`--ds kvk --chrome`). kvk-PtStatus: the trail Mijn KVK > Mijn zaken > HR-2026-0412 stands at y 194 against the board's 196 (2px), and the foot 'Terug naar het overzicht' stands under the blocks as drawn; the board's extra Bevestiging downloaden beside it belongs to a finished case (seed keeps it running).
- [x] T7 With a `foot`, the head leaves out its own back button (measured 20261206-1930: "Terug naar Mijn zaken" in the head)
