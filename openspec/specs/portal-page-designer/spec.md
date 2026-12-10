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

#### Scenario: Publishing promotes the draft

- **GIVEN** a page with a saved draft
- **WHEN** the editor publishes it
- **THEN** the public content API returns the draft's widgets as the page body,
  and the page no longer carries a draft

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

#### Scenario: An authenticated non-editor is refused

- **GIVEN** an authenticated user in no configured editor group and without
  admin rights
- **WHEN** they attempt to save a page through OpenRegister's object API
- **THEN** the write is refused

#### Scenario: Clearing the setting does not open the schema

- **GIVEN** editor groups are configured
- **WHEN** an administrator clears the setting
- **THEN** page writes are restricted to administrators, not opened to every
  authenticated user

#### Scenario: The read rules survive the write

- **GIVEN** the `page` schema's public read rule for published pages
- **WHEN** the editor groups are saved
- **THEN** anonymous visitors can still read published pages

### Requirement: A CMS read MUST NOT inherit another app's OpenRegister context

A read of this app's content SHALL address its own register and schema in a way
that cannot be captured by state another app left on the shared object service.

#### Scenario: A foreign pending schema does not break a content read

- **GIVEN** an earlier caller in the same request left a schema reference
  pending on the shared object service
- **WHEN** a portal's content is read
- **THEN** the read resolves this app's own schema and succeeds

#### Scenario: A schema owned by another app is never read

- **GIVEN** another app owns a schema with the same slug
- **WHEN** this app resolves that slug
- **THEN** it resolves the schema this app owns, or none at all

### Requirement: The site MUST offer an editing entry point only to a visitor who may edit

The rendered site SHALL show a floating editing control in the bottom-right
corner to a visitor whose session may edit pages, and SHALL show nothing to any
other visitor. The control SHALL open a menu whose actions reach the page
designer for the page being viewed, the page listing, and page creation.

#### Scenario: An anonymous visitor sees no control

- **GIVEN** a visitor with no session
- **WHEN** they open any page of the site
- **THEN** no editing control is present in the document

#### Scenario: An editor sees the control and reaches the designer

- **GIVEN** a signed-in visitor who may edit pages
- **WHEN** they open a page of the site and activate the editing control
- **THEN** a menu offers to edit that page, and choosing it opens the designer
  for the page at that route

#### Scenario: The identity of the page is not disclosed to others

- **GIVEN** a visitor who may not edit
- **WHEN** the editing context for a route is requested
- **THEN** the response states only that editing is unavailable, and names no
  page identifier

### Requirement: A page's widget grid MUST be editable by direct manipulation

The designer SHALL let an editor add a widget to a page, move it, resize it and
remove it on the shared 12-column grid, and SHALL persist the resulting
placements in the canonical widget-entry shape.

#### Scenario: A moved widget keeps its new cell

- **GIVEN** a page open in the designer
- **WHEN** the editor moves a widget to another cell and saves
- **THEN** the stored placement carries the new `gridX`/`gridY`, and reopening
  the designer shows it there

#### Scenario: A widget is added from the palette

- **GIVEN** a page open in the designer
- **WHEN** the editor adds a widget from the palette
- **THEN** the widget is placed on the grid with a valid geometry and its own
  identifier

#### Scenario: The grid may be edited without a pointer

- **GIVEN** a page open in the designer
- **WHEN** the editor moves a widget using the keyboard
- **THEN** the placement changes and the change is announced

### Requirement: The palette MUST mark widgets that cannot render on a public page

The palette SHALL offer the whole shared widget catalogue and SHALL mark every
entry that the public renderer will not mount, stating why, so an editor is not
offered a widget that would render as an inert placeholder without warning.

#### Scenario: A non-public widget is marked

- **GIVEN** a widget the public renderer does not mount
- **WHEN** the editor opens the palette
- **THEN** the entry is shown as unavailable for a public page, with the reason

#### Scenario: A public widget is offered normally

- **GIVEN** a widget the public renderer mounts
- **WHEN** the editor opens the palette
- **THEN** the entry is selectable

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
- @e2e exclude proven by tests/page-editor.spec.mjs "publishing a markdown page keeps its markdown"

