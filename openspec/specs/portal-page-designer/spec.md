# portal-page-designer Specification

**Status**: implemented
**Scope**: portaliq
**OpenSpec changes**:

- [portal-page-designer](../../changes/archive/portal-page-designer/)

## Purpose

Direct-manipulation editing of a portal page's widget grid, reachable from the
site it renders. Extends `openspec/specs/portaliq-cms/spec.md`, which fixes the
grid geometry and the public allow-list this editor writes against. Related:
ADR-022 (writes through OpenRegister), ADR-084 (the public host), ADR-005
(fail-closed).

## Requirements

### Requirement: A page MUST carry a draft body that is never served publicly

A page SHALL be able to hold unpublished layout work in a `draftBody` separate
from the `body` the content API serves. Publishing SHALL promote the draft to
the body and clear the draft; discarding SHALL clear the draft and leave the
body untouched.

#### Scenario: A saved draft does not change the public page

- **GIVEN** a published page with a grid body
- **WHEN** an editor saves a changed layout as a draft
- **THEN** the public content API still returns the previous body, and the
  response carries no draft in any form
- @e2e exclude covered by CmsReaderTest::testADraftIsNeverServedPublicly (phpunit)

#### Scenario: Publishing promotes the draft

- **GIVEN** a page with a saved draft
- **WHEN** the editor publishes it
- **THEN** the public content API returns the draft's widgets as the page body,
  and the page no longer carries a draft
- @e2e exclude covered by PortaliqToolProviderTest::testPublishingPromotesTheDraft (phpunit)

#### Scenario: Discarding leaves the published page intact

- **GIVEN** a page with a saved draft
- **WHEN** the editor discards it
- **THEN** the page keeps the body it had, and no draft remains

### Requirement: Who may edit pages MUST be configurable and enforced at the write

The groups whose members may create, update and delete portal pages SHALL be
configurable in Portaliq's admin settings. The configured groups SHALL be
written into the `page` schema's authorization block, so the check runs where
the write happens rather than only in the interface that offers it.

#### Scenario: A configured editor may write

- **GIVEN** a user in a configured editor group
- **WHEN** they save a page through OpenRegister's object API
- **THEN** the write succeeds
- @e2e exclude covered by PageEditorServiceTest::testAConfiguredEditorMayEdit (phpunit)

#### Scenario: An authenticated non-editor is refused

- **GIVEN** an authenticated user in no configured editor group and without
  admin rights
- **WHEN** they attempt to save a page through OpenRegister's object API
- **THEN** the write is refused
- @e2e exclude covered by PageEditorServiceTest::testAnAuthenticatedNonEditorMayNotEdit (phpunit)

#### Scenario: Clearing the setting does not open the schema

- **GIVEN** editor groups are configured
- **WHEN** an administrator clears the setting
- **THEN** page writes are restricted to administrators, not opened to every
  authenticated user
- @e2e exclude covered by PageEditorServiceTest::testClearingTheSettingClosesTheSchema (phpunit)

#### Scenario: The read rules survive the write

- **GIVEN** the `page` schema's public read rule for published pages
- **WHEN** the editor groups are saved
- **THEN** anonymous visitors can still read published pages
- @e2e exclude covered by PageEditorServiceTest::testThePublicReadRuleSurvives (phpunit)

### Requirement: A CMS read MUST NOT inherit another app's OpenRegister context

A read of this app's content SHALL address its own register and schema in a way
that cannot be captured by state another app left on the shared object service.

#### Scenario: A foreign pending schema does not break a content read

- **GIVEN** an earlier caller in the same request left a schema reference
  pending on the shared object service
- **WHEN** a portal's content is read
- **THEN** the read resolves this app's own schema and succeeds
- @e2e exclude covered by PortalRegisterContextTest::testTheSchemaIsAppliedAsAnEntity and ::testTheSchemaIsSetBeforeTheRegister (phpunit)

#### Scenario: A schema owned by another app is never read

- **GIVEN** another app owns a schema with the same slug
- **WHEN** this app resolves that slug
- **THEN** it resolves the schema this app owns, or none at all
- @e2e exclude covered by PortalRegisterContextTest::testAForeignSchemaIsRefused (phpunit)

