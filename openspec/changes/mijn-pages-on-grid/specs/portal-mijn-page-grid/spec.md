# portal-mijn-page-grid Delta: mijn-pages-on-grid

**Status**: draft
**Scope**: the signed-in Mijn pages (contribution pages) on the shared 12-column grid, edited in place with the shared widget picker and dialog. Decision Ruben 7 Dec 2026. Related: portal-page-designer, portal-in-place-editing (REQ-PIE-009), portal-contribution-contract ("A portal may lay out the blocks an app contributes").

## ADDED Requirements

### Requirement: Every contributed block type MUST be a registry widget (REQ-MPG-001)

Portaliq SHALL register every block type a contribution page may hold in the shared `dashboardWidgetRegistry` as `mijn<Type>` (`mijnCollection`, `mijnAction`, `mijnDetail`, `mijnRichText`, `mijnCta`, `mijnCitizenCase`, `mijnKpi`, `mijnCalendar`, `mijnNews`, `mijnTasks`, `mijnInbox`, `mijnCases`, `mijnSteps`, `mijnDocuments`, `mijnTimeline`, `mijnMessages`, `mijnGreeting`), with `public: true`, `noChrome: true`, `surfaces: ['portal-mijn']`, the block component the site draws as renderer, `sampleContent`, and a `form`. A widget's props SHALL name its block with `block` (`app`, `page`, `type`, `collection`, and optionally `blockDisplay` and `blockTogether`) and SHALL carry the presentation a `blockLayout` entry may carry for that type (`display`, `label`, `labels`, `line`, `lines`, `open`, `drafts`, `opensRow`, `rows`). The form SHALL offer that presentation only; the `block` reference SHALL NOT be editable in the form.

#### Scenario: The steps block is a widget
- **GIVEN** the editor bundle has loaded
- **WHEN** `getWidgetTypeEntry('mijnSteps')` is called
- **THEN** it returns an entry with `surfaces` `['portal-mijn']`, sample content and a form offering the displays list, bars and highlight

#### Scenario: A block widget is never offered on a public page
- **GIVEN** the widget picker on a public page
- **WHEN** the editor searches for "stappen"
- **THEN** no `mijnSteps` card is offered

#### Scenario: Every block type is registered
- **GIVEN** the block type list of the `portalPage` schema
- **WHEN** the unit suite runs
- **THEN** each type has a registered `mijn` widget with a form, and a missing one fails the test naming it

### Requirement: A Mijn page's grid MUST be stored in its own object (REQ-MPG-002)

A portal SHALL keep the grid of a contribution page in a `portalPageGrid` object holding `portal`, `app`, `page`, a published `body` and a `draftBody`, each `{type: 'grid', widgets}` in the stored widget shape of `page`. There SHALL be at most one per `portal`, `app` and `page`. The grid SHALL NOT be written into the contributing app's `portalPage`, nor into the `portal` object. Publishing SHALL promote the draft to the body and clear the draft; discarding SHALL clear the draft.

#### Scenario: A draft lives beside the published grid
- **GIVEN** a converted Mijn page with a published grid
- **WHEN** an editor saves a changed layout as a draft
- **THEN** its `portalPageGrid` holds the change in `draftBody`, `body` is unchanged, and `portalPage` and `portal` are unchanged

#### Scenario: Re-provisioning keeps the layout
- **GIVEN** a converted page of dossiq's contribution
- **WHEN** dossiq re-provisions its `portalPage`
- **THEN** the page's `portalPageGrid` is unchanged and the page renders through it

### Requirement: An unconverted page MUST render through blockLayout, a converted one through its grid (REQ-MPG-003)

A contribution page without a published `portalPageGrid` SHALL render through `portal.blockLayout` exactly as before this change. A page with one SHALL render through the grid, with the same GridStack-free `WidgetGrid` and `cellStyleOf` as a public page, and SHALL NOT also apply `blockLayout`'s places, order or hidden flags. The portal API SHALL hand the site the grid's `body` only, never its `draftBody`.

#### Scenario: Nothing changes for an unconverted page
- **GIVEN** Mijn Zuidwaard's Facturen page without a grid, and screenshots of it taken before this change
- **WHEN** Wilma Brands opens Facturen after it
- **THEN** the page matches the screenshots

#### Scenario: A converted page renders on the grid
- **GIVEN** a published grid that places the steps block 8 columns wide and the documents block 4 columns wide beside it
- **WHEN** a resident opens that page
- **THEN** the steps and the documents stand side by side in those columns, and no GridStack code was loaded

#### Scenario: A draft is never served
- **GIVEN** a page whose grid has a draft that moves the inbox to the top
- **WHEN** a resident opens the page
- **THEN** the inbox stands where the published grid puts it, and the answer of the portal API holds no draft

### Requirement: A grid MUST arrange only the blocks the contribution offers (REQ-MPG-004)

Before answering, the server SHALL drop every grid widget whose `block` the normalised, trust-filtered contribution for this resident does not hold: a block of another app, a block dropped for trust, a block the app no longer provides. A block the contribution holds that no grid widget names SHALL stand below the grid's last row, 12 columns wide, in contribution order. In edit mode, a widget whose block is no longer offered SHALL be marked "Dit blok wordt niet meer aangeboden door {app}", and a block standing below the grid SHALL be marked "Nieuw blok van {app}".

