# portal-in-place-editing Specification

## Purpose
An editor edits a Portaliq portal from the portal itself: the page they are
reading, the pages around it and the menu, with the same editor the admin app
uses. Only Nextcloud users in the editor groups edit, and only on the Nextcloud
origin.

## Requirements

### Requirement: An editor MUST be able to edit a page in place on the portal (REQ-PIE-006)

On a page the editing context says the visitor may edit, the buildiq square SHALL offer "Pagina bewerken". Choosing it SHALL replace the rendered page with the editable grid in the portal's own theme, with the shared widget picker (public widgets placeable, the others greyed with "Niet op een openbare pagina"), the edit bar of REQ-PGW-006, Configure and Remove on every widget (Configure opening `CnWidgetSettingsModal`), save draft, publish, discard, the page history, undo and redo, and a way to leave edit mode.

#### Scenario: An editor edits the page they are reading
- **GIVEN** an editor on the published page `/over-ons`
- **WHEN** the editor chooses "Pagina bewerken" in the buildiq square, adds a markdown widget from the picker and saves a draft
- **THEN** the page's `draftBody` holds the new widget and the public page is unchanged

#### Scenario: The palette offers public widgets only
- **GIVEN** the portal edit mode
- **WHEN** the editor opens the widget picker
- **THEN** every card that can be selected or placed is a widget the public renderer mounts
- **AND** the other widgets, Mijn omgeving's among them, are shown greyed with "Niet op een openbare pagina", not hidden

#### Scenario: Leaving edit mode shows the page again
- **GIVEN** the portal edit mode with no unsaved change
- **WHEN** the editor leaves edit mode
- **THEN** the rendered page is shown as a visitor sees it

### Requirement: The portal editor MUST NOT weigh on a visitor's first load (REQ-PIE-007)

The editor, the grid library, the widget picker, the drop outline, the configuration dialog and the widget forms SHALL load as a separate bundle only when an editor enters edit mode. The site entry SHALL grow by no more than the buildiq square and the loader.

#### Scenario: The entry stays under budget
- **GIVEN** the production site build
- **WHEN** it is built
- **THEN** `portaliq-site.js` stays under the 410 KiB limit and the editor, the picker and the dialog are in their own bundle

### Requirement: The editor and the public page MUST place widgets identically (REQ-PIE-008)

The public renderer and the editor SHALL compute a widget's column, row, width
and height through one function, so the same widgets land in the same cells in
both.

#### Scenario: Same widgets, same cells
- **GIVEN** widgets at `gridX` 0 and 6 with width 6, and one at `gridX` 10 with width 6
- **WHEN** the renderer's cell style and the editor's placement are computed
- **THEN** both put the first two side by side and clamp the third inside 12 columns
- @e2e exclude a geometry computation compared across two code paths (renderer cell style against editor placement); no single page shows both: `tests/site-edit-mode.spec.mjs`

### Requirement: Editing MUST be reserved to Nextcloud editors on the Nextcloud origin (REQ-PIE-009)

Only a Nextcloud user who passes `PageEditorService::mayEdit()` SHALL be offered
editing. A portal account SHALL never be. On a custom portal domain, where there
is no Nextcloud session, the editing context SHALL answer `canEdit: false`.

#### Scenario: A portal account is not an editor
- **GIVEN** a visitor signed in with DigiD
- **WHEN** the site asks the editing context
- **THEN** it answers `canEdit: false` and no edit control is shown
- @e2e exclude covered by CmsEditorControllerTest::testARefusalNamesNoPage (phpunit) and tests/editing-context-golden.spec.mjs 'every refusal and every failure is null' (node)

### Requirement: Pages MUST form a tree an editor manages from the portal (REQ-PIE-010)

A page SHALL carry an optional `parent` page and an `order`. From the portal edit
mode an editor SHALL create a page under a parent, rename it, move it to another
parent or position, and delete a page that was never published. The route SHALL
stay the page's address, so a move never changes a link.