#### Scenario: A markdown page opens as markdown
- **GIVEN** the same page
- **WHEN** the designer loads it
- **THEN** the editor state is `markdown`, it holds the source, and adding a widget changes nothing
- @e2e exclude proven by tests/page-editor.spec.mjs "a markdown page opens as markdown and refuses grid edits"

### Requirement: The admin designer and the portal edit mode MUST share one editor core (REQ-PIE-002)

The grid model, adding, removing and moving widgets, prop edits, the draft,
publish and discard payloads and the save SHALL live in `src/editor/` and be used
by the admin designer and by the portal edit mode alike. Neither host SHALL keep
its own copy.

#### Scenario: The designer delegates to the editor core
- **GIVEN** `src/views/PageLayoutDesigner.vue`
- **WHEN** its source is read
- **THEN** it creates its editor through `src/editor/index.js` and builds no body payload of its own
- @e2e exclude proven by tests/page-editor.spec.mjs "the designer delegates to the editor core"

#### Scenario: A widget added from the palette lands below the page
- **GIVEN** a grid page with a widget at rows 0 to 3
- **WHEN** an editor adds a `markdown` widget
- **THEN** it is placed at row 4, column 0, with the catalogue's default size, and selected
- @e2e exclude proven by tests/page-editor.spec.mjs "an added widget lands below everything and is selected"

### Requirement: A widget with a shared configuration form MUST be configured through it (REQ-PIE-003)

When the shared widget registry lists a `form` for a widget's key, the inspector
SHALL configure the widget through that form, reading the widget's `props` as the
form's content and storing the form's content as the widget's `props`. A key
without a form SHALL keep the field list, and a key without fields SHALL be
edited as one JSON object.

#### Scenario: A text widget uses the shared text form
- **GIVEN** a placed widget with key `text` and props `{text: 'Welkom'}`
- **WHEN** the editor selects it
- **THEN** the inspector mounts the registry's form for `text` with content `{text: 'Welkom'}`, and a change from the form is stored in `props`
- @e2e exclude proven by tests/page-editor.spec.mjs "a key with a shared form is configured through it"

#### Scenario: A public block without a form keeps its fields
- **GIVEN** a placed `hero` widget
- **WHEN** the editor selects it
- **THEN** no shared form is used and the fields read from the component's props are offered
- @e2e exclude proven by tests/page-editor.spec.mjs "a key without a form falls back to fields"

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
- @e2e exclude proven by tests/page-editor.spec.mjs "undo and redo a removal"

#### Scenario: The history is capped
- **GIVEN** 60 changes in a row
- **WHEN** the editor undoes as far as it can
- **THEN** it undoes 50 of them
- @e2e exclude proven by tests/page-editor.spec.mjs "the history holds 50 steps"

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
- @e2e exclude proven by tests/page-editor.spec.mjs "a save after someone else saved is refused before the write"

#### Scenario: The store refuses a racing write
- **GIVEN** a re-read that still shows 10:00
- **WHEN** the PUT with `If-Match: 10:00` is answered 409
- **THEN** the editor reports the same conflict
- @e2e exclude proven by tests/page-editor.spec.mjs "a 409 from the store is a conflict"

### Requirement: An editor MUST be able to shape a text block without knowing markdown

The designer SHALL show the text of a "Tekst" block (`markdown`) in a field labelled "Tekst", with a toolbar (`role="toolbar"`, with an accessible name) above the textarea. The toolbar SHALL offer Kop, Vet, Cursief, Lijst and Link as real buttons, each with an accessible name. Each button SHALL write the markdown for its mark into the textarea at the selection: `## ` at the start of the line for Kop, `**text**` for Vet, `_text_` for Cursief, `- ` before every selected line for Lijst, and `[text](address)` for Link. Ctrl+B and Ctrl+I, or Cmd on a Mac, SHALL do what Vet and Cursief do. The toolbar SHALL be one Tab stop with a roving tabindex: Left and Right SHALL move the focus between the buttons and wrap around, and Home and End SHALL go to the first and the last button. Link SHALL ask for the address in the panel, not in a browser prompt. After a button the focus SHALL return to the textarea with the selection on the changed text. The block SHALL keep storing markdown in `props.markdown` (REQ-ETT-001).

