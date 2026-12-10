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

Applying the editor groups writes them into `portalPageGrid`'s create, update and delete rules, as REQ-PIE-012 does for `menu`. The read rule names `portaliq-medewerkers` only. Residents never read the object; the portal API reads it server-side. Membership of the portal's `adminGroups` does not by itself allow the write. REQ-PIE-009 holds: only a Nextcloud user who passes `mayEdit()` is offered editing, never a portal account, and never on a custom portal domain. Ruben decided this on 7 Dec 2026 (Q2).

### D6. The first grid comes from blockLayout

`src/editor/mijnGrid.js` computes a page's first grid from its blocks and the portal's `blockLayout`, in the old order, as board `kvk/PtHomeEdit` draws it:

- `top` blocks: rows across all 12 columns;
- `main` blocks: rows across all 12 columns, stacked;
- `aside` blocks: the last four columns, stacked beside the last `main` block, which then takes the first eight;
- heights from each widget's `defaultSize`;
- `hidden` blocks are not placed, and the picker offers them under "Verborgen blokken".

Each converted widget's strip names its old place ("was: hoofd, 2"), so an editor recognises the page, and the edit mode says the page was converted and that visitors see the old layout until it is published.

The presentation of each block's `blockLayout` entry moves into its widget's props. The editor saves that as a draft; residents see it only after publishing. Publishing converts the page. "Standaardindeling herstellen" deletes the page's `portalPageGrid`, and the page renders through `blockLayout` again.

### D7. Edit mode previewed as a chosen account

An editor is a Nextcloud user without a resident session. On a Mijn route the editing context answers `canEdit` for an editor, and the site opens the page's edit mode without asking for a resident sign-in. Ruben decided on 7 Dec 2026 (Q1) to follow board `kvk/PtHomeEdit`: the editor previews the page as a chosen account, "Bekeken als Fenna Roelofs, eigenaar", and each widget shows that account's data.

The accounts are limited to those the portal offers for preview: the example residents of an installed example set, and the accounts the portal's admin scope lists in a new portal property, `previewAccounts`. The server reads the blocks under that account's scope and trust level, read only: no action, write or forward runs, nothing is marked read, and the audit trail records the editor and the account. Without a chosen account, each block renders its `sampleContent` in its real shape with `preview: true` and sends no data request.

Why limited: an editor is not a case handler. Letting the page editor groups read any resident's cases would give a content role access to personal data it has no need for. The example residents and a portal's named demo accounts are enough to see a page as a resident does.

## Risks

- **A grid that looks different from blockLayout.** The computed first grid is close to, not identical with, the `aside` layout, whose side column has a fixed width. Mitigation: the editor shows the draft before anything is published, and the site keeps `blockLayout` until then.
- **A resident sees a block twice.** A block placed on the grid and also listed in `blockLayout` must render once. D3 renders from one source per page, never both.
- **Many portals, many grids.** One object per page; a portal with twelve contributed pages holds at most twelve.

## Decisions on the open questions (Ruben, 7 Dec 2026)

- **Q1, what an editor sees in a Mijn block while editing:** the board `kvk/PtHomeEdit` (design-system #1434). The page is previewed as a chosen account ("Bekeken als Fenna Roelofs, eigenaar") and each widget shows that account's data; with no account chosen, sample content in the block's real shape (D7, REQ-MPG-006, REQ-MPG-009). The limit to preview accounts, the read-only rule and the audit record are this spec's safeguards; Ruben did not rule on them separately.
- **Q2, who may edit a portal's Mijn pages:** the portal's page editor groups, checked at the write on `portalPageGrid`, not `adminGroups` (D5, REQ-MPG-007).
- **Q3, where the buildiq square stands:** in the header's utility row beside the signed-in pill, on Mijn pages as on the site (REQ-MPG-006).

The first grid follows the board too: main blocks across twelve columns, the aside blocks in the last four beside the last main block (D6, REQ-MPG-005).