#### Scenario: A block of another app is refused
- **GIVEN** a grid on dossiq's Mijn zaken page that names a shillinq collection
- **WHEN** a resident opens the page
- **THEN** that widget renders nothing and no shillinq data is read for it

#### Scenario: A block the app adds later still shows
- **GIVEN** a converted page, and dossiq then adds a timeline block to it
- **WHEN** a resident opens the page
- **THEN** the timeline stands below the grid, full width

#### Scenario: A trust-dropped block disappears
- **GIVEN** a grid placing an action block that needs trust high
- **WHEN** a resident signed in at trust substantial opens the page
- **THEN** the action block is not rendered

### Requirement: An editor MUST be able to convert a Mijn page by editing it (REQ-MPG-005)

The first time an editor opens a contribution page in edit mode, the editor SHALL compute a draft grid from the page's blocks and its `blockLayout` entries: `top` blocks in rows 12 columns wide in their order, `main` blocks 8 columns wide from column 0 with `aside` blocks 4 columns wide from column 8 beside them, every `main` block 12 columns wide on a page that places nothing aside, heights from each widget's default size, and each block's presentation copied into its widget's props. `hidden` blocks SHALL NOT be placed and SHALL be offered in the widget picker under "Verborgen blokken". Residents SHALL keep the `blockLayout` page until the grid is published. "Standaardindeling herstellen" SHALL delete the page's `portalPageGrid` after a confirmation, and the page SHALL render through `blockLayout` again.

#### Scenario: The first grid follows blockLayout
- **GIVEN** a page with a greeting placed `top`, steps and documents `main`, and a notes block `aside`
- **WHEN** an editor opens it in edit mode for the first time
- **THEN** the draft places the greeting at row 0 across 12 columns, steps and documents 8 columns wide from column 0 below it, and the notes 4 columns wide from column 8 beside them

#### Scenario: A hidden block can be brought back
- **GIVEN** a page whose `blockLayout` hides the messages block
- **WHEN** the editor opens the widget picker in edit mode
- **THEN** "Verborgen blokken" offers the messages block, and adding it places it on the grid

#### Scenario: Back to the standard layout
- **GIVEN** a converted page
- **WHEN** the editor chooses "Standaardindeling herstellen" and confirms
- **THEN** the page's `portalPageGrid` is gone and a resident sees the page as `blockLayout` draws it

### Requirement: A Mijn page MUST be editable in place without a resident's data (REQ-MPG-006)

On a contribution page, the buildiq square SHALL offer "Pagina bewerken" to a visitor the editing context says may edit, on the Nextcloud origin, without a resident session. The edit mode SHALL be that of a public page (REQ-PIE-006): the shared picker, Configure through `CnAddWidgetModal`, draft, publish, discard, undo, redo and the conflict check of REQ-PIE-005. Every block widget SHALL render its sample content with `preview: true` and SHALL NOT read a resident's data. The picker SHALL offer the page's contributed blocks, its hidden blocks and the widgets registered for `portal-mijn` and `portal-page` that the public renderer mounts.

#### Scenario: An editor opens a Mijn page
- **GIVEN** an editor in the page editor groups, signed in to Nextcloud and without a resident session
- **WHEN** they open dossiq's Mijn zaken page on the Nextcloud origin and choose "Pagina bewerken" in the buildiq square
- **THEN** the page opens in edit mode with the blocks in sample content
- **AND** no request for a resident's cases was sent

#### Scenario: A paragraph beside the cases
- **GIVEN** a Mijn page in edit mode
- **WHEN** the editor adds an "Alinea" from the picker beside the cases block and publishes
- **THEN** a resident sees the paragraph beside their own cases

#### Scenario: Someone else saved first
- **GIVEN** an editor who loaded a Mijn page's grid at `updated` 10:00
- **WHEN** another editor publishes it at 10:05 and the first then saves a draft
- **THEN** no write is sent and the editor sees that the page was changed by someone else

### Requirement: Writes to a Mijn page's grid MUST be governed by the editor groups (REQ-MPG-007)

Applying the editor groups SHALL write them into the `portalPageGrid` schema's create, update and delete rules, as for `page` and `menu`. Its read rule SHALL name `portaliq-medewerkers` only; residents read a grid only through the portal API. A portal account SHALL never be offered editing and SHALL never pass the write (REQ-PIE-009). Clearing the editor groups SHALL restrict the writes to administrators.

#### Scenario: The editor groups reach the grid schema
- **GIVEN** the editor groups `redactie`
- **WHEN** they are applied
- **THEN** the `portalPageGrid` schema's create, update and delete rules name `redactie`, and its read rules are unchanged

#### Scenario: A non-editor is refused at the write
- **GIVEN** an authenticated Nextcloud user in no editor group and without admin rights
- **WHEN** they write a `portalPageGrid` through OpenRegister's object API
- **THEN** the write is refused

#### Scenario: A resident cannot read a grid directly
- **GIVEN** a resident with a portal session
- **WHEN** they request a `portalPageGrid` object from OpenRegister's object API
- **THEN** the request is refused
