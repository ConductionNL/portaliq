# portal-mijn-page-grid Specification

## Purpose

TBD - created by archiving change mijn-pages-on-grid. Update Purpose after archive.

## Requirements

### Requirement: Every contributed block type MUST be a registry widget (REQ-MPG-001)

Portaliq SHALL register every block type a contribution page may hold in the shared `dashboardWidgetRegistry` as `mijn<Type>` (`mijnCollection`, `mijnAction`, `mijnDetail`, `mijnRichText`, `mijnCta`, `mijnCitizenCase`, `mijnKpi`, `mijnCalendar`, `mijnNews`, `mijnTasks`, `mijnInbox`, `mijnCases`, `mijnSteps`, `mijnDocuments`, `mijnTimeline`, `mijnMessages`, `mijnGreeting`), with `public: true`, `noChrome: true`, `surfaces: ['portal-mijn']`, the block component the site draws as renderer, `sampleContent`, and a `form`. A widget's props SHALL name its block with `block` (`app`, `page`, `type`, `collection`, and optionally `blockDisplay` and `blockTogether`) and SHALL carry the presentation a `blockLayout` entry may carry for that type (`display`, `label`, `labels`, `line`, `lines`, `open`, `drafts`, `opensRow`, `rows`). The form SHALL offer that presentation only; the `block` reference SHALL NOT be editable in the form.

#### Scenario: The steps block is a widget
- **GIVEN** the editor bundle has loaded
- **WHEN** `getWidgetTypeEntry('mijnSteps')` is called
- **THEN** it returns an entry with `surfaces` `['portal-mijn']`, sample content and a form offering the displays list, bars and highlight
- @e2e exclude covered by tests/mijn-block-widgets.spec.mjs 'every block type of the portalPage schema has a mijn widget with a form', 'the steps widget offers the displays list, bars and highlight' and 'the widgets are on the Mijn surface only, public and without chrome' (node)

#### Scenario: A block widget is greyed on a public page
- **GIVEN** the widget picker on a public page
- **WHEN** the editor searches for "stappen"
- **THEN** the `mijnSteps` card is shown greyed with "Niet op een openbare pagina" and cannot be selected or placed
- @e2e exclude covered by tests/portal-catalogue.spec.mjs 'what the public renderer mounts is placeable, everything else greyed after it, never hidden' (node)

#### Scenario: Every block type is registered
- **GIVEN** the block type list of the `portalPage` schema
- **WHEN** the unit suite runs
- **THEN** each type has a registered `mijn` widget with a form, and a missing one fails the test naming it
- @e2e exclude covered by tests/mijn-block-widgets.spec.mjs 'every block type of the portalPage schema has a mijn widget with a form' (node) and tests/mijn-block-widgets.spec.mjs 'a type nobody described is reported by name' (node)

### Requirement: A Mijn page's grid MUST be stored in its own object (REQ-MPG-002)

A portal SHALL keep the grid of a contribution page in a `portalPageGrid` object holding `portal`, `app`, `page`, a published `body` and a `draftBody`, each `{type: 'grid', widgets}` in the stored widget shape of `page`. There SHALL be at most one per `portal`, `app` and `page`. The grid SHALL NOT be written into the contributing app's `portalPage`, nor into the `portal` object. Publishing SHALL promote the draft to the body and clear the draft; discarding SHALL clear the draft.

#### Scenario: A draft lives beside the published grid
- **GIVEN** a converted Mijn page with a published grid
- **WHEN** an editor saves a changed layout as a draft
- **THEN** its `portalPageGrid` holds the change in `draftBody`, `body` is unchanged, and `portalPage` and `portal` are unchanged
- @e2e exclude covered by tests/mijn-grid-saver.spec.mjs 'a draft of a published grid holds the change beside the body, and writes only the grid' (node)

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
- @e2e exclude covered by PortalPageGridsTest::testAConvertedPageCarriesItsPublishedGridAndNeverTheDraft (phpunit)

#### Scenario: A draft is never served
- **GIVEN** a page whose grid has a draft that moves the inbox to the top
- **WHEN** a resident opens the page
- **THEN** the inbox stands where the published grid puts it, and the answer of the portal API holds no draft
- @e2e exclude covered by CmsReaderTest::testADraftIsNeverServedPublicly (phpunit)

### Requirement: A grid MUST arrange only the blocks the contribution offers (REQ-MPG-004)