### Requirement: The site MUST offer an editing entry point only to a visitor who may edit

The rendered site SHALL show the buildiq square (`CnBuildiqSquare`) to a visitor whose session may edit pages, and SHALL render nothing of it for any other visitor. The square SHALL stand in the header's utility row, beside the signed-in pill (the board Header's `beheer` place), on public pages and on Mijn pages alike (boards `portaliq/PtSitePage`, `kvk/PtHomeEdit`; Ruben, 7 Dec 2026). The square SHALL open a menu headed "Bewerken met buildiq" with the page's title and publication state, whose actions open edit mode in place on the page being viewed ("Pagina bewerken"), and reach the page listing with page creation ("Pagina's…"), the menu and the page designer in the admin app. The menu SHALL end with the note "Alleen zichtbaar voor wie deze pagina mag bewerken, op het Nextcloud-adres." The site SHALL carry no other editing control: no pencil and no "Deze pagina bewerken" button. Ruben's rule of 18 Oct 2026 applies: arranging a page lives under the buildiq button.

#### Scenario: An anonymous visitor sees no control
- **GIVEN** a visitor with no session
- **WHEN** they open any page of the site
- **THEN** no buildiq square and no other editing control is present in the document

#### Scenario: An editor sees the control and reaches the designer
- **GIVEN** a signed-in visitor who may edit pages
- **WHEN** they open a page of the site and activate the buildiq square
- **THEN** a menu offers "Pagina bewerken", which turns the page they are reading into its edit mode in place at the same address
- **AND** "In de beheeromgeving openen" opens the designer for the page at that route

#### Scenario: The square stands in the header's utility row
- **GIVEN** a signed-in visitor who may edit pages, on a public page and on a Mijn page
- **WHEN** the page renders
- **THEN** on both the buildiq square stands in the header's utility row, beside the signed-in pill, and nowhere else on the page

#### Scenario: The identity of the page is not disclosed to others
- **GIVEN** a visitor who may not edit
- **WHEN** the editing context for a route is requested
- **THEN** the response states only that editing is unavailable, and names no page identifier
- @e2e exclude covered by CmsEditorControllerTest::testARefusalNamesNoPage (phpunit)

### Requirement: A page's widget grid MUST be editable by direct manipulation

The designer SHALL let an editor add a widget to a page from the shared widget picker (`CnWidgetPicker`), move it, resize it and remove it on the shared 12-column grid, and SHALL persist the resulting placements in the canonical widget-entry shape.

#### Scenario: A moved widget keeps its new cell
- **GIVEN** a page open in the designer
- **WHEN** the editor moves a widget to another cell and saves
- **THEN** the stored placement carries the new `gridX`/`gridY`, and reopening the designer shows it there

#### Scenario: A widget is added from the palette
- **GIVEN** a page open in the designer
- **WHEN** the editor chooses a card in the widget picker and chooses Add widget
- **THEN** the widget is placed on the grid with a valid geometry and its own identifier

#### Scenario: The grid may be edited without a pointer
- **GIVEN** a page open in the designer
- **WHEN** the editor moves a widget using the keyboard
- **THEN** the placement changes and the change is announced

### Requirement: The palette MUST mark widgets that cannot render on a public page

On a public page, in the admin designer and in the portal edit mode alike, the widget picker SHALL show every card that the public renderer will not mount greyed, with the reason "Niet op een openbare pagina", after every available card: the shared catalogue's non-public widgets and the Mijn omgeving block widgets (board `portaliq/PtSiteWidgetGallery`; Ruben, 7 Dec 2026). Such a card SHALL be shown, not hidden, and SHALL NOT be selected, dragged or placed.

#### Scenario: A non-public widget is marked
- **GIVEN** a widget the public renderer does not mount
- **WHEN** the editor opens the widget picker on a public page, in the admin designer or in the portal edit mode
- **THEN** its card is grey, reads "Niet op een openbare pagina", stands after the available cards and cannot be placed

#### Scenario: A public widget is offered normally
- **GIVEN** a widget the public renderer mounts
- **WHEN** the editor opens the widget picker
- **THEN** its card can be chosen and placed
- @e2e exclude covered by tests/portal-catalogue.spec.mjs 'what the public renderer mounts is placeable, everything else greyed after it, never hidden' (node)

