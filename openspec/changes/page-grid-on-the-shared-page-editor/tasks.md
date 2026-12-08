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

- [ ] 3.1 Live e2e: site-page-editing, site-widget-palette, site-shared-page-blocks, page-public-on-purpose.
- [ ] 3.2 Board comparison against PtPage on design-system main.
- [ ] 3.3 Tick hydra `shared-page-editor-kit` 4.3.
