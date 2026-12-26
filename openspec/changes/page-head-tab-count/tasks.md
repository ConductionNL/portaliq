# Tasks: page-head-tab-count

- [x] 1.1 List which tab targets exist on the portal today: the environment page (`/mijn/stackiq/clientEnvironments`) and the credentials page (`/mijn/keepiq/credentialHandovers`); Apps, Koppelingen, Gebruikers and Logboek have none.
- [x] 1.2 PortalHeadButtons keeps a tab's well-formed `count`; PHPUnit.
- [x] 1.3 pageHead.js `headTabs` keeps `count`, `countedTabs` fills the number, `pageHeadFor` keeps the rows a counted tab needs; AccountArea draws the number; site-theme.css its look.
- [x] 1.4 Register schema: `count` on a head tab; register 0.262.0, portal 0.145.0.
- [x] 1.5 Place the tabs row on Mijn Conduction's environment and credentials heads; node spec in tests/page-heads.spec.mjs.
- [x] 2.1 Render check at 1440 and 390 px, signed in, in Dutch and English. The row renders; the count on Toegangsgegevens is covered by the unit tests only, because keepiq refuses the portal list on every stack until keepiq#2444 lets pipelinq answer its client directory.