### Requirement: The designer MUST be reachable from the page administration surfaces

A declared designer route is not an entry point. Every surface on which an
administrator works with a page — the page's own detail page and the pages
overview — SHALL offer an action that opens the layout designer for that page,
and the designer SHALL offer the way back: a link to the page as the public
site serves it, naming the page's own portal so the link resolves on an
instance whose domain is not delegated.

#### Scenario: The page detail offers the designer

- **GIVEN** an administrator on a portal page's detail page
- **WHEN** they look at the page's actions
- **THEN** an action opens the layout designer for that same page

#### Scenario: The pages overview offers the designer per row

- **GIVEN** an administrator on the pages overview
- **WHEN** they open a row's actions
- **THEN** an action opens the layout designer for that row's page

#### Scenario: The designer links to the page on the public site

- **GIVEN** an editor in the layout designer for a page that belongs to a portal
- **WHEN** they follow the link to the site
- **THEN** the URL carries the page's route and that portal's slug

### Requirement: The designer MUST keep a markdown page's markdown (REQ-PIE-001)

The designer SHALL open a page whose body type is `markdown` in a markdown state
that shows the source and offers no grid actions. A draft save, a publish or a
discard from the designer SHALL keep the page's `body.type` and its markdown
source.

#### Scenario: Publishing a markdown page keeps its markdown
- **GIVEN** a page whose `body` is `{type: 'markdown', markdown: '## Over ons'}`
- **WHEN** an editor opens it in the designer and publishes
- **THEN** the stored `body` is still `{type: 'markdown', markdown: '## Over ons'}`
- @e2e exclude covered by tests/page-editor.spec.mjs 'publishing a markdown page keeps its markdown' (node)

#### Scenario: A markdown page opens as markdown
- **GIVEN** the same page
- **WHEN** the designer loads it
- **THEN** the editor state is `markdown`, it holds the source, and adding a widget changes nothing
- @e2e exclude covered by tests/page-editor.spec.mjs 'a markdown page opens as markdown and refuses grid edits' (node)

### Requirement: The admin designer and the portal edit mode MUST share one editor core (REQ-PIE-002)

The grid model, adding, removing and moving widgets, prop edits, the draft, publish and discard payloads and the save SHALL live in `src/editor/` and be used by the admin designer and by the portal edit mode alike. Both hosts SHALL open the same `CnWidgetPicker` with the same catalogue builder and the same `CnWidgetSettingsModal` mapping. Neither host SHALL keep its own copy.

#### Scenario: The designer delegates to the editor core
- **GIVEN** `src/views/PageLayoutDesigner.vue`
- **WHEN** its source is read
- **THEN** it creates its editor through `src/editor/index.js` and builds no body payload of its own
- @e2e exclude covered by tests/page-editor.spec.mjs 'the designer delegates to the editor core' (node)

#### Scenario: A widget added from the palette lands below the page
- **GIVEN** a grid page with one widget, 12 columns wide, at rows 0 to 3
- **WHEN** an editor selects the `markdown` card and chooses "Widget toevoegen"
- **THEN** it is placed at the first free spot, row 4, column 0, with the registry's default size, and selected
- @e2e exclude covered by tests/page-editor.spec.mjs 'an added widget lands below everything and is selected' (node)

### Requirement: A widget with a shared configuration form MUST be configured through it (REQ-PIE-003)

Every placed widget SHALL offer Configure and Remove in its bar. Configure SHALL open nextcloud-vue's settings window `CnWidgetSettingsModal` on the widget's registry form, with the page title above its title and without Delete (Remove stays in the bar), reading the widget's `props` as the form's content and storing the submitted content as the widget's `props` (REQ-PGW-002). The side inspector SHALL NOT exist. Adding a widget whose form reports errors for its default content SHALL open the dialog at once; Cancel in that dialog SHALL remove the new widget from the draft. A placed widget whose key has no registry form SHALL offer Configure disabled, with the reason "Dit blok heeft geen instellingen".

