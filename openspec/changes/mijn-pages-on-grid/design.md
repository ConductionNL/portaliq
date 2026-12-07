# Design: mijn-pages-on-grid

## Context

- `portalPage` is owned by the app that provisions it and is "never publicly readable; the built-in provider is the only reader, server-side" (its schema description). Re-provisioning by the app replaces it.
- `portal.blockLayout` (at most 24 entries) is a portal setting. Portal settings are scoped to the portal's admin scope, and content rights and settings rights stay apart (REQ-ORA-007).
- The site draws a contribution page with `src/site/pages/collections/ContributionPage.vue`, `pageBlocks.js` and the block components in `src/site/components/mijn/`, laid out by `blockLayout.js`.
- The `page` schema's write rules come from the editor groups (portal-page-designer, "Who may edit pages"), and REQ-PIE-012 does the same for `menu`.

## Decisions

### D1. The grid gets its own schema

`portalPageGrid` holds `{portal, app, page, body, draftBody}`, where `body` and `draftBody` are `{type: 'grid', widgets: [...]}` in the stored widget shape of `page` (`id`, `widgetKey`, `slot`, `gridX`, `gridY`, `gridWidth`, `gridHeight`, `props`). There is at most one per `portal`, `app` and `page`.

Why not on `portalPage`: the contributing app owns it and replaces it on re-provisioning, so an editor's layout would be lost. Why not on `portal`: writing the portal object needs settings rights, and opening it to editors would open the sign-in, the domains and the theme too. A schema of its own carries its own write rules (D5) and nothing else.

### D2. Block widgets carry the block reference and its presentation

Every block type is registered as `mijn<Type>` (`mijnCollection`, `mijnDetail`, `mijnCitizenCase`, `mijnKpi`, `mijnCalendar`, `mijnNews`, `mijnTasks`, `mijnInbox`, `mijnCases`, `mijnSteps`, `mijnDocuments`, `mijnTimeline`, `mijnMessages`, `mijnGreeting`, `mijnAction`, `mijnCta`, `mijnRichText`). A widget's props are:

- `block`: `{app, page, type, collection, blockDisplay?, blockTogether?}`, which names a block of the normalised contribution the same way a `blockLayout` entry does;
- the presentation a `blockLayout` entry carries for that type: `display`, `label`, `labels`, `line`, `lines`, `open`, `drafts`, `opensRow`, `rows`.

The renderer is the block component the site draws today. The registry entries carry `public: true` (the portal origin mounts them) and `surfaces: ['portal-mijn']`, so they are never offered on a public page. Their data is the resident's, read through the portal API under the resident's scope, as today.

### D3. Rendering: grid when published, blockLayout otherwise

The portal API that serves a contribution page adds the page's published grid (`body` only, never `draftBody`) when one exists. The site then draws the page with `WidgetGrid` and `cellStyleOf`, GridStack-free. Without a published grid it draws through `blockLayout`, exactly as before. The server filters the grid against the normalised contribution before it answers (D4).

### D4. Fail closed

A grid arranges blocks; it does not grant them. The server drops every grid widget whose `block` the normalised, trust-filtered contribution for this resident does not hold. A block the contribution holds and no grid widget names is appended below the grid's last row, full width, in contribution order. So an app's new block shows up, and a removed one disappears, without an editor.

### D5. Who may write

Applying the editor groups writes them into `portalPageGrid`'s create, update and delete rules, as REQ-PIE-012 does for `menu`. The read rule names `portaliq-medewerkers` only. Residents never read the object; the portal API reads it server-side. REQ-PIE-009 holds: only a Nextcloud user who passes `mayEdit()` is offered editing, never a portal account, and never on a custom portal domain. This is the recommendation of open question Q2.

### D6. The first grid comes from blockLayout

`src/editor/mijnGrid.js` computes a page's first grid from its blocks and the portal's `blockLayout`:

- `top` blocks: rows across all 12 columns, in their order;
- `main` blocks: 8 columns from column 0, stacked;
- `aside` blocks: 4 columns from column 8, stacked beside the main blocks;
- a page that places nothing aside: every `main` block 12 columns wide;
- heights from each widget's `defaultSize`;
- `hidden` blocks are not placed, and the picker offers them under "Verborgen blokken".

The presentation of each block's `blockLayout` entry moves into its widget's props. The editor saves that as a draft; residents see it only after publishing. Publishing converts the page. "Standaardindeling herstellen" deletes the page's `portalPageGrid`, and the page renders through `blockLayout` again.

### D7. Edit mode without a resident

An editor is a Nextcloud user without a resident session, so no resident data can be read. On a Mijn route the editing context answers `canEdit` for an editor, and the site opens the page's edit mode without asking for a resident sign-in. Each block widget renders its `sampleContent` with `preview: true` and sends no request. That is the recommendation of open question Q1.

## Risks

- **A grid that looks different from blockLayout.** The computed first grid is close to, not identical with, the `aside` layout, whose side column has a fixed width. Mitigation: the editor shows the draft before anything is published, and the site keeps `blockLayout` until then.
- **A resident sees a block twice.** A block placed on the grid and also listed in `blockLayout` must render once. D3 renders from one source per page, never both.
- **Many portals, many grids.** One object per page; a portal with twelve contributed pages holds at most twelve.

## Open questions for Ruben

These belong to the list in `pages-on-shared-widget-gallery/design.md`:

- **Q1.** What an editor sees in a Mijn block while editing. Recommendation: sample content in the block's real shape.
- **Q2.** Who may edit a portal's Mijn pages. Recommendation: the page editor groups, checked at the write on `portalPageGrid`.
