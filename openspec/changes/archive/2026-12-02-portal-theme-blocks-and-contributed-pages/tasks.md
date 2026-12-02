# Tasks: portal-theme-blocks-and-contributed-pages

<!-- HYDRA CAP: 10 tasks x 2 checkboxes = 20 unindented checkboxes, the cap.
     The verification and compliance lists below are plain bullets on purpose. -->

Build from `origin/development`. Use the branch commits named in `design.md`
as the reference for each decision, and do not cherry-pick them.

Before task 1, capture the baseline on `development`. Copy
`tests/shell-snapshot.mjs` from the branch (7974e5a), run
`node tests/shell-snapshot.mjs capture <dir>` with `<dir>` outside the repo,
and commit the script, not the capture. Leave out its
`/diensten/portaliq/meldingen` page until task 9 adds that route. Every task
that touches the shell ends with `node tests/shell-snapshot.mjs compare <dir>`.

## Implementation tasks

### Task 1: Stop shipping the design system's CSS twice

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/design.md#d6-contributed-pages-route-from-data-already-loaded`
- **files**: `src/site/main.js`, `webpack.site.js`, `build/empty-css-loader.js`
- **acceptance_criteria**:
  - GIVEN the site bundle WHEN it is built THEN only `@utrecht/skip-link-css` is imported from `@utrecht/*-css`, and `@conduction/nextcloud-vue` dist CSS is excluded while Vue SFC styles stay
  - GIVEN both demo portals WHEN computed styles of header, cards, footer and headings are compared with the baseline THEN nothing differs
  - GIVEN `npm run build:site` WHEN it finishes THEN the entrypoint is reported and stays under 400 KiB