#### Scenario: A heading without typing markdown

- **GIVEN** a "Tekst" block selected in the designer, with the line "Fietspad Lindelaan" in its text
- **WHEN** the editor puts the cursor on that line and chooses Kop
- **THEN** the stored markdown holds `## Fietspad Lindelaan` and the cursor is still in the text
- @e2e exclude covered by `tests/editor-text-toolbar.spec.mjs` (the transformation and the wiring); the coordinator's live film run drives the button

#### Scenario: Bold and italic from the keyboard

- **GIVEN** a word selected in the text of a "Tekst" block
- **WHEN** the editor presses Ctrl+B, or Ctrl+I
- **THEN** the word is wrapped in `**`, or in `_`, and stays selected
- @e2e exclude covered by `tests/editor-text-toolbar.spec.mjs` (`shortcutFor` and the wrap)

#### Scenario: The toolbar is one Tab stop and the arrows move along it

- **GIVEN** the focus on the Kop button
- **WHEN** the editor presses Left
- **THEN** the focus moves to Link, the last button, which becomes the toolbar's only Tab stop
- @e2e exclude covered by `tests/editor-text-toolbar.spec.mjs` (`toolbarIndexFor`, `rovingTabindexes` and the wiring)

#### Scenario: A list from several lines

- **GIVEN** three lines selected, one of them empty
- **WHEN** the editor chooses Lijst
- **THEN** the two lines with text start with `- ` and the empty line stays empty
- @e2e exclude covered by `tests/editor-text-toolbar.spec.mjs`

#### Scenario: A link asks for its address in the panel

- **GIVEN** some words selected in the text
- **WHEN** the editor chooses Link, types an address and confirms
- **THEN** the words become `[words](address)` and no browser prompt was shown
- @e2e exclude covered by `tests/editor-text-toolbar.spec.mjs` (`applyLink`, and the component has no `window.prompt`)

#### Scenario: Existing pages keep working

- **GIVEN** a page whose "Tekst" block was written before the toolbar existed
- **WHEN** it is opened in the designer and on the site
- **THEN** the same markdown is shown in the textarea and rendered on the page, because the stored prop did not change
- @e2e exclude the stored shape is unchanged (`props.markdown`); asserted by the existing page-editor tests over the real `page` schema

### Requirement: The layout editor is a tab of the page

The page detail page SHALL carry an "Indeling" tab holding the layout editor (`PageLayoutEditor` widget). Embedded, the
editor SHALL NOT draw its own title, route and status line. The tab SHALL be addressable as `?_tab=layout`. The
standalone layout page SHALL keep working.

#### Scenario: PtPage

- **GIVEN** the page "Afval scheiden en ophalen"
- **WHEN** an editor opens its Indeling tab
- **THEN** the page header, pills and tabs stand above the editor and the editor shows no second title

### Requirement: The editor toolbar and block cards read as the board

The toolbar SHALL put "Blok toevoegen" first as the primary button with a plus icon, undo and redo as icon buttons with
their names as accessible labels, and Media with its icon, and SHALL say "Niet-opgeslagen wijzigingen" while the page
has unsaved changes. A block card SHALL name the block in the author's words for every NL Design System block in use,
never its code, and SHALL say its width under the name: "{n} kolommen", or "over de hele breedte" at 12.

#### Scenario: a lookup form 8 columns wide

- **GIVEN** an `nlLookupForm` block 8 columns wide
- **THEN** its card reads "Opzoekformulier" over "8 kolommen"

### Requirement: The example site seeds the board's draft

The example site SHALL seed a draft body for "Afval scheiden en ophalen" holding a hero, a warning notice, the lookup
form and the link list, leaving its published body as it is.

#### Scenario: a fresh example site

- **GIVEN** the Zuiddrecht example site installed on an empty instance
- **THEN** the page's editor opens on the draft with those four blocks, and the public page shows the published body

### Requirement: The palette MUST group widgets and let an editor search them (REQ-SNW-001)

The palette MUST show its public widgets in six groups, each under a heading, in this order: Inhoud, Navigatie, Formulieren, Terugkoppeling, Mijn omgeving, Opmaak. Widgets that do not render on a public page MUST come last, in the admin designer only, and stay marked as today. A search field MUST filter the palette on a widget's label, key, NL Design System name and synonyms, and MUST announce the number of hits. Every public widget MUST have a Dutch label.