Before answering, the server SHALL drop every grid widget whose `block` the normalised, trust-filtered contribution for this resident does not hold: a block of another app, a block dropped for trust, a block the app no longer provides. A block the contribution holds that no grid widget names SHALL stand below the grid's last row, 12 columns wide, in contribution order. In edit mode, a widget whose block is no longer offered SHALL be marked "Dit blok wordt niet meer aangeboden door {app}", and a block standing below the grid SHALL be marked "Nieuw blok van {app}".

#### Scenario: A block of another app is refused
- **GIVEN** a grid on dossiq's Mijn zaken page that names a shillinq collection
- **WHEN** a resident opens the page
- **THEN** that widget renders nothing and no shillinq data is read for it
- @e2e exclude covered by PortalPageGridsTest::testABlockOfAnotherAppIsDropped (phpunit)

#### Scenario: A block the app adds later still shows
- **GIVEN** a converted page, and dossiq then adds a timeline block to it
- **WHEN** a resident opens the page
- **THEN** the timeline stands below the grid, full width
- @e2e exclude covered by PortalPageGridsTest::testABlockTheAppAddsLaterStandsBelowTheGridFullWidth (phpunit)

#### Scenario: A trust-dropped block disappears
- **GIVEN** a grid placing an action block that needs trust high
- **WHEN** a resident signed in at trust substantial opens the page
- **THEN** the action block is not rendered
- @e2e exclude covered by PortalPageGridsTest::testABlockTheResidentDoesNotGetIsDroppedAndAMijnWidgetWithoutABlockToo (phpunit)

### Requirement: An editor MUST be able to convert a Mijn page by editing it (REQ-MPG-005)

The first time an editor opens a contribution page in edit mode, the editor SHALL compute a draft grid from the page's blocks and its `blockLayout` entries, in their old order (board `kvk/PtHomeEdit`): `top` blocks in rows 12 columns wide, then `main` blocks 12 columns wide, and the `aside` blocks in the last four columns beside the last `main` block, which then takes the first eight; heights come from each widget's default size, and each block's presentation is copied into its widget's props. In edit mode each converted widget's strip SHALL name its block and app and its old place ("Mijn zaken (dossiq) · was: hoofd, 2"; "boven", "hoofd, {n}", "zijkant, {n}"). Until the grid is published, the edit mode SHALL say "Deze pagina is omgezet van blokken naar het grid." with "Tot je publiceert, zien bezoekers de oude indeling." `hidden` blocks SHALL NOT be placed and SHALL be offered in the widget picker under "Verborgen blokken". Residents SHALL keep the `blockLayout` page until the grid is published. "Standaardindeling herstellen" SHALL delete the page's `portalPageGrid` after a confirmation, and the page SHALL render through `blockLayout` again.

#### Scenario: The first grid follows blockLayout
- **GIVEN** a page with a greeting placed `top`, tasks, cases and details `main` in that order, and an organisation card `aside`
- **WHEN** an editor opens it in edit mode for the first time
- **THEN** the draft places the greeting across 12 columns at the top, the tasks and the cases below it across 12 columns, the details 8 columns wide from column 0, and the organisation card 4 columns wide from column 8 beside the details
- **AND** the cases' strip reads "Mijn zaken (dossiq) · was: hoofd, 2"
- @e2e exclude covered by tests/mijn-first-grid.spec.mjs 'the first grid follows blockLayout: top, main stacked, aside beside the last main' (node)

#### Scenario: A hidden block can be brought back
- **GIVEN** a page whose `blockLayout` hides the messages block
- **WHEN** the editor opens the widget picker in edit mode
- **THEN** "Verborgen blokken" offers the messages block, and adding it places it on the grid
- @e2e exclude covered by tests/mijn-picker.spec.mjs 'a hidden block is offered under Verborgen blokken, and placed with its reference' (node)

#### Scenario: Back to the standard layout
- **GIVEN** a converted page
- **WHEN** the editor chooses "Standaardindeling herstellen" and confirms
- **THEN** the page's `portalPageGrid` is gone and a resident sees the page as `blockLayout` draws it

### Requirement: A Mijn page MUST be editable in place, previewed as a chosen account or with sample content (REQ-MPG-006)

On a contribution page, the buildiq square SHALL stand in the header's utility row as on a public page and SHALL offer "Pagina bewerken" to a visitor the editing context says may edit, on the Nextcloud origin, without a resident session. The edit mode SHALL be that of a public page (REQ-PIE-006, REQ-PGW-006): the shared picker, Configure through `CnWidgetSettingsModal`, the edit bar, draft, publish, discard, undo, redo and the conflict check of REQ-PIE-005. The editor SHALL preview the page as a preview account (REQ-MPG-009), named in the edit mode as "Bekeken als {name}, {role}" with "elke widget toont de gegevens van {that account}" (board `kvk/PtHomeEdit`; Ruben, 7 Dec 2026); each block widget SHALL then show that account's data, read under that account's scope. While no preview account is chosen, each block widget SHALL render its sample content in the block's real shape with `preview: true` and SHALL send no data request. The picker SHALL offer the page's contributed blocks, its hidden blocks and the widgets registered for `portal-mijn` and `portal-page` that the public renderer mounts.