#### Scenario: An editor creates a page under another
- **GIVEN** the portal edit mode on `/over-ons`
- **WHEN** the editor creates "Contact" under it with route `/over-ons/contact`
- **THEN** a draft page with that parent and route exists and is not served publicly
- @e2e exclude covered by tests/site-page-tree.spec.mjs 'an editor creates a page under another, as a draft the schema accepts' (node)

#### Scenario: A published page cannot be deleted from the portal
- **GIVEN** a published page
- **WHEN** the editor opens its actions
- **THEN** delete is not offered
- @e2e exclude covered by tests/site-page-tree.spec.mjs 'a published page cannot be deleted from the portal, a draft can' (node)

### Requirement: An editor MUST be able to edit the portal's menu from the portal (REQ-PIE-011)

From the portal edit mode an editor SHALL add, rename, reorder and remove the
items of the portal's menu, and save them to the portal's `menu` object.

#### Scenario: An editor adds a menu item
- **GIVEN** the portal's menu with "Home" and "Over ons"
- **WHEN** the editor adds "Contact" linking to `/over-ons/contact` and saves
- **THEN** the menu object holds three items in that order
- @e2e exclude covered by tests/site-page-tree.spec.mjs 'an editor adds, renames, reorders and removes menu items, and the menu saves as the schema wants' (node)

### Requirement: Writes to the menu MUST be governed by the editor groups (REQ-PIE-012)

Applying the editor groups SHALL write them into the `menu` schema's
authorization for create, update and delete, as it does for `page`, so
OpenRegister refuses a menu write by anyone else.

#### Scenario: The editor groups reach the menu schema
- **GIVEN** the editor groups `redactie`
- **WHEN** they are applied
- **THEN** the `menu` schema's create, update and delete rules name `redactie`
- **AND** its read rules keep the public rule on published items and the staff group, and gain `redactie`, so an editor can read what they may write
- @e2e exclude covered by tests/Unit/Service/PageEditorServiceTest.php testTheEditorGroupsAlsoWriteTheMenu (phpunit)

### Requirement: The editor names a block by its widget's name

The page editor MUST name a placed block by its widget's name, the same name the widget picker shows: the public label the portal gives it ("Tekst" for `markdown`), else the registry entry's `displayName`, else its key written as words. This holds for the block's bar on the page, its accessible name and the title of its configuration dialog. The raw key ("markdown") MUST NOT be shown where a name exists.

#### Scenario: A text block on the page
- **GIVEN** an editor places a `markdown` block
- **WHEN** the page is in edit mode and the editor chooses Configure on it
- **THEN** the block's bar reads "Tekst" and the dialog's title reads "Widget settings: Tekst"
- @e2e exclude covered by tests/page-editor.spec.mjs 'a widget reads by its name: the public label, the registry name, else the key in words', 'a widget’s public label outranks its registry name, in the bar and in the dialog title' and 'the editor shows the widget name, never the raw key, in the cell bar, the item name and the inspector' (node)

### Requirement: The editor's notices must read at AA contrast

The editor's success, error, warning and info notices, and the buttons drawn in those colours, MUST reach a WCAG AA contrast of at least 4.5:1 for their text, using CSS variables only. Each status colour is a light tint mixed from its `-text` colour and the page background.

#### Scenario: "Gepubliceerd." after publishing
- GIVEN an editor publishes a page
- WHEN the "Gepubliceerd." notice shows
- THEN its text and its edge reach at least 4.5:1 against its background
- @e2e exclude covered by tests/site-edit-mode.spec.mjs 'the editor notices and the delete button read at AA contrast, from tokens only' (node)

### Requirement: The site MUST show what an editor published, not a cached copy (REQ-SSP-001)

