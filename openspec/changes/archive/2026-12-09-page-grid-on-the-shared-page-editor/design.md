# Design: page-grid-on-the-shared-page-editor

## D1 Embedded, host-driven

`CnPageEditor` runs `embedded` with `hostAdds`, `hostConfigures` and `hostHistory`, exactly as launchpad's edit mode (launchpad `src/services/editCanvas.js`) and buildiq's body canvas (`services/placementCanvas.js`). Portaliq's `createPageEditor()` stays the only owner of the draft. On each `change` the fold service compares the emitted `cnPage` with the controller's widgets: a move or resize writes only geometry (`editor.applyLayout`), a remove calls `editor.removeWidget`, a duplicate `editor.duplicate` (added to the controller if missing). `add` calls the controller's place path with the spot the kit hands (`{ x, y, w, h, makeRoom }`); `configure` calls the existing `configure(id)`.

## D2 One page shape

The page goes in as `toCnPage(state.widgets, 'manifest-v2')`, the same reader `check:cnpage` runs over 211 shipped pages. Nothing is written in `cnPage` shape: the controller keeps storing manifest-v2 entries, so the stored format does not change and no migration is needed.

## D3 The cell

Portaliq's preview, warnings and origin line render in the kit's `#widget` slot. The kit's widget menu replaces the cell bar; Remove goes through the kit's `CnRemoveWidgetDialog`. A widget without a form keeps Configure disabled with "This block has no settings" (through `canConfigure` if the kit has it, else portaliq's `hostConfigures` handler answers with that notice).

## D4 Grid look

`gridProps` carries portaliq's 12 columns and cell height so the canvas looks as today (board PtPage).