#### Scenario: A text widget uses the shared text form
- **GIVEN** a placed widget with key `text` and props `{text: 'Welkom'}`
- **WHEN** the editor chooses Configure on it
- **THEN** `CnWidgetSettingsModal` opens on the registry's form for `text` with content `{text: 'Welkom'}`, and saving it stores the form's content in `props`
- @e2e exclude covered by tests/page-editor.spec.mjs 'a key with a shared form is configured through it' (node)

#### Scenario: A public block without a form keeps its fields
- **GIVEN** a placed `nlHeading` widget, whose meta lists fields and no dedicated form
- **WHEN** the editor chooses Configure on it
- **THEN** the dialog shows the fields "Tekst" and "Niveau 1 tot 6", and no Appearance section

#### Scenario: Cancel on a new widget's first dialog removes it
- **GIVEN** the editor drops a `form` widget whose form requires a destination
- **WHEN** the dialog opens and the editor chooses Cancel
- **THEN** the draft holds no `form` widget

### Requirement: Editor changes MUST be undoable and redoable (REQ-PIE-004)

The editor SHALL undo its last change with Ctrl+Z (Cmd+Z) and redo it with
Ctrl+Shift+Z or Ctrl+Y, and offer both as buttons. The history SHALL hold at most
50 steps, typing in one field SHALL count as one step, and a new change after an
undo SHALL drop what could be redone. The shortcut SHALL be left to the browser
while focus is in a text field.

#### Scenario: Undo and redo a removal
- **GIVEN** a page with two widgets
- **WHEN** the editor removes one, presses Ctrl+Z, then Ctrl+Shift+Z
- **THEN** the widget is back after the undo and gone again after the redo
- @e2e exclude covered by tests/page-editor.spec.mjs 'undo and redo a removal' (node)

#### Scenario: The history is capped
- **GIVEN** 60 changes in a row
- **WHEN** the editor undoes as far as it can
- **THEN** it undoes 50 of them
- @e2e exclude covered by tests/page-editor.spec.mjs 'the history holds 50 steps' (node)

### Requirement: A save MUST NOT overwrite a newer save by someone else (REQ-PIE-005)

The editor SHALL remember the page's `updated` marker when it loads the page.
Before a write it SHALL re-read the page and refuse the write when the marker
changed, and it SHALL send the marker as `If-Match` so OpenRegister refuses a
write that races the re-read. A refused save SHALL say that someone else saved
the page, keep the unsaved work on screen, and offer to reload.

#### Scenario: Someone else saved in between
- **GIVEN** an editor who loaded a page at `updated` 10:00
- **WHEN** another editor saves it at 10:05 and the first editor then saves a draft
- **THEN** no write is sent, the editor sees that the page was changed by someone else, and the unsaved widgets stay
- @e2e exclude covered by tests/page-editor.spec.mjs 'a save after someone else saved is refused before the write' (node)

#### Scenario: The store refuses a racing write
- **GIVEN** a re-read that still shows 10:00
- **WHEN** the PUT with `If-Match: 10:00` is answered 409
- **THEN** the editor reports the same conflict
- @e2e exclude covered by tests/page-editor.spec.mjs 'a 409 from the store is a conflict' (node)

### Requirement: An editor MUST be able to shape a text block without knowing markdown

The configuration dialog of a "Tekst" block (`markdown`) SHALL show its text in a field labelled "Tekst" once (one label, so its accessible name reads "Tekst", not "Tekst Tekst"), with a toolbar (`role="toolbar"`, with an accessible name) above the textarea. Portaliq SHALL register this form for `markdown` in its own bundles. The toolbar SHALL offer Kop, Vet, Cursief, Lijst and Link as real buttons, each with an accessible name. Each button SHALL write the markdown for its mark into the textarea at the selection: `## ` at the start of the line for Kop, `**text**` for Vet, `_text_` for Cursief, `- ` before every selected line for Lijst, and `[text](address)` for Link. Ctrl+B and Ctrl+I, or Cmd on a Mac, SHALL do what Vet and Cursief do. The toolbar SHALL be one Tab stop with a roving tabindex: Left and Right SHALL move the focus between the buttons and wrap around, and Home and End SHALL go to the first and the last button. Link SHALL ask for the address in the dialog, not in a browser prompt. After a button the focus SHALL return to the textarea with the selection on the changed text. The block SHALL keep storing markdown in `props.markdown` (REQ-ETT-001).

