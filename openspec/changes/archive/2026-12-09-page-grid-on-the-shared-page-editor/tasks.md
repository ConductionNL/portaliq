# Tasks: page-grid-on-the-shared-page-editor

## 1. Fold service

- [x] 1.1 `src/editor/editCanvas.js`: `toEditPage(widgets)` (manifest-v2 widgets to `cnPage` v1 via the kit's `toCnPage`) and `foldEditPage(editor, before, after)` (move/resize = geometry only, remove, duplicate; other keys untouched).
- [x] 1.2 Unit tests: every page under `lib/Settings` folds back unchanged; a move changes only `gridX/gridY/gridWidth/gridHeight`.

## 2. Canvas

- [x] 2.1 `PageGridEditor.vue` mounts `CnPageEditor` (`embedded`, `hostAdds`, `hostConfigures`, `hostHistory`, `gridProps`) in place of its own `CnDashboardGrid`; the picker and drop outline wiring that the kit now owns is removed.
- [x] 2.2 Cell content (preview, not-public warning, Mijn origin line, width line) through the kit's `#widget` slot; the own cell bar removed.
- [x] 2.3 Undo and redo stay the controller's (REQ-PIE-004); the newer-save check stays (REQ-PIE-005).
- [x] 2.4 e2e ids moved (`designer-configure-*`, `designer-remove-*` to the kit's ids); `check:specs`, `build:admin`, `build:site` green.
  Done 8 Dec 2026: `designer-widget-picker` is `cn-widget-picker`, Configure goes through the widget menu (`tests/e2e/kit-page-editor.ts`); no e2e used `designer-remove-*`. Not run live yet (3.1).

## 3. Verify

- [x] 3.1 Live e2e: site-page-editing, site-widget-palette, site-shared-page-blocks, page-public-on-purpose.
  Run 8 Dec 2026 on a sandbox Nextcloud 34 (sqlite, OpenRegister main 80d9aaa2, portaliq development 02927b36, ci-seed.sh):
  site-page-editing 7 passed / 1 skipped (S5: add by click and by drag, configure, draft, publish on the kit canvas);
  page-public-on-purpose and mijn-page-editing green; site-shared-page-blocks REQ-SPB-002 green after moving it from the
  removed inspector to the settings dialog. Still red, not the canvas: site-widget-palette (4) and REQ-SPB-005 look for
  `widget-palette`, the palette deleted when the shared picker came in (pages-on-shared-widget-gallery); they need
  rewriting to `cn-widget-picker` (picker adoption, lane PG). The palette spec also seeds portal `demo` (set
  PORTALIQ_E2E_PORTAL on an instance without it).
  Run 9 Dec 2026 (widget-kit-3; sandbox NC34 sqlite, OpenRegister main, portaliq development 605d58e0 on nextcloud-vue
  2.312.0-dev.87): site-page-editing 8 passed / 1 skipped (S3 keyboard move and S4 green here, so the 9 Dec PostgreSQL
  reds were the slower stack, not the canvas); site-widget-palette and REQ-SPB-005 rewritten from the deleted palette to
  the shared picker (`cn-widget-picker-*`; lane PG is closed): site-shared-page-blocks 3/3, site-widget-palette 3/4.
  Rewriting it found that opening the picker no longer put the caret in its search and closing it no longer gave the
  focus back (REQ-SNW-004): `PageGridEditor` now moves the focus itself (the picker is a dialog the host opens from its
  own button). The fourth, Escape in the search, waits on nextcloud-vue#3403 (NcModal skips Escape in a text field).
  Done 9 Dec 2026 (widget-kit-3; sandbox NC34 sqlite, OpenRegister main, portaliq development on nextcloud-vue
  2.312.0-dev.89, which carries #3403; ci-seed.sh + seed-cms.sh, PORTALIQ_E2E_PORTAL=open-tilburg): the four specs
  together 18 passed / 1 skipped: site-widget-palette 4/4 (Escape in the search closes the picker), site-shared-page-blocks
  3/3, site-page-editing and page-public-on-purpose green.
- [x] 3.2 Board comparison against PtPage on design-system main.
  Pass (widget-kit-3, 8 Dec 23:15Z, sandbox NC34 at 1440x900, page /afval of the Zuiddrecht set, standalone
  /pages/:id/layout and the page's Layout tab): (1) the kit's widget menu fell into flow above every cell, so the "…"
  stood alone over the widget and the cell's bottom border was pushed out of its grid item (NcActions'
  `.action-item { position: relative }` outweighed the kit's corner rule): fixed in nextcloud-vue#3393, verified by
  patching the built stylesheet; (2) Discard draft now reads as destructive (error colour), as the board's Concept
  verwijderen; (3) on the standalone route the title sat under Nextcloud's navigation toggle: it now starts after it.
  Kept on purpose: Configure opens the kit's settings dialog instead of the board's inspector column (hydra 4.2,
  REQ-PIE-013); Publish and History sit in the layout bar (the page header has View, Edit, More). Done 9 Dec 2026:
  nextcloud-vue 2.312.0-dev.87 carries #3393 (the menu rule `.cn-page-editor__cell > .cn-page-editor__menu` is in the
  bundled stylesheet); portaliq bumped to it, `check:specs`, `build:admin`, `build:site` green.
- [x] 3.3 Tick hydra `shared-page-editor-kit` 4.3.
  Done 9 Dec 2026 together with 4.1 (portaliq's site palette is the kit picker, its specs green live).
