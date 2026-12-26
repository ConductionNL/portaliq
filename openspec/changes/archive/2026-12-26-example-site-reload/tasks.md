# Tasks: example-site-reload

- [x] 1.1 The install record keeps a fingerprint of every object the install writes.
- [x] 1.2 The installer reloads: an unchanged object takes its new declaration, an edited one is kept and listed, an unrecorded one is kept unless confirmed.
- [x] 1.3 `ExampleSiteSetup::reload` finds the shipped site by portal slug, through the same installer.
- [x] 1.4 `POST /api/sites/{portal}/reload`, admin right as the setup wizard, documented in openapi.json.
- [x] 1.5 PHPUnit: fingerprint, installer reload (replaced, edited, unrecorded, confirmed), controller.
- [x] 2.1 The portal's detail page offers "Ontwerp opnieuw laden" / "Load the shipped design again", shows what was replaced and kept, and asks to confirm before replacing unrecorded objects.
- [x] 2.2 node --test spec for the action (tests/site-reload.spec.mjs, in check:specs).
- [ ] 3.1 Optional, left for later: a repair step that reloads, on app upgrade, only sites whose every object still matches its fingerprint.
- [ ] 4.1 Live (not run when archived): install a site, change its json, reload through the route, show the replaced and the kept items.