#### Scenario: A heading without typing markdown
- **GIVEN** a "Tekst" block's configuration dialog, with the line "Fietspad Lindelaan" in its text
- **WHEN** the editor puts the cursor on that line and chooses Kop
- **THEN** the text holds `## Fietspad Lindelaan` and the cursor is still in the text

#### Scenario: Bold and italic from the keyboard
- **GIVEN** a word selected in the text of a "Tekst" block's dialog
- **WHEN** the editor presses Ctrl+B, or Ctrl+I
- **THEN** the word is wrapped in `**`, or in `_`, and stays selected

#### Scenario: The toolbar is one Tab stop and the arrows move along it
- **GIVEN** the focus on the Kop button
- **WHEN** the editor presses Left
- **THEN** the focus moves to Link, the last button, which becomes the toolbar's only Tab stop

#### Scenario: A list from several lines
- **GIVEN** three lines selected, one of them empty
- **WHEN** the editor chooses Lijst
- **THEN** the two lines with text start with `- ` and the empty line stays empty

#### Scenario: A link asks for its address in the panel
- **GIVEN** some words selected in the text
- **WHEN** the editor chooses Link, types an address and confirms
- **THEN** the words become `[words](address)` and no browser prompt was shown

#### Scenario: Existing pages keep working
- **GIVEN** a page whose "Tekst" block was written before the toolbar existed
- **WHEN** it is opened in the editor and on the site
- **THEN** the same markdown is shown in the textarea and rendered on the page, because the stored prop did not change

### Requirement: The layout editor is a tab of the page

The page detail page SHALL carry an "Indeling" tab holding the layout editor (`PageLayoutEditor` widget). Embedded, the
editor SHALL NOT draw its own title, route and status line. The tab SHALL be addressable as `?_tab=layout`. The
standalone layout page SHALL keep working.

#### Scenario: PtPage

- **GIVEN** the page "Afval scheiden en ophalen"
- **WHEN** an editor opens its Indeling tab
- **THEN** the page header, pills and tabs stand above the editor and the editor shows no second title

### Requirement: The editor toolbar and block cards read as the board

The toolbar SHALL put "Blok toevoegen" first as the primary button with a plus icon, which opens the widget picker, then undo and redo as icon buttons with their names as accessible labels, and Media with its icon. It SHALL say "Niet-opgeslagen wijzigingen" while the page has unsaved changes. A block card SHALL name the block in the author's words for every NL Design System block in use, never its code, and SHALL say its width under the name: "{n} kolommen", or "over de hele breedte" at 12.

#### Scenario: a lookup form 8 columns wide
- **GIVEN** an `nlLookupForm` block 8 columns wide
- **THEN** its card reads "Opzoekformulier" over "8 kolommen"
- @e2e exclude covered by tests/page-editor-in-the-page.spec.mjs 'every NL Design System block in the example site has a name, and a card says its width' (node)

#### Scenario: Blok toevoegen opens the picker
- **GIVEN** a page open in the editor
- **WHEN** the editor chooses "Blok toevoegen"
- **THEN** `CnWidgetPicker` opens with the page title as kicker

### Requirement: The example site seeds the board's draft

The example site SHALL seed a draft body for "Afval scheiden en ophalen" holding a hero, a warning notice, the lookup
form and the link list, leaving its published body as it is.

#### Scenario: a fresh example site

- **GIVEN** the Zuiddrecht example site installed on an empty instance
- **THEN** the page's editor opens on the draft with those four blocks, and the public page shows the published body

### Requirement: The palette MUST group widgets and let an editor search them (REQ-SNW-001)

The widget picker MUST show portaliq's public widgets under the kinds Alles, Inhoud, Navigatie, Formulieren, Terugkoppeling, Mijn omgeving and Opmaak, in that order, each with its count. Widgets that do not render on a public page MUST come last, in the admin designer only, and stay marked. The search field MUST filter the cards on a widget's label, key, NL Design System name and synonyms, and MUST announce the number of hits. Every public widget MUST have a Dutch label.

