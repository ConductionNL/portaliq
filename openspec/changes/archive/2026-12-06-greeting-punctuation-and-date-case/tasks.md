# Tasks
- [x] greeting.js: `greetingFor(..., { comma })`, `dateLineOf`
- [x] GreetingBlock.vue props `comma`, `dateCapitalised`; ContributionPage passes the portal keys
- [x] Portal schema keys, register 0.180.0, portal 0.72.0
- [x] mijn-kvk: both false
- [x] PortalShell carries `greetingComma` and `greetingDateCapitalised` to the site (the first measure showed the comma: the shell's key list left them out)
- [x] compdiff kvk-PtHome: greeting heading no longer flagged
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development (+ #3836, #3837), dossiq, pipelinq, buildiq development, thematiq development a9b9874 with the kvk set applied, dossiq's four Handelsregister packages, `openregister:example-set:install kvk`, `portaliq:example-site:install mijn-kvk`, Fenna's account, tasks, branch case and messages as workspace-demo demos/kvk/snapshot/seed.sh makes them, compdiff (design-system bbb00bc) with the kvk.tsv rows (--ds kvk --chrome). kvk-PtHome greeting heading 0 flags: 'Goedemorgen Fenna', titleY 242 / 242 on the 43.2 line.
