# Proposal: page-grid-on-the-shared-page-editor

## Why

Ruben, 7 Dec 2026: "all widget builders (launchpad, buildiq and portaliq) should reuse the same modals and the same way of building a page." The hydra change `shared-page-editor-kit` puts that kit in nextcloud-vue. Portaliq already takes the kit's picker (`CnWidgetPicker`, `CnWidgetDropOutline`), its settings window (`CnWidgetSettingsModal`, task 4.2) and its publish and history dialogs (task 4.3, first half). What is still portaliq's own is the canvas: `src/editor/PageGridEditor.vue` mounts `CnDashboardGrid` itself and draws its own cell bar (Configure, ✕), its own drag and drop wiring and its own empty state. Launchpad (`edit-mode-on-the-shared-page-editor`, launchpad#3917) and buildiq (buildiq#2293, #2296) now draw that canvas with the kit's `CnPageEditor`. This change does the same for portaliq, closing hydra task 4.3.

## What changes

- **The canvas is `CnPageEditor`**, mounted `embedded` (no toolbar of its own, every change emitted), with `hostAdds` (the picker's add or drop is placed by portaliq's editor controller), `hostConfigures` (Configure opens portaliq's `CnWidgetSettingsModal` path as today) and `hostHistory` (undo and redo stay the controller's, REQ-PIE-004). The page is read as `cnPage` v1 through `toCnPage(page, 'manifest-v2')` (the format `check:cnpage` already proves round-trips, portaliq#4006) and every change folds back into the controller through one fold service.
- **The controller stays the one editor core** (REQ-PIE-002): `createPageEditor()` keeps the draft, selection, undo/redo, save and the newer-save check (REQ-PIE-005). `CnPageEditor` holds no page state portaliq does not hand it.
- **Portaliq's cell content stays portaliq's**, through the kit's `#widget` slot: the public preview (the same resolution the public renderer uses), the not-public warning, the Mijn origin line (REQ-MPG-005) and the width line. The cell bar (Configure, ✕) is replaced by the kit's widget menu (Configure, Duplicate, Remove with the shared remove dialog).
- **What does not change**: the markdown page view (REQ-PIE-001), the traffic warning, `SiteEditMode` and `PageLayoutDesigner` as the two hosts, the stored page format.

## Impact

- Changed: `src/editor/PageGridEditor.vue` (canvas, cell bar and drag wiring replaced by `CnPageEditor`), new `src/editor/editCanvas.js` (to and from `cnPage`, fold a change into the controller), e2e ids `designer-configure-*` and `designer-remove-*` move to the kit's `cn-page-editor-configure-*` / `cn-page-editor-remove-*`.
- Needs nextcloud-vue with `CnPageEditor` `embedded`, `hostAdds`, `hostConfigures`, `hostHistory` and `gridProps` (in `@dev` since 2.312.0-dev.82).
- Coordinate with lane PG: the Mijn pages (`mijn-pages-on-grid`) mount the same `PageGridEditor`, so they move with it.