#### Scenario: An editor looks for a heading
- **GIVEN** the widget picker is open on Alles
- **WHEN** the editor types "kop"
- **THEN** the Kop card is listed, and Inhoud's count includes it
- **AND** a screen reader hears how many widgets match

#### Scenario: No widget is named by its key alone
- **GIVEN** the public widgets on `development`
- **WHEN** the picker renders
- **THEN** `siteNavigation` reads "Menu van de site" and `form` reads "Formulier", not "Site navigation" and "Form"

### Requirement: An editor MUST be able to drag a widget from the palette onto the grid (REQ-SNW-002)

Portaliq MUST place widgets as launchpad does, through the shared picker (nextcloud-vue REQ-SWG-004; Ruben, 7 Dec 2026). A click on a card MUST only select it. "Widget toevoegen", or a double click on a card, MUST place it at the first free spot: the first cell, scanning rows from the top and columns from the left, where it fits at its default size without covering another widget. A drag MUST place it at the cells the drop outline marks. Enter on a card MUST open the Add at… menu with "Eerste vrije plek: kolom <c>, rij <r>" first. The placed widget MUST get its own identifier and a valid geometry, and MUST be selected so the author sees where it went.

ONE BEHAVIOUR IN BOTH APPS. Until this change portaliq placed a widget on a click, below everything on the page, because `gridModel.addWidget()` argued that a widget squeezed into a gap looks to the author as if nothing happened. Ruben chose launchpad's behaviour for both apps instead. The first free spot is outlined on the grid ("Een nieuwe widget komt hier", board `portaliq/PtSiteEditMode`), and the new widget is selected, which answers the same worry.

#### Scenario: A heading dropped at the top
- **GIVEN** a page open in the designer with the widget picker open
- **WHEN** the editor drags "Kop" to the first row
- **THEN** a heading widget sits in the first row with its default size

#### Scenario: Keyboard only
- **GIVEN** the widget picker is open and focus is on "Kop"
- **WHEN** the editor presses Enter and then Enter again on the first item, "Eerste vrije plek"
- **THEN** a heading widget is placed at the first free spot and selected
- **AND** the editor can see it without scrolling past other widgets to look for it

#### Scenario: Both ways in place the same widget
- **GIVEN** a page with one widget in the first row
- **WHEN** the editor drops a heading on the second row, and on another page selects "Kop" and chooses "Widget toevoegen"
- **THEN** both placements have the same size, their own identifiers and no properties set

#### Scenario: A click only selects
- **GIVEN** the widget picker is open over a page
- **WHEN** the editor clicks the "Kop" card
- **THEN** the card is selected and the page has no new widget

### Requirement: The palette MUST NOT cover the grid it drops onto (REQ-SNW-004)

While a card is dragged, the widget picker MUST collapse to its tray at the bottom of the viewport (nextcloud-vue REQ-SWG-006). The tray MUST paint no backdrop, and the grid MUST stay visible and take the pointer. After a drop, or Escape, the picker MUST come back open, so an editor can place a second widget without reopening it. Closing the picker MUST return focus to the control that opened it.

A PALETTE THAT COVERS THE GRID CANNOT BE DRAGGED ONTO IT. REQ-SNW-002 was first built as a modal dialog with a full-screen backdrop, and the backdrop took every pointer. The canvas was unreachable at any coordinate, so no one could drop on it. The keyboard half passed its test and hid it. This requirement keeps the tray's shape a requirement rather than a styling choice someone can undo.

#### Scenario: The grid stays reachable while the palette is open
- **GIVEN** the widget picker is open over a page in the designer
- **WHEN** the editor starts dragging a card and points at a cell on the canvas
- **THEN** the canvas takes the pointer and no part of the picker is over it

#### Scenario: Escape closes the palette and gives focus back
- **GIVEN** the editor is dragging a card
- **WHEN** they press Escape, and then close the picker
- **THEN** the picker came back open after Escape, and after closing focus is on "Blok toevoegen"

### Requirement: Form fields MUST be added inside a form widget (REQ-SNW-003)