#### Scenario: An editor opens a Mijn page
- **GIVEN** an editor in the page editor groups, signed in to Nextcloud and without a resident session, and no preview account chosen
- **WHEN** they open dossiq's Mijn zaken page on the Nextcloud origin and choose "Pagina bewerken" in the buildiq square
- **THEN** the page opens in edit mode with each block in sample content in its real shape
- **AND** no request for a resident's cases was sent

#### Scenario: Previewed as Fenna Roelofs
- **GIVEN** the KVK portal lists Fenna Roelofs, eigenaar of Bakkerij De Gouden Korst, as a preview account
- **WHEN** an editor opens the Mijn KVK start page in edit mode and chooses her
- **THEN** the edit mode reads "Bekeken als Fenna Roelofs, eigenaar"
- **AND** the greeting says "Goedemorgen Fenna" and the cases block lists her three cases

#### Scenario: A paragraph beside the cases
- **GIVEN** a Mijn page in edit mode
- **WHEN** the editor adds an "Alinea" from the picker beside the cases block and publishes
- **THEN** a resident sees the paragraph beside their own cases

#### Scenario: Someone else saved first
- **GIVEN** an editor who loaded a Mijn page's grid at `updated` 10:00
- **WHEN** another editor publishes it at 10:05 and the first then saves a draft
- **THEN** no write is sent and the editor sees that the page was changed by someone else
- @e2e exclude covered by tests/mijn-grid-saver.spec.mjs 'someone else saved first: no write is sent and the editor says so' (node)

### Requirement: Writes to a Mijn page's grid MUST be governed by the editor groups (REQ-MPG-007)

Who may edit a portal's Mijn pages SHALL be the portal's page editor groups, checked at the write (Ruben, 7 Dec 2026). Applying the editor groups SHALL write them into the `portalPageGrid` schema's create, update and delete rules, as for `page` and `menu`. Membership of the portal's `adminGroups` SHALL NOT by itself allow the write. Its read rule SHALL name `portaliq-medewerkers` and the editor groups, because OpenRegister finds an object under its read rule before it updates or deletes it (Ruben, 9 Dec 2026); a group the setting no longer names SHALL leave the read rule. Residents read a grid only through the portal API. A portal account SHALL never be offered editing and SHALL never pass the write (REQ-PIE-009). Clearing the editor groups SHALL restrict the writes to administrators.

#### Scenario: The editor groups reach the grid schema
- **GIVEN** the editor groups `redactie`
- **WHEN** they are applied
- **THEN** the `portalPageGrid` schema's create, update and delete rules name `redactie`, and its read rules name `portaliq-medewerkers` and `redactie`
- @e2e exclude covered by PageEditorServiceTest::testTheEditorGroupsReachTheMijnPageGrid (phpunit)

#### Scenario: An editor outside the staff group saves and restores the grid
- **GIVEN** a user in the editor group `redactie` who is not in `portaliq-medewerkers` and not an administrator
- **WHEN** they publish a Mijn page's grid and later restore the standard layout
- **THEN** the publish updates the stored grid and the restore deletes it, neither refused as not found

#### Scenario: A grid removed meanwhile is named as removed
- **GIVEN** an editor who opened a Mijn page's grid
- **WHEN** the grid is removed before their save, and the write is answered as not found
- **THEN** the editor reads that the layout was removed and that reloading continues from the standard layout, not that the page no longer exists
- @e2e exclude covered by tests/mijn-grid-saver.spec.mjs 'a 404 on saving the grid says the layout was removed, not that the page is gone' (node, check:mijn-grid-saver)