#### Scenario: An editor looks for a heading
- GIVEN the palette is open
- WHEN the editor types "kop"
- THEN the Heading widget is listed under Inhoud
- AND a screen reader hears how many widgets match

#### Scenario: No widget is named by its key alone
- GIVEN the public widgets on `development`
- WHEN the palette renders
- THEN `siteNavigation` reads "Menu" and `form` reads "Formulier", not "Site navigation" and "Form"

### Requirement: An editor MUST be able to drag a widget from the palette onto the grid (REQ-SNW-002)

An editor MUST be able to drag a palette entry onto a grid cell, which places the widget there at its default size. Choosing an entry with a click or the Enter key MUST place it below everything already on the page, so the author sees where it went. The placed widget MUST get its own identifier and a valid geometry.

A SURPRISING PLACEMENT IS WORSE THAN A PREDICTABLE ONE. This requirement said "at the first free cell" until the editor was built, and the code appends below everything instead, for the reason `gridModel.addWidget()` carries in its docblock: a widget squeezed into a gap somewhere in the middle looks to the author like nothing happened. On an empty page the two readings agree, which is why the difference went unnoticed while it was written down. The requirement now says what the editor does and what an author can rely on; the drop is the gesture that places a widget somewhere in particular.

#### Scenario: A heading dropped at the top
- GIVEN a page open in the designer
- WHEN the editor drags "Kop" to the first row
- THEN a heading widget sits in the first row with its default size

#### Scenario: Keyboard only
- GIVEN the palette is open and focus is on "Kop"
- WHEN the editor presses Enter
- THEN a heading widget is placed below everything already on the page
- AND the editor can see it without scrolling past other widgets to look for it

#### Scenario: Both ways in place the same widget
- GIVEN a page with one widget in the first row
- WHEN the editor drops a heading on the second row, and on another page places one with Enter
- THEN both placements have the same geometry, their own identifiers and no properties set

### Requirement: The palette MUST NOT cover the grid it drops onto (REQ-SNW-004)

The palette MUST be a non-modal panel beside the canvas. It MUST paint no backdrop, and the grid MUST stay visible and take the pointer while the palette is open. The panel MUST stay open after a drop, so an editor can place a second widget without reopening it.

It MUST NOT trap focus. Opening it MUST move focus to its search field. Escape MUST close it, and closing it MUST return focus to the control that opened it. That control MUST say whether the palette is open, through `aria-expanded`.

A PALETTE THAT COVERS THE GRID CANNOT BE DRAGGED ONTO IT. REQ-SNW-002 was written and built as a modal dialog with a full-screen backdrop, and the backdrop took every pointer: the canvas was unreachable at any coordinate, so the drag half of "drag and key are the same act" could not be performed by anyone. The keyboard half passed its test and hid it. This requirement exists so that the panel's shape is a requirement rather than a styling choice someone can undo.

#### Scenario: The grid stays reachable while the palette is open
- GIVEN the palette is open over a page in the designer
- WHEN the editor points at a cell on the canvas
- THEN the canvas takes the pointer and no part of the palette is over it

#### Scenario: Escape closes the palette and gives focus back
- GIVEN the palette is open and focus is in its search field
- WHEN the editor presses Escape
- THEN the palette closes and focus is on the control that opened it

### Requirement: Form fields MUST be added inside a form widget (REQ-SNW-003)

The Formulieren group MUST add a field to the selected `form` widget, not a widget to the grid. With no form widget selected, the group MUST say that a form must be chosen first. Each field type MUST offer its own editable fields, and always its name, label and whether it is required. The field list MUST be stored on the form widget.

#### Scenario: A date field in a contact form
- GIVEN a `form` widget is selected
- WHEN the editor adds "Datum" from Formulieren and labels it "Geboortedatum"
- THEN the form shows a day, month and year group with the legend "Geboortedatum"

#### Scenario: No form selected
- GIVEN no `form` widget is selected
- WHEN the editor opens Formulieren
- THEN the group says to select a form first and adds nothing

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