The fields of a `form` widget MUST be added, edited, ordered and removed in that widget's configuration dialog, not as widgets on the grid. The Formulieren kind of the widget picker MUST hold the form widgets (`form`, the intake blocks and `report`), not single fields. Each field type MUST offer its own editable fields, and always its name, label and whether it is required. The field list MUST be stored on the form widget.

#### Scenario: A date field in a contact form
- **GIVEN** a `form` widget's configuration dialog
- **WHEN** the editor adds "Datum" and labels it "Geboortedatum"
- **THEN** after saving the dialog the form shows a day, month and year group with the legend "Geboortedatum"

#### Scenario: No form selected
- **GIVEN** the widget picker is open and no `form` widget is selected
- **WHEN** the editor chooses Formulieren
- **THEN** the cards are form widgets, and no card adds a single field to the grid

### Requirement: The layout canvas MUST be the shared page editor (REQ-PIE-013)

The page editor SHALL draw its layout canvas with nextcloud-vue's `CnPageEditor`, embedded, with the host placing added widgets, opening Configure and keeping undo and redo. Portaliq's editor controller SHALL remain the only owner of the draft: every change the canvas emits SHALL be folded into the controller, a move or resize changing only the widget's geometry. The stored page format SHALL NOT change. Remove SHALL ask through the shared remove dialog.

#### Scenario: Moving a widget changes only its place
- **GIVEN** a page with a text widget at column 0, row 0, 6 wide
- **WHEN** the editor drags it to column 6
- **THEN** the draft holds the widget at column 6 with the same props and id
- **AND** Undo puts it back at column 0

#### Scenario: Remove asks first
- **GIVEN** the same page in the editor
- **WHEN** the editor chooses Remove in the widget's menu
- **THEN** the shared "Remove widget?" dialog asks before the widget leaves the draft

#### Scenario: The preview stays the public one
- **GIVEN** a widget that is not shown on a public page
- **WHEN** the canvas draws it
- **THEN** its cell says "This widget is not shown on a public page", as before

### Requirement: A picker miniature draws sample content, never an error or an empty state

A card in the shared widget picker SHALL draw its portal widget from the widget's sample, handed to the widget as its props, the way a placement hands its settings. A widget that reads its data (the search in publications, a publication's page, the site menu, a shared block, the app contributions) SHALL draw a sample handed in through a prop and SHALL read, report and write nothing. A portal block without a sample SHALL show its icon, never a blank frame, a load error or "not found".

#### Scenario: The search in publications shows sample results
- **GIVEN** the picker is open on a site page
- **WHEN** the card "Zoeken in publicaties" scrolls into view
- **THEN** its miniature lists two sample publications
- **AND** no request goes to the federation endpoint and no load error shows

#### Scenario: A publication's page shows a sample publication
- **WHEN** the card "Publicatie" scrolls into view
- **THEN** its miniature shows the sample publication's title, not "Publication not found"

#### Scenario: A layout widget draws its sample
- **WHEN** the cards "Tabbladen", "Uitklapbare tekst", "Menu van de site", "Gedeeld blok" and "Bijdragen uit apps" scroll into view
- **THEN** each draws its sample tabs, questions, menu, text or contributions, not a blank frame

#### Scenario: A form, intake, report or list block draws its sample
- **WHEN** the cards for the form, the intake catalogue, the intake form, the intake status, the contact form, the assistant, the public records, the report, the report follow-up and the section scroll into view
- **THEN** each draws its sample fields, requests, status, question, answer, list, report, conversation or band text, not its icon
- **AND** none reads, stores, reports or sends anything, also when its miniature is submitted

#### Scenario: A widget that reads its data draws a sample instead
- **WHEN** the cards for the language choice, the publication counts and the start tiles scroll into view
- **THEN** each draws its sample languages, counts or tiles, never an empty state
- **AND** no request goes out

#### Scenario: A sample is never a setting
- **WHEN** an author opens the settings of a placed widget
- **THEN** no `sample…` prop is offered as a field

### Requirement: Portaliq's public widgets MUST be in the shared registry with a real form (REQ-PGW-001)