After an editor publishes a page in place, or leaves edit mode, the site SHALL
read the page from the server past the browser cache and show that version.
The content API SHALL NOT answer a signed-in Nextcloud user with a publicly
cacheable response, and SHALL keep answering an anonymous visitor with one.

#### Scenario: An editor publishes and leaves edit mode
- **GIVEN** an editor on the published page `/over-ons`, which their browser read before
- **WHEN** the editor changes it in place, publishes and leaves edit mode
- **THEN** the site shows the published version at once, not the copy the browser cached
- test: `tests/site-edit-mode.spec.mjs` ("a fresh page read goes past the browser cache, an ordinary one does not", "the editor tells the site it published, and the site re-reads the page fresh")
- @e2e exclude covered by tests/site-edit-mode.spec.mjs ("a fresh page read goes past the browser cache, an ordinary one does not", "the editor tells the site it published, and the site re-reads the page fresh") (node, named by this scenario)

#### Scenario: A signed-in reader gets no cacheable page
- **GIVEN** a signed-in Nextcloud user and no resident bearer
- **WHEN** they read a page from `/api/content/page`
- **THEN** the answer is `Cache-Control: private, no-store`
- test: PHPUnit `tests/Unit/Controller/ContentControllerTest.php` ("testAPageReadBySignedInNextcloudUserIsNeverCached")
- @e2e exclude covered by tests/Unit/Controller/ContentControllerTest.php ("testAPageReadBySignedInNextcloudUserIsNeverCached") (phpunit, named by this scenario)

#### Scenario: An anonymous visitor's page stays cacheable
- **GIVEN** no Nextcloud session and no resident bearer
- **WHEN** a visitor reads a page from `/api/content/page`
- **THEN** the answer is `Cache-Control: public, max-age=300, must-revalidate`
- test: PHPUnit `tests/Unit/Controller/ContentControllerTest.php` ("testAPageReadByAnonymousVisitorStaysCacheable")
- @e2e exclude covered by ContentControllerTest::testAPageReadByAnonymousVisitorStaysCacheable (phpunit)

### Requirement: The portal editor speaks the editor's Nextcloud language

