# Proposal: pages-on-shared-widget-gallery

## Why

Ruben asked on 7 Dec 2026 that portaliq's page building reuse launchpad's grid and widget modal instead of a concept of its own, and that a page can be edited from the page itself. He decided:

- Adding a widget uses launchpad's gallery, made shared in nextcloud-vue as `CnWidgetPicker`. A click adds a card, and a card can be dragged onto the grid while the window gives way.
- Configuring a widget uses nextcloud-vue's `CnAddWidgetModal`. It replaces portaliq's side inspector.
- The buildiq button on the page opens that page's edit mode in place. That is his rule of 18 Oct 2026: arranging a page lives under the buildiq button, and apps get no layout button of their own.

The grid is shared already. The site editor draws `CnDashboardGrid` over the shared `dashboardWidgetRegistry`. What is still portaliq's own is the gallery (`WidgetPalettePanel.vue`), the inspector (`widgetForms.js` and its panel) and the pencil control (`SiteEditButton.vue`) with "Deze pagina bewerken". Portaliq's public widgets are also not in the shared registry: the `nl*` NL Design System widgets describe themselves in `meta.js` files, not with registry forms.

## What changes

- **Registry**: portaliq registers its public widgets in the shared `dashboardWidgetRegistry` with `public: true`, `noChrome: true` and a real `form`: the `nl*` widgets, the site blocks, `siteNavigation`, `sharedBlock`, `contributions`, `form`, the intake blocks and `report`. The registration runs in the editor bundle and the admin bundle, never in the visitor bundle.
- **Adding**: both hosts (the admin designer and the site edit mode) open `CnWidgetPicker` with portaliq's catalogue, and mount `CnWidgetDropOutline` beside the grid. A click selects; "Widget toevoegen" or a double click places at the first free spot; a drag places at the drop. Widgets that cannot go on a public page are shown greyed. `WidgetPalettePanel.vue` and `paletteDrag.js` go.
- **Edit bar**: launchpad's edit bar without Kolommen and Dashboardinstellingen, with Weggooien.
- **Configuring**: Configure on a placed widget opens `CnAddWidgetModal` on its `{type, content}`. The side inspector goes.
- **Mapping**: `{type, content}` maps to `{widgetKey, props}` and back. Storage stays in OpenRegister `page.body` and `page.draftBody`, in the stored widget shape of today.
- **Entry**: the pencil control becomes the buildiq square (`CnBuildiqSquare` from `@conduction/nextcloud-vue/public`), in the header's utility row beside the signed-in pill. Its "Pagina bewerken" opens edit mode in place, as "Deze pagina bewerken" did. `?cn_edit=1` on a site address opens it too, the way `cn_edit=1` opens a manifest app in edit mode.
- **Unchanged**: the visitor bundle stays free of GridStack, the picker and the forms, and a published page renders pixel for pixel as before. REQ-PIE-009 stays: no editing on a custom portal domain, and never by a portal account.

## Impact

- New: `src/editor/registerPortalWidgets.js`, `src/editor/FieldListForm.vue`, `src/editor/portalCatalogue.js`.
- Changed: `src/editor/PageGridEditor.vue`, `src/editor/SiteEditMode.vue`, `src/editor/widgetForms.js`, `src/views/PageLayoutDesigner.vue`, `src/site/App.vue`, `src/site/widgets/*/meta.js` (gallery fields).
- Removed: `src/editor/WidgetPalettePanel.vue`, `src/editor/paletteDrag.js`, `src/site/components/SiteEditButton.vue`, the inspector panel.
- No PHP, register or route change. `GET /api/cms/editing-context` keeps its answer.
- Depends on nextcloud-vue `shared-widget-gallery` on npm. Launchpad's `adopt-shared-widget-gallery` lands first, so the shared picker is proven on its reference host before portaliq moves.
- Followed by `mijn-pages-on-grid`, which puts the signed-in Mijn pages on the same grid and edit mode.