#### Scenario: A non-editor is refused at the write
- **GIVEN** an authenticated Nextcloud user in no editor group and without admin rights
- **WHEN** they write a `portalPageGrid` through OpenRegister's object API
- **THEN** the write is refused
- @e2e exclude covered by PageEditorServiceTest::testTheEditorGroupsReachTheMijnPageGrid (phpunit; the grid's create/update/delete rules name only the editor groups)

#### Scenario: A portal administrator who is no editor is refused
- **GIVEN** a member of the portal's `adminGroups` who is in no page editor group and is not an instance administrator
- **WHEN** they publish a `portalPageGrid` through OpenRegister's object API
- **THEN** the write is refused
- @e2e exclude covered by PageEditorServiceTest::testAPortalAdministratorGrantDoesNotWriteTheMijnPageGrid (phpunit)

#### Scenario: A resident cannot read a grid directly
- **GIVEN** a resident with a portal session
- **WHEN** they request a `portalPageGrid` object from OpenRegister's object API
- **THEN** the request is refused
- @e2e exclude covered by PortalPageGridsTest::testAResidentCannotReadAGridDirectly (phpunit)

### Requirement: A Mijn page MUST hold at most one grid (REQ-MPG-010)

A second `portalPageGrid` for the same `portal`, `app` and `page` SHALL never be stored. The `portalPageGrid` schema SHALL declare a `refuse` uniqueness constraint over `portal`, `app` and `page`, so OpenRegister refuses at the write, for every writer, a create or update that repeats a stored grid's three values; it looks the stored grid up itself, so a writer who may not read grids is refused all the same. The refusal SHALL name only that the combination is taken and the stored grid's id, never its `body` or `draftBody`. The editor SHALL show the refusal as a conflict that says the page already has a layout and offers to reload, and SHALL NOT retry it as a second create. This requirement SHALL NOT change who may read, create, update or delete a grid (REQ-MPG-007).

#### Scenario: A second grid for the same page is never stored
- **GIVEN** a Mijn page of dossiq on the portal `zuidwaard` whose `portalPageGrid` is stored
- **WHEN** a page editor whose edit mode opened the page as unconverted saves, and the save creates a `portalPageGrid` for `zuidwaard`, `dossiq` and that page
- **THEN** OpenRegister refuses the write, the stored grid is unchanged and still the only one, and the editor reads "This page already has a layout, so yours was not stored as a second one. Reload the page to edit that layout." with the reload offered
- @e2e exclude covered by PortalPageGridsTest::testASecondGridForTheSamePageIsRefusedAtTheWrite (phpunit)

#### Scenario: A grid created meanwhile is a conflict before any write
- **GIVEN** an editor who opened a Mijn page while it had no grid
- **WHEN** another editor converts the page and the first then saves
- **THEN** no write is sent, and the editor reads that the page already has a layout
- @e2e exclude covered by tests/mijn-grid-saver.spec.mjs 'a grid created by someone else while converting is refused as a grid that exists' (node, check:mijn-grid-saver)

### Requirement: A preview account MUST be one the portal offers for preview, read only and logged (REQ-MPG-009)

The edit mode SHALL offer as preview accounts only the portal accounts the portal names for preview: the example residents of an installed example set (example-resident) and the accounts the portal's admin scope lists in the portal's `previewAccounts`. The list SHALL show each account's name and role. Choosing one SHALL make the server read the page's blocks under that account's scope and trust level, as for that account signed in, for an editor who passes `mayEdit()` only. A preview read SHALL never run an action, a write or a forward, and SHALL NOT mark anything read. Every preview read SHALL be recorded in the audit trail with the editor and the account. An account the portal does not offer for preview SHALL be refused with the same answer as an unknown one.

#### Scenario: Only offered accounts are listed
- **GIVEN** a portal whose example set holds Sanne and Henk, and whose `previewAccounts` lists Fenna Roelofs
- **WHEN** an editor opens the preview account list in edit mode
- **THEN** it lists Sanne, Henk and Fenna Roelofs with their roles, and no other account
- @e2e exclude covered by PreviewAccountsTest::testOnlyOfferedAccountsAreListed (phpunit)

#### Scenario: Another account is refused
- **GIVEN** a resident account not offered for preview
- **WHEN** an editor's edit mode asks to preview as that account
- **THEN** the server refuses with the answer it gives for an unknown account, and reads nothing
- @e2e exclude covered by CmsPreviewControllerTest::testAnAccountNotOfferedIsRefusedLikeAnUnknownOne (phpunit)

#### Scenario: A preview changes nothing
- **GIVEN** an editor previewing as Fenna Roelofs, whose inbox holds an unread message
- **WHEN** the inbox block renders in the edit mode
- **THEN** the message stays unread, no action of hers is run, and the audit trail records the editor previewing as Fenna Roelofs
- @e2e exclude covered by PreviewPageTest::testAnExampleResidentsPageReadsWithTheirOwnSubjectAndIsAudited and testThePreviewCarriesNothingToActWith (phpunit)