The edit mode on the portal SHALL show its own labels, and the labels of the nextcloud-vue components it uses (the widget picker, the publish and history dialogs, a widget's settings), in the signed-in editor's Nextcloud language. The page's `lang` is the language of the page's content and is only the fallback when the editor's language cannot be read.

#### Scenario: A Dutch editor on a page served in English
- **GIVEN** an editor whose Nextcloud language is Dutch
- **AND** the portal serves the page with `lang="en"`
- **WHEN** the editor chooses "Deze pagina bewerken"
- **THEN** the edit bar reads "Widget toevoegen", "Ongedaan maken", "Concept opslaan" and "Publiceren"
- **AND** the widget picker's search field reads "Widgets zoeken" and the publish dialog asks "Deze pagina publiceren?"
- @e2e exclude covered by tests/editor-language.spec.mjs "the editor's Nextcloud language wins over the page's", 'the edit mode registers both catalogues for a Dutch editor', 'the edit bar and the search block settings read Dutch' and "the library's dialogs in the editor read Dutch" (node)

#### Scenario: The buildiq square's menu speaks the same language as the edit bar
- **GIVEN** an editor whose Nextcloud language is English
- **AND** the portal serves the page with `lang="nl"`
- **WHEN** the editor opens the menu under the buildiq square
- **THEN** it reads "Edit page", "Add widget… (while editing)", "Pages…", "Menu…" and "Open in the admin environment"
- @e2e exclude covered by tests/buildiq-square.spec.mjs 'the square speaks the signed-in editor’s Nextcloud language, not the page’s' and 'the menu is English source strings, and every site language translates them' (node)
- **AND** for an editor whose Nextcloud language is Dutch it reads "Pagina bewerken", "Widget toevoegen… (bij bewerken)", "Pagina’s…", "Menu…" and "In de beheeromgeving openen"

### Requirement: The widget picker's cards read in the editor's language

The name and description on every card of the widget picker SHALL read in the editor's language: the signed-in editor's Nextcloud language on the portal, Nextcloud's own language in the admin designer. Portal widgets SHALL describe themselves in English source strings, translated through the site catalogue's widget strings in Dutch, English, French and German. A language the catalogue does not carry SHALL read English. The visitor's bundle SHALL NOT carry these strings.

#### Scenario: A Dutch editor reads Dutch cards
- **GIVEN** an editor whose Nextcloud language is Dutch
- **WHEN** the editor opens "Widget toevoegen"
- **THEN** the cards read "Tabbladen", "Taalkeuze" and "Misstand melden", each with its Dutch description
- @e2e exclude covered by tests/widget-names-language.spec.mjs 'the picker cards read in the editor language, and English for any other' (node)

#### Scenario: A German editor reads German cards
- **GIVEN** an editor whose Nextcloud language is German
- **WHEN** the editor opens the picker
- **THEN** the cards read "Registerkarten", "Sprachauswahl" and "Problem melden"
- @e2e exclude covered by tests/widget-names-language.spec.mjs 'the picker cards read in the editor language, and English for any other' (node)

#### Scenario: An unknown language reads English
- **GIVEN** an editor whose Nextcloud language is Spanish
- **WHEN** the editor opens the picker
- **THEN** the cards read "Tabs", "Language choice" and "Report a problem"
- @e2e exclude covered by tests/widget-names-language.spec.mjs 'the picker cards read in the editor language, and English for any other' (node)

### Requirement: The buildiq square's menu MUST follow the edit state (REQ-PGW-004)

Outside edit mode the square SHALL offer, in this order (board `portaliq/PtSitePage`): "Pagina bewerken" (only when the route resolves to a page), "Widget toevoegen…" (disabled, with the hint "bij bewerken"), "Pagina's…", "Menu…" and "In de beheeromgeving openen". A new page is made from "Pagina's…". In edit mode it SHALL offer "Concept opslaan", "Widget toevoegen…", "Pagina's…", "Menu…" and "Annuleren", and SHALL show its pressed state. "Widget toevoegen…" SHALL open the widget picker. "Pagina's…" and "Menu…" SHALL open the page tree and the menu editor of REQ-PIE-010 and REQ-PIE-011. "Annuleren" SHALL leave edit mode, asking first when there are unsaved changes. Publish, discard, undo and redo SHALL stay in the edit bar (REQ-PGW-006).

#### Scenario: Add widget only while editing
- **GIVEN** an editor on `/over-ons` outside edit mode
- **WHEN** they open the buildiq square
- **THEN** "Widget toevoegen…" is disabled
- **AND** after choosing "Pagina bewerken" and opening the square again, "Widget toevoegen…" opens the widget picker
- @e2e exclude covered by tests/buildiq-square.spec.mjs 'outside edit mode: edit, add (disabled), pages, menu, beheeromgeving, in that order' (node)

#### Scenario: Concept opslaan saves a draft
- **GIVEN** the edit mode on `/over-ons` with one widget added
- **WHEN** the editor chooses "Concept opslaan" in the buildiq square
- **THEN** the page's `draftBody` holds the new widget and the public page is unchanged
- @e2e exclude the write is the editor's own payload, covered by tests/page-editor-draft-and-discard.spec.mjs 'Concept opslaan puts the edited body in draftBody and leaves the published body' (node, check:page-editor-draft-and-discard)

#### Scenario: A route without a page
- **GIVEN** an editor on a route that resolves to no page
- **WHEN** they open the buildiq square
- **THEN** "Pagina bewerken" is not offered, and "Pagina's…", which also makes a new page, is
- @e2e exclude covered by tests/buildiq-square.spec.mjs 'a route without a page offers no edit, and Pagina’s… is the app’s page list' (node)

### Requirement: A site address MUST open edit mode with `cn_edit=1` (REQ-PGW-005)

A site address carrying `cn_edit=1` SHALL open that page's edit mode once, after the editing context answers `canEdit: true`, and SHALL then remove the parameter from the address, so a reload does not open it again. This is how a manifest app opens edit mode from its admin square (nextcloud-vue `admin-buildiq-square`). The admin designer's link to the page on the site SHALL carry it. Without `canEdit: true` the parameter SHALL do nothing and SHALL say nothing.

#### Scenario: From the admin designer to edit mode on the site
- **GIVEN** an editor in the admin designer for `/over-ons`
- **WHEN** they follow its link to the site
- **THEN** `/over-ons` opens in edit mode and the address no longer carries `cn_edit`
- @e2e exclude covered by tests/buildiq-square.spec.mjs 'cn_edit=1 asks for edit mode, and is taken off the address afterwards' and 'the designer’s link to the site carries cn_edit=1' (node)

#### Scenario: On a custom portal domain nothing opens
- **GIVEN** a visitor on the portal's own domain, where the editing context answers `canEdit: false`
- **WHEN** they open an address with `cn_edit=1`
- **THEN** the page renders as for any visitor and no editing control is present
- @e2e exclude covered by tests/editing-context-golden.spec.mjs 'every refusal and every failure is null' (a `canEdit: false` answer gives no context) and tests/buildiq-square.spec.mjs 'the shell opens edit mode from the address only once the context said yes' (a refusal returns before the address is read) (node)

### Requirement: The portal edit bar MUST be launchpad's edit bar without its dashboard controls (REQ-PGW-006)

In edit mode the portal SHALL show one edit bar across the top of the page (boards `portaliq/PtSiteEditMode`, `kvk/PtHomeEdit`; Ruben, 7 Dec 2026). It SHALL read "Je bewerkt {page title}" with the state "Concept · {n} wijzigingen" (one: "Concept · 1 wijziging"), and SHALL offer Ongedaan maken, Opnieuw, Widget toevoegen, Concept opslaan, Weggooien and Publiceren, with Publiceren as the primary action. It SHALL NOT offer Kolommen or Dashboardinstellingen: the site grid is always twelve columns and has no settings of its own. Weggooien SHALL discard the draft after a confirmation and leave the published page untouched (the discard of portal-page-designer). The same bar SHALL be used on public pages and on Mijn pages.

#### Scenario: The bar on a public page
- **GIVEN** an editor in edit mode on "Werk in uitvoering" with two unsaved changes
- **WHEN** they look at the edit bar
- **THEN** it reads "Je bewerkt Werk in uitvoering" and "Concept · 2 wijzigingen"
- **AND** it offers Ongedaan maken, Opnieuw, Widget toevoegen, Concept opslaan, Weggooien and Publiceren, and neither Kolommen nor Dashboardinstellingen
- @e2e exclude covered by tests/site-edit-mode.spec.mjs 'the edit bar reads in Dutch as the board draws it: the title, the draft state and the six actions (REQ-PGW-006)' and 'the edit bar offers the six actions of REQ-PGW-006 and no dashboard controls' (node; they read the bar's source and the Dutch catalogue, no browser renders it)

#### Scenario: Weggooien keeps the published page
- **GIVEN** a page with a saved draft
- **WHEN** the editor chooses Weggooien and confirms
- **THEN** the draft is gone and visitors still see the published version
- @e2e exclude covered by tests/page-editor.spec.mjs 'discarding a draft of a markdown page leaves its body as it was' and tests/page-editor-regions.spec.mjs 'discarding a draft keeps the published regions as they were' and tests/page-editor-draft-and-discard.spec.mjs 'Weggooien removes the draft and keeps the published body' (node); the confirmation before it runs is asserted in tests/site-edit-mode.spec.mjs 'the edit bar offers the six actions of REQ-PGW-006 and no dashboard controls'
