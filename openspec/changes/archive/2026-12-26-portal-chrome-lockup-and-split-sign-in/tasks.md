# Tasks: portal chrome lockup and split sign-in

- [x] 1. Header `eyebrow` and `lockupWithoutRule`; both client portals set their lockup. Verify: `tests/header-utility-bar.spec.mjs`.
- [x] 2. `signInPage.layout: "split"` with the panel's eyebrow, text, badges, poweredBy and tone; both client portals set it in NL and EN. Verify: `tests/site-chrome.spec.mjs`.
- [x] 3. Render both sign-in pages and headers against the boards on a running instance, then merge the requirements into `openspec/specs/site-chrome` and archive. (The live check is part of ConductionNL/portaliq#5303.)
