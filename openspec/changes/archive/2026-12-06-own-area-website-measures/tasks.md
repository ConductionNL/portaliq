# Tasks
- [x] T01 site-theme.css: own-area content inset token, default 0
- [x] T02 site-theme.css: own-area button tokens (colour, radius, min height, inline padding), defaults today's
- [x] T03 mijn-kvk.json: leaveOut the shell's case group items the PtHeader tab bar has no place for
- [x] T04 thematiq kvk set: set the five tokens (thematiq PR)
  - Done: thematiq development a9b9874 css/tokens/kvk.css carries the five tokens: account button colour #aa418c, min height 48px, inline padding 24px, radius 0, content inset 24px; checked 6 Dec 2026 (live-3).
- [x] T05 measure kvk-PtHome on a runner
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development (+ #3836, #3837), dossiq, pipelinq, buildiq development, thematiq development a9b9874 with the kvk set applied, dossiq's four Handelsregister packages, `openregister:example-set:install kvk`, `portaliq:example-site:install mijn-kvk`, Fenna's account, tasks, branch case and messages as workspace-demo demos/kvk/snapshot/seed.sh makes them, compdiff (design-system bbb00bc) with the kvk.tsv rows (--ds kvk --chrome). kvk-PtHome: content at x 138 / 138 (inset 24), tiles 375 wide as the board, greeting buttons 48 / 48 high and 190 / 197 wide as the board, 3 flagged components over the page (none on these).
