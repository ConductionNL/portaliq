# Tasks
- [x] PortalPageResolver::restatedBlocks resolves a portal's blocks against the page's contribution
- [x] PageChoice reads `blocks` per navigation entry; ArrangeRun replaces the page's blocks when any survive
- [x] PortalNavigationCatalogue keeps `blocks` on normalise and on save
- [x] portal schema: `navigation.*[].blocks`
- [x] Unit tests in PageChoiceTest
- [x] Mijn KVK declares its overview blocks (configuration, separate PR): #3780, `navigation.business[dossiq:overzicht].blocks` in lib/Settings/sites/mijn-kvk.json (greeting with date, tasks, cases compact, six `cta` tiles with `text`)