Portaliq SHALL register every widget its public renderer mounts in nextcloud-vue's `dashboardWidgetRegistry`: the `nl*` NL Design System widgets, the site blocks, `markdown`, `siteNavigation`, `sharedBlock`, `contributions`, `form`, the intake blocks and `report`. Each entry SHALL carry `public: true`, `noChrome: true`, `surfaces` including `portal-page`, the renderer the visitor mounts, a `form` component that emits `update:content` and offers `validate()`, and the gallery fields `kind`, `description`, `synonyms` (including the NL Design System name), `defaultSize` and `sampleContent`. The registration SHALL run in the editor bundle and the admin bundle only. A test SHALL fail when a key the visitor mounts is not registered with a form, or when a key registered `public: true` is not mounted by the visitor.

#### Scenario: The heading widget is in the registry
- **GIVEN** the editor bundle has loaded
- **WHEN** `getWidgetTypeEntry('nlHeading')` is called
- **THEN** it returns an entry with `public: true`, `noChrome: true`, a form, `displayName` "Kop", `kind` `content` and `defaultSize` 12 by 1

#### Scenario: The registry and the visitor agree
- **GIVEN** a new widget added to the visitor's allow-list without a registration
- **WHEN** the unit suite runs
- **THEN** the parity test fails naming the widget key
- @e2e exclude covered by tests/portal-widget-registry.spec.mjs 'a widget the visitor mounts without a description fails, named' and 'every key the visitor mounts is described, with all gallery fields' (node)

#### Scenario: The visitor bundle registers nothing
- **GIVEN** the production site build
- **WHEN** `portaliq-site.js` is searched for the registration module
- **THEN** it is not there, and it is in `portaliq-site-editor.js`
- @e2e exclude covered by tests/portal-widget-registry.spec.mjs 'the registration is loaded by the editor and not by the visitor' (node; it also reads js/portaliq-site.js when a build is present)

### Requirement: A shared configuration MUST map onto the stored placement and back (REQ-PGW-002)

Configuring a widget SHALL hand the kit's settings window `CnWidgetSettingsModal` (hydra `shared-page-editor-kit` 4.2; it replaced `CnAddWidgetModal` here on 8 Dec 2026) the widget's `{type: widgetKey, content: props}` and SHALL store the saved `content` as the widget's `props`. The placement's `id`, `slot` and geometry SHALL NOT pass through the dialog and SHALL NOT change on a submit. The stored shape in `page.body.widgets` and `page.draftBody.widgets` SHALL stay `{id, widgetKey, slot, gridX, gridY, gridWidth, gridHeight, props?}`, so a page saved before this change opens and saves without a migration. The window SHALL open without its Appearance part (`appearance` off), and nothing for chrome (`customTitle`, `styleConfig`, an icon) SHALL be stored for a portaliq widget.

#### Scenario: A heading's text changes and nothing else
- **GIVEN** a placed `nlHeading` with id `nlHeading-1`, `gridX` 0, `gridWidth` 12 and props `{text: 'Afval', level: 2}`
- **WHEN** the editor configures it, changes the text to "Afval scheiden" and saves the dialog
- **THEN** the draft holds `nlHeading-1` at `gridX` 0, width 12, with props `{text: 'Afval scheiden', level: 2}`
- @e2e exclude covered by tests/page-editor.spec.mjs 'a heading configured through the dialog changes its props and nothing else (REQ-PGW-002)' (node)

#### Scenario: An older page opens unchanged
- **GIVEN** a page whose body was saved before this change
- **WHEN** it is opened in the editor and saved as a draft without edits
- **THEN** `draftBody.widgets` equals `body.widgets`

### Requirement: The visitor's page MUST stay GridStack-free and pixel-identical (REQ-PGW-003)

The visitor bundle SHALL NOT contain GridStack, `CnWidgetPicker`, `CnWidgetDropOutline`, `CnWidgetSettingsModal` or any registry form. A published page SHALL render through the same `WidgetGrid` and `cellStyleOf` as before this change, so its pixels do not change.

#### Scenario: The example site looks the same
- **GIVEN** screenshots of the example site's published pages at 1440 px and 390 px taken before this change
- **WHEN** the same pages are captured after it
- **THEN** each pair differs by no pixel

#### Scenario: No editor code for a visitor
- **GIVEN** the production site build
- **WHEN** `portaliq-site.js` is analysed
- **THEN** it holds no GridStack, picker, dialog or form module
