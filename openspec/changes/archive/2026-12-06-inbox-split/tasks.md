# Tasks: inbox-split

- [x] **T1**: Register and shell: `inboxSplit` on portal (0.183.0 / 0.75.0), projected by PortalShell — PHPUnit `PortalShellTest`, `PortaliqRegisterConfigTest`
- [x] **T2**: InboxPage draws the list beside the open message when `inboxSplit` is set; helpers `splitTabs`, `openBeside`, `withCounts`, `paragraphsOf` — node `tests/site-inbox-split.spec.mjs`
- [x] **T3**: Styles under `.pq-inbox-page--split` (board kvk/PtMessages measures), tokens only — stylelint, node check for hardcoded colours
- [x] **T4**: kvk example site sets `inboxSplit` (intro, list note, detail note, mark KVK; texts Alle, Naar de zaak, Brief downloaden (pdf), Hoe je post van KVK ontvangt)
- [x] **T5**: measured on kvk-PtMessages
  - Measured 6 Dec 2026 (live-3, NC 34 + PG 16, kvk example set and the workspace-demo kvk seed for Fenna): compdiff high/medium 7/7 -> 5/7. Fixed here: the tabs are a tablist (they paired as a toolbar), list moments as the board writes them ("vandaag 09.14 uur", "26 november"), tab and row text in the set's text colour, the received line at the font's own height, the lead without the notice settings' 16px end margin (tabs at y 316.7 as the board). What stays is data the seed does not write: no attachment on the messages (the board's Bijlage card, Brief downloaden, Openen/Downloaden, the Met bijlage count 3), no `about` record line on the rows, the "Wacht op jou" chip.
