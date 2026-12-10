# Proposal: mijn-pages-on-grid

## Why

Ruben decided on 7 Dec 2026 that both of portaliq's page models move onto the shared grid and the in-place edit mode. `pages-on-shared-widget-gallery` does that for the public website pages (schema `page`). This change does it for the signed-in Mijn pages.

A Mijn page today is a contribution page: an app provisions a `portalPage` with `pages[].blocks[]` (collection, detail, citizenCase, kpi, inbox, steps, documents, timeline, messages, greeting and more). The portal lays those blocks out with `portal.blockLayout`: a place (`top`, `main` or `aside`), an `order`, `hidden`, a display, a heading and a line (`src/site/lib/blockLayout.js`, `lib/Service/Cms/PortalBlockLayout.php`). There is no grid and no editor. An organisation that wants a block wider, beside another or higher on the page has to ask for a change to its portal object.

## What changes

- **Block types become registry widgets.** Each contributed block type is registered in the shared `dashboardWidgetRegistry` as a `mijn*` widget (`mijnCases`, `mijnSteps`, `mijnInbox` and so on). Its props name the block (app, page, type, collection) and carry the presentation that `blockLayout` carries today. Its form configures that presentation in the kit's settings window `CnWidgetSettingsModal`.
- **A Mijn page can have a grid.** A new schema, `portalPageGrid`, holds one grid per portal, app and page, with a published `body` and a `draftBody`, in the stored widget shape pages use.
- **Migration, one page at a time.** A page without a published grid keeps rendering through `blockLayout`, unchanged. A page with one renders through the grid, with the same GridStack-free `WidgetGrid` the public pages use. An editor converts a page by editing it: the first grid is computed from the blocks and `blockLayout`, and residents see it only once it is published. "Standaardindeling herstellen" removes the grid again.
- **The same edit mode.** On a Mijn page the buildiq square opens edit mode in place, with the shared picker and dialog, for a Nextcloud editor on the Nextcloud origin. The square stands in the header's utility row. The editor previews the page as a chosen preview account ("Bekeken als Fenna Roelofs, eigenaar"), read only, or with sample content when none is chosen. The portal's page editor groups may edit, checked at the write.
- **The grid cannot widen access.** A grid only arranges the blocks the normalised contribution offers. A widget naming a block the contribution no longer offers renders nothing for a resident. A block an app adds later stands below the grid until an editor places it.

## Impact

- New: schema `portalPageGrid` in `lib/Settings/portaliq_register.json`; `lib/Service/Cms/PortalPageGridService.php`; `src/editor/mijnGrid.js` (the conversion); `src/editor/registerMijnWidgets.js`; the `mijn*` forms; portal property `previewAccounts` and a read-only preview endpoint.
- Changed: `PageEditorService` (the editor groups reach `portalPageGrid`, as they reach `page` and `menu`), the portal API that serves a contribution page (the published grid beside the blocks), `src/site/pages/collections/ContributionPage.vue` (grid or `blockLayout`), `CmsEditorController::editingContext` (Mijn routes).
- Unchanged: `portalPage` (the contributing app's object), `portal.blockLayout` for unconverted pages, the resident's scoping and trust filtering.
- Depends on `pages-on-shared-widget-gallery`.