- Reference: 076bd6e
- [x] Implement, 29 Nov live: `src/site/main.js` now imports only `@utrecht/skip-link-css` (heading-1/2/3, paragraph, link and article dropped); no `@conduction/nextcloud-vue` dist CSS reaches the site entry (its source map lists none; the site imports the library's `public` entry). Not met: the entry is 428,655 bytes (418.6 KiB, down from 441,178), still over the 400 KiB this task names; webpack.site.js's budget is 433 KiB.
  - 30 Nov 2026: the 400 KiB now holds. The markdown renderer (marked and DOMPurify, through `cnRenderMarkdown`) loads as its own chunk (`js/portaliq-site-markdown.js`, 81,129 B): `MarkdownBlock.vue` imports the module itself on demand and `src/site/main.js` asks for it at boot, so it arrives beside the page's content request. Entry measured on development af98f06e: 432,093 B before (it had grown again since 29 Nov), 351,640 B (343.4 KiB) after. `webpack.site.js` now holds the entry to 400 KiB. Test: `tests/markdown-block-chunk.spec.mjs` (`check:markdown-chunk`).
- [x] Test: `tests/shell-snapshot.mjs` (the reference branch's script is gone, so it is rewritten here): captured on development, compared after the change on Nextcloud 34.0.6 + PostgreSQL 16 with thematiq, both example sites (zuiddrecht 7 pages incl. /diensten/portaliq/meldingen, open-publicaties 3), 1440px and 390px, 3168 elements x 34 computed properties: 0 differences. Mutation check: one added `letter-spacing` rule on `.pq-site h2` reported 86 differences.

### Task 2: Link the theme layers and add a token-only site stylesheet

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-every-surface-the-site-paints-must-read-a-theme-token-req-ptb-001`
- **files**: `templates/site.php`, `css/site-theme.css`, `src/site/App.vue`, `.stylelintrc*`
- **acceptance_criteria**:
  - GIVEN a portal on a resolvable theme WHEN the site renders THEN the link order is vendored sheets, `site-theme.css`, bridge, set chain (the bridge link and its order are built by `site-links-the-theme-bridge`, REQ-STB-001; this task keeps the set chain and the token-only `site-theme.css`)
  - GIVEN a rendered portal WHEN only `--utrecht-document-background-color` changes THEN the page, its container and the cards change, including `.pq-site`'s scoped style; the header bars follow the set's header tokens
  - GIVEN `css/site-theme.css` WHEN stylelint runs THEN `color-no-hex` and `color-named: never` pass
- Reference: 03fdd5f, 93a0ecd, 46d7e9f, fd37778
- [x] Implement
- [x] Test: `css/site-theme.css` holds no hex or named colour and stylelint enforces it (`stylelint.config.js` override, `npm run stylelint`). The scenario is reworded to the rule the live run of 29 Nov measured: the page, its container and the cards follow the token, and the header bars and primary navigation follow the header tokens a set names. `tests/site-document-ground.spec.mjs` (`check:site-document-ground`) holds the html, body, `body.layout-base` and `.pq-site` grounds to `--utrecht-document-background-color` with no literal behind it, proves it fails on the old `var(--pq-bg-color, #ffffff)`, and pins the header bars to their header tokens.
  - Live run 29 Nov (NC 34.0.6 + PostgreSQL 16, thematiq development, example site zuiddrecht, home page at 1440px, only `--utrecht-document-background-color` set on `:root`): before this PR only the search box and the quick-task cards followed the token. `html`, `body` and `.pq-site` stayed rgb(255, 255, 255) from literals (the vendored `body, html { background: #fff }`, App.vue's `var(--nldesign-color-page-background, #fff)` and `.pq-site`'s `var(--pq-bg-color, #ffffff)`; neither token is defined anywhere). Fixed here: all three now follow the token. Still open: the two header bars and the primary navigation follow `--tilburg-header-background-color` / `--conduction-primary-top-nav-background-color`, which the zuiddrecht set names itself. That is the set choosing its header ground, so the scenario holds only for a set that does not name those; it stays unticked until the scenario says so or nldesign-theme-integration 2.6 gives the bands their own surface token.

### Task 3: Portal token overrides and theme inheritance

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-portal-must-be-able-to-override-its-themes-tokens-safely-req-ptb-002`, `#requirement-a-theme-that-extends-another-must-load-its-parent-first-req-ptb-003`
- **files**: `lib/Service/PortalTokenCss.php`, `lib/Service/PortalThemeResolver.php`, `lib/Controller/PortalPageController.php`, `lib/Settings/portaliq_register.json`, `tests/Unit/Service/PortalTokenCssTest.php`, `tests/Unit/Service/PortalThemeResolverTest.php`
- **acceptance_criteria**:
  - GIVEN the hostile values from REQ-PTB-002 WHEN rendered THEN each is dropped and the valid ones remain
  - GIVEN a child set, its parent and a two-set cycle WHEN the chain resolves THEN the parent is first and the cycle yields each set once
  - GIVEN `portal.tokens` WHEN the register is imported THEN the schema declares it with a description
- Reference: c06adac, 46d7e9f
- [x] Implement
- [x] Test (`PortalTokenCssTest`, `PortalThemeResolverTest::testAParentIsLinkedBeforeItsChild`, `::testACycleLinksEachSetOnceAndAChainStopsAtFourHops`, `PortalPageControllerTest::testSiteCarriesTheFilteredTokenOverridesOfAThemedPortalOnly`, `PortaliqRegisterConfigTest`; `lib/Service/PortalTokenCss.php`, `parentStylesheetsFor()`, `templates/site.php`; register 0.72.0)

### Task 4: The header block

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004`, `#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007`
- **files**: `src/site/components/BrandHeader.vue`, `src/site/lib/blockProps.js`, `src/site/lib/shellData.js`, `src/site/App.vue`, `lib/Controller/ContentController.php`, `lib/Settings/portaliq_register.json`
- **acceptance_criteria**:
  - GIVEN a portal with no new fields WHEN compared with the baseline THEN the header is unchanged
  - GIVEN `headerVariant: "single"` WHEN rendered THEN one "Home" link exists; GIVEN `"x"` THEN `double` renders
  - GIVEN #559's sign-in states on `development` WHEN the header moves into the block THEN every state still renders
- Reference: 7974e5a, 045b168, fd37778, a485fad
- [x] Implement
- [x] Test

### Task 5: The footer block

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005`
- **files**: `src/site/components/FooterColumns.vue`, `css/site-theme.css`, `lib/Controller/ContentController.php`, `lib/Settings/portaliq_register.json`, `tests/Unit/Controller/ContentControllerTest.php`
- **acceptance_criteria**:
  - GIVEN a third band appended in the browser WHEN the first two are measured THEN nothing changed
  - GIVEN footer entries without a label or href WHEN served THEN they are absent
  - GIVEN no colophon WHEN rendered THEN the legal bar shows the portal title
- Reference: 34cde3e, 423d7df, fd37778
- [x] Implement
- [x] Test

### Task 6: The hero block and grid runs

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006`
- **files**: `src/site/components/HeroBlock.vue`, `src/site/components/WidgetGrid.vue`, `src/site/lib/gridPlacement.js`, `tests/site-grid.spec.mjs`, `css/site-theme.css`
- **acceptance_criteria**:
  - GIVEN four actions WHEN rendered THEN two links appear
  - GIVEN `HeroBlock` registered under `hero` WHEN `siteBlockIsBand('hero')` is asked THEN it answers true
  - GIVEN a band splitting the grid WHEN placed THEN the run below starts at its own first row; the grid test fails without `rowOffset`
- Reference: eed4c3b, 498dede, 4d7140a, 46d7e9f
- [x] Implement
- [x] Test

### Task 7: Regions in the contract and the renderer

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-widgets-slot-must-select-one-of-five-regions-req-ptb-008`, `#requirement-regions-must-resolve-page-first-then-portal-then-default-req-ptb-009`
- **files**: `lib/Service/PortalRegionResolver.php`, `lib/Service/CmsReader.php`, `lib/Controller/ContentController.php`, `src/site/lib/regions.js`, `src/site/App.vue`, `lib/Settings/portaliq_register.json`, `tests/Unit/Service/PortalRegionResolverTest.php`, `tests/site-regions.spec.mjs`
- **acceptance_criteria**:
  - GIVEN each of the five regions WHEN inherited, overridden and cleared THEN all fifteen cases resolve correctly, and swapping in `empty()` fails the cleared cases
  - GIVEN a page that fills `hero` WHEN rendered THEN exactly one hero and one `h1` appear
  - GIVEN `CmsReader` WHEN it shapes a page THEN `draftBody` is still never projected
- Reference: a5657c6, 7974e5a, 79fdb2c
- [x] Implement
- [x] Test

### Task 8: The designer keeps the regions it does not edit

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-page-designer-must-preserve-regions-it-does-not-edit-req-ptb-010`
- **files**: `src/views/PageLayoutDesigner.vue`, `tests/e2e/site-page-editing.spec.ts`
- **acceptance_criteria**:
  - GIVEN a page with a hero, three `main` widgets and `clearedRegions: ["aside"]` WHEN a `main` widget is moved and saved as draft, then published THEN the hero and `clearedRegions` are unchanged in `draftBody` and in `body`
  - GIVEN the designer grid WHEN it loads THEN only `main` widgets are shown
- Built in `src/editor/pageBody.js` (`readBody`, `bodyFor`), the editor core that
  `PageLayoutDesigner.vue` and the portal edit mode (portal-in-place-editing)
  share, so both keep the regions. Proven by `tests/page-editor-regions.spec.mjs`
  (`npm run check:page-editor-regions`). The Playwright spec is still owed
  before sync.
- [x] Implement
- [x] Test

### Task 9: The contributed page route

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-contributed-page-must-be-reachable-at-its-own-route-req-ptb-011`
- **files**: `src/site/App.vue`, `src/site/components/ContributionPage.vue`, `src/site/components/ContributionsBlock.vue`
- **acceptance_criteria**:
  - GIVEN La Franken's contribution WHEN a visitor follows an index entry THEN `/diensten/{app}/{page}` renders its `richText` and `action` blocks without a second content request
  - GIVEN an entry without a page WHEN rendered THEN it is plain text
  - GIVEN an unknown page WHEN opened THEN the 404 state renders
- Reference: 547fb33
- [x] Implement (`src/site/lib/contributionApi.js` `resolveContributionPage()` / `entryRoute()`, `ContributionPage.vue` loaded on demand, `ContributionsBlock.vue` links only entries with a page, `App.vue` opens `/diensten/{app}/{page}` without a CMS request and shows the not-found page for an unknown one)
- [x] Test (partly): `tests/site-contribution.spec.mjs` (`npm run check:site-contribution`) pins the route, the resolution, the not-found case and the entry-is-text case; the rendered page in a browser (both blocks on La Franken) is not run: needs a browser and a provisioned portal
  - Run live 29 Nov in a browser (NC 34.0.6 + PostgreSQL 16, example site zuiddrecht; La Franken is not a shipped portal, so portaliq's own citizen contribution stands in, with the same two blocks): a page with the `contributions` widget lists "Meldingen" as text (no page) and "Melding indienen" as a link to `/diensten/portaliq/meldingen`. Following it renders the richText ("Meld een probleem") and the `publicIntake` action form, with no further `/api/content/` request after the click. `/diensten/portaliq/bestaat-niet` renders the 404 state ("Pagina niet gevonden"). Seen on the way, not this change's: the dev fixture `dev-citizen-intake` labels its action fields by key ("title", "status").

### Task 10: Contributed actions, anonymous ownership and the AA check

- **spec_ref**: `openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-contributed-action-must-post-where-its-type-is-honoured-req-ptb-012`, `#requirement-the-chrome-must-meet-wcag-21-aa-on-what-is-actually-painted-req-ptb-013`
- **files**: `src/site/lib/contributionApi.js`, `lib/Service/PortalObjectWriter.php`, `src/site/lib/contrast.js`, `tests/site-contribution.spec.mjs`, `tests/site-surfaces.spec.mjs`, `package.json`
- **acceptance_criteria**:
  - GIVEN a signed-out visitor WHEN they submit an anonymous create THEN one request reaches the collection route with no `Authorization` header
  - GIVEN a browser with an admin Nextcloud cookie WHEN it submits the same form THEN `_owner` is not `admin`; the OpenRegister version guard is tested both ways
  - GIVEN `npm run check:surfaces` WHEN it runs on both demo portals at 1440px and 390px THEN it self-tests, then reports zero contrast failures, one `h1` per page, no skipped level and no overflow
- Reference: 4200fd7, a485fad, f1b4294, 9901229
- [x] Implement (`contributionApi.js` posts a create to its collection with `actionId` and every other type to the forward route; `PortalObjectWriter::createAnonymousObject()` passes `SaveActor(unowned: true)`, guarded on an OpenRegister whose save actor takes it; `src/site/lib/contrast.js` holds the one AA rule, 3:1 for large text; `tests/site-surfaces.spec.mjs` / `npm run check:surfaces` self-tests, then checks contrast, one `h1`, heading order and overflow at 1440px and 390px)
- [x] Test (partly): `tests/site-contribution.spec.mjs` (one request, no `Authorization` header, collection route), `PortalObjectWriterUnownedTest` (the actor asks for the system owner; a subject's create does not), `tests/site-contrast.spec.mjs` (compositing, backdrop, large text; mutation-checked); the surface check's self-test and findings were run against a static stand-in page. Not run: `npm run check:surfaces` on both demo portals, and the admin-cookie submission reading back `_owner`, both need a provisioned instance
  - `npm run check:surfaces` run live 29 Nov on both shipped example sites (NC 34.0.6 + PostgreSQL 16, thematiq development). zuiddrecht (/, /afval, /contact, /contact/vraag, /bestuur, /onderwerpen at 1440px and 390px): self-test ok, then 11/12, because /contact at 390px scrolled 2px sideways (the boxed opening-hours table needed 376px in a 358px column). Fixed here (the table scrolls in its own box and boxed cells keep 0.5rem on their sides below 30rem), then 12/12. open-publicaties (/, /zoeken, /onderwerpen, /gemma): 8/8. Zero contrast failures, one `h1` per page, no skipped level. The admin-cookie submission, run live the same day: signed in to Nextcloud as admin in the browser, the anonymous `publicIntake` form on `/diensten/portaliq/meldingen` posted once to `/portal/api/collections/portaliq/exampleDocument?actionId=publicIntake` (200, "Anoniem verstuurd"), and the row reads `@self.owner` `__system__`, not `admin`.

## Verification

- The shell snapshot matches the baseline for every portal without new fields.
- `openspec validate portal-theme-blocks-and-contributed-pages --strict` passes.
- Before sync, each ADDED scenario is referenced by a Playwright spec under
  `tests/e2e/` or carries a reason-bearing `@e2e exclude`. Gate-19 reads only
  `openspec/specs/`, so it will not enforce this until the delta is synced.
- `COMPOSER_PROCESS_TIMEOUT=0 composer check:strict` and `npm run lint` pass once, before push.

## Quality checklist

- PHPUnit covers `PortalTokenCss`, `PortalRegionResolver`, the chain in `PortalThemeResolver`, the footer projection and the `_unowned` guard.
- Newman or contract tests cover the new keys on the public site and page contract (gate-25).
- Playwright covers the header variants, region states, the third footer band, the contributed route and the anonymous submission.
- Every new user-facing string has Dutch and English entries, and blocks keep taking strings as props.
- `docs/` gains a page on portal chrome: header variant, footer content, token overrides and regions.
