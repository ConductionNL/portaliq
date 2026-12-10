# Design: pages-on-shared-widget-gallery

## Context

Facts as of 7 Dec 2026 (portaliq development 0196714):

- The editor core is `src/editor/` (`pageEditor.js`, `gridModel.js`, `pageSaver.js`, `editHistory.js`, `geometry.js`), mounted by two hosts: the admin designer (`/pages/:id/layout` and the page's Indeling tab) and the site edit mode (`SiteEditMode.vue`, lazily loaded as `portaliq-site-editor.js`). REQ-PIE-002 keeps them on one core.
- A stored placement is `{id, widgetKey, slot, gridX, gridY, gridWidth, gridHeight, props?}` (`gridModel.storedWidget`), in `page.body.widgets` and `page.draftBody.widgets`.
- The visitor renders with `src/site/components/WidgetGrid.vue`, a CSS grid placed through `cellOf`/`cellStyleOf` (`src/editor/geometry.js`). Its `PUBLIC_WIDGETS` map and the `nl*` loaders decide what a public origin mounts.
- The `nl*` widgets (about 56) describe themselves in `src/site/widgets/*/meta.js`: `key`, `group`, `label`, `nlds`, `synonyms`, `fields`, `defaultSize`, `scope`. Fields may carry a `picker` (`source` or `columns`) that reads the public index an app declares.
- `SiteEditButton.vue` is a pencil in the bottom-right corner, shown once `GET /api/cms/editing-context` answers `canEdit: true`. Its menu holds "Deze pagina bewerken", "In de beheeromgeving openen", "Alle pagina's" and "Nieuwe pagina".
- In other apps, the buildiq button opens edit mode in place from the page's action row (`CnBuildiqEditButton`, nextcloud-vue `buildiq-edit-shell`, hydra ADR-101, formerly cited as ADR-041). An admin settings page links to the app with `cn_edit=1`, which opens it in edit mode once (`admin-buildiq-square`).

## Decisions

### D1. Registration happens where editing happens

`src/editor/registerPortalWidgets.js` registers every portaliq public widget with `registerDashboardWidget()`. The editor bundle and the admin bundle import it. The visitor bundle does not: it keeps rendering through `PUBLIC_WIDGETS` and the loaders, so its size and its output stay as they are.

Each entry carries:

- `renderer`: the same lazy component the visitor mounts, so the editor shows what the visitor sees;
- `form`: a real form component (D2);
- `public: true`, `noChrome: true` (no Appearance block, no title, no card chrome, so nothing in the settings window can add a style the visitor would not draw);
- `surfaces: ['portal-page']`;
- the gallery fields from the widget's meta: `kind` from `group`, `displayName` from `label`, `description`, `synonyms` (with the `nlds` name added), `defaultSize`, `sampleContent`.

A unit test holds the registry and the visitor's allow-list together. Every key portaliq registers `public: true` is mounted by the visitor, and every key the visitor mounts is registered with a form.

### D2. One field-list form for the meta-described widgets

`src/editor/FieldListForm.vue` is a registry form built from a meta's `fields`. It emits `update:content` and offers `validate()`, as the kit's settings window expects. The field kinds are those the inspector supports today. A field with `picker: 'source'` or `'columns'` mounts `PublicSourcePicker`. `registerPortalWidgets.js` creates one form per widget from its fields.

Why in portaliq and not in nextcloud-vue: the pickers read the public index an app declares through portaliq's API. The generic part, a form from a field list, is small. It can move to the library when a second app needs it.

The site blocks, `form`, the intake blocks and `report` keep their dedicated editors (`FormFieldList.vue`, `reportCaseTypes.js`, `reportExclusion.js`), wrapped as registry forms.

### D3. The mapping is one pair of functions

`widgetForms.js` keeps the pair it has and the dialog uses it both ways:

- `formWidgetFor(widget)` gives `{type: widget.widgetKey, content: {...widget.props}}`;
- `propsFromFormContent(content)` gives the props to store.

Geometry, `id` and `slot` never pass through the dialog. A submit replaces the placement's `props` and keeps the rest. The stored shape, `storedWidget()`, does not change, so existing pages need no migration.

### D4. The catalogue

`src/editor/portalCatalogue.js` builds the picker's cards with `widgetCatalogue({surface: 'portal-page', host: 'public', alsoFrom: ['portal-mijn']})`. The kinds are the six groups of REQ-SNW-001 in their order (Inhoud, Navigatie, Formulieren, Terugkoppeling, Mijn omgeving, Opmaak). On a public page both hosts show the widgets the public renderer will not mount, and the Mijn omgeving blocks, greyed with "Niet op een openbare pagina", after the available cards (board `portaliq/PtSiteWidgetGallery`). They are shown, not hidden.

Placing follows launchpad (nextcloud-vue REQ-SWG-004): a click selects, "Widget toevoegen" or a double click places at the first free spot, a drag places at the drop. The grid outlines the first free spot ("Een nieuwe widget komt hier") and the new widget is selected, so the author sees where it went.

### D5. Configure is the shared dialog

A placed widget's bar offers Configure and Remove, as the inspector did. Configure opens `CnWidgetSettingsModal` with `widget` from D3, `pageName` set to the page title, `appearance` and `deletable` off (8 Dec 2026, hydra `shared-page-editor-kit` 4.2; it was `CnAddWidgetModal`). Adding a widget whose form has required fields opens the dialog after the drop. Cancel then removes the new widget from the draft, as launchpad's REQ-WDG-051 does.

The text toolbar (Kop, Vet, Cursief, Lijst, Link) lives in `MarkdownField.vue`. Portaliq registers its own form for `markdown` in its bundles, wrapping the toolbar. Last-registration-wins keeps that override inside portaliq's bundles. Moving the toolbar into the library's markdown form is a later change.

### D6. The buildiq square is the one entry point

`src/site/App.vue` passes `CnBuildiqSquare` to the site header, which draws it in its utility row beside the signed-in pill (the board Header's `beheer` place), on public pages and on Mijn pages alike. `available` comes from the editing-context probe. The menu is headed "Bewerken met buildiq" with the page's title and publication state, and ends with "Alleen zichtbaar voor wie deze pagina mag bewerken, op het Nextcloud-adres." Its actions (board `portaliq/PtSitePage`):

| Not editing | Editing |
|---|---|
| Pagina bewerken (only when the route has a page) | Concept opslaan |
| Widget toevoegen… (disabled, "bij bewerken") | Widget toevoegen… |
| Pagina's… | Pagina's… |
| Menu… | Menu… |
| In de beheeromgeving openen (link) | Annuleren |

"Pagina bewerken" lazily loads the editor bundle and opens edit mode in place, as "Deze pagina bewerken" did. Publish, discard, undo and redo stay in the edit bar (D8). A new page is made from "Pagina's…". This mirrors `CnBuildiqEditButton`'s menu (Edit page ⇄ Save page, Add widget… disabled outside edit mode, Edit pages…, Edit menu…, Cancel), in the portal's words.

`?cn_edit=1` on a site address opens edit mode once, after the probe allows it, and is then removed from the address. The admin designer's link to the site uses it, so "edit on the site" is one click from the admin.

### D7. What the visitor downloads

The visitor bundle gains only `CnBuildiqSquare` (one glyph, one menu, no `@nextcloud/*`) in place of `SiteEditButton`. The picker, the outline, the dialog, GridStack and every form stay in `portaliq-site-editor.js`. The 410 KiB budget of REQ-PIE-007 stands. A published page renders through the same `WidgetGrid` and `cellStyleOf`, so it is pixel-identical. A screenshot comparison of the example site's pages before and after is part of the tasks.

### D8. The edit bar is launchpad's, without its dashboard controls

Edit mode shows one bar across the top: "Je bewerkt {page}", "Concept · {n} wijzigingen", then Ongedaan maken, Opnieuw, Widget toevoegen, Concept opslaan, Weggooien and Publiceren (boards `portaliq/PtSiteEditMode`, `kvk/PtHomeEdit`). Launchpad's Kolommen and Dashboardinstellingen are left out: the site grid is always twelve columns and has no settings of its own. Weggooien is the discard of portal-page-designer.

## Risks

- **Fifty-six forms at once.** A field the inspector handled and `FieldListForm` does not would lose an author's control. Mitigation: a test renders every meta through `FieldListForm` and asserts one control per field.
- **Override warnings.** Overriding `markdown` warns in development. That is intended and named in the registration.
- **Picker in a themed page.** The site edit mode draws in the portal's theme. `CnWidgetPicker` uses Nextcloud CSS variables, which the site does not define. Mitigation: `SiteEditMode.vue` already maps the editor's variables onto the theme's tokens, and the picker gets the same mapping. It must reach AA contrast (the editor notices requirement).

## Decisions on the open questions (Ruben, 7 Dec 2026)

The questions of the first draft are closed. Ruben answered on 7 Dec 2026:

- **Q1, what an editor sees in a Mijn block while editing:** follow the board (design-system #1434, `kvk/PtHomeEdit`). The editor previews the page as a chosen account ("Bekeken als Fenna Roelofs, eigenaar"), and each widget shows that account's data. Where no account is chosen, each block shows sample content in its real shape. Specified in `mijn-pages-on-grid` (REQ-MPG-006, REQ-MPG-009).
- **Q2, who may edit a portal's Mijn pages:** the portal's page editor groups, checked at the write on `portalPageGrid`, not `adminGroups` (REQ-MPG-007).
- **Q3, where the buildiq square stands:** in the header's utility row, beside the signed-in pill (the board Header's `beheer` place), on the site and on Mijn pages alike (D6, the entry point requirement).
- **Q4, `CnBuildiqEditButton`'s "Add widget…" for every manifest-rendered app:** a later change of its own; out of scope for this programme.
- **Q5, click behaviour:** launchpad's. A click selects; "Widget toevoegen" or a double click places at the first free spot; a drag places at the drop. Made a requirement for every host in nextcloud-vue (REQ-SWG-004); REQ-SNW-002 and REQ-PIE-002 follow it.

Board decisions folded in at the same time: on a public page the gallery shows the widgets that cannot be placed there greyed with "Niet op een openbare pagina", not hidden (D4); the portal edit bar is launchpad's without Kolommen and Dashboardinstellingen, with Weggooien (D8, REQ-PGW-006).
