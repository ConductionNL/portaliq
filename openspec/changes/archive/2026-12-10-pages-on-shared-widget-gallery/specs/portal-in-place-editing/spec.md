# portal-in-place-editing Delta: pages-on-shared-widget-gallery

**Status**: draft
**Scope**: the site's edit mode is opened from the buildiq square and adds and configures widgets through the shared picker and dialog. REQ-PIE-009 (editing only by Nextcloud editors on the Nextcloud origin) is unchanged.

## ADDED Requirements

### Requirement: The buildiq square's menu MUST follow the edit state (REQ-PGW-004)

Outside edit mode the square SHALL offer, in this order (board `portaliq/PtSitePage`): "Pagina bewerken" (only when the route resolves to a page), "Widget toevoegen…" (disabled, with the hint "bij bewerken"), "Pagina's…", "Menu…" and "In de beheeromgeving openen". A new page is made from "Pagina's…". In edit mode it SHALL offer "Concept opslaan", "Widget toevoegen…", "Pagina's…", "Menu…" and "Annuleren", and SHALL show its pressed state. "Widget toevoegen…" SHALL open the widget picker. "Pagina's…" and "Menu…" SHALL open the page tree and the menu editor of REQ-PIE-010 and REQ-PIE-011. "Annuleren" SHALL leave edit mode, asking first when there are unsaved changes. Publish, discard, undo and redo SHALL stay in the edit bar (REQ-PGW-006).

#### Scenario: Add widget only while editing
- **GIVEN** an editor on `/over-ons` outside edit mode
- **WHEN** they open the buildiq square
- **THEN** "Widget toevoegen…" is disabled
- **AND** after choosing "Pagina bewerken" and opening the square again, "Widget toevoegen…" opens the widget picker

#### Scenario: Concept opslaan saves a draft
- **GIVEN** the edit mode on `/over-ons` with one widget added
- **WHEN** the editor chooses "Concept opslaan" in the buildiq square
- **THEN** the page's `draftBody` holds the new widget and the public page is unchanged

#### Scenario: A route without a page
- **GIVEN** an editor on a route that resolves to no page
- **WHEN** they open the buildiq square
- **THEN** "Pagina bewerken" is not offered, and "Pagina's…", which also makes a new page, is

### Requirement: A site address MUST open edit mode with `cn_edit=1` (REQ-PGW-005)

A site address carrying `cn_edit=1` SHALL open that page's edit mode once, after the editing context answers `canEdit: true`, and SHALL then remove the parameter from the address, so a reload does not open it again. This is how a manifest app opens edit mode from its admin square (nextcloud-vue `admin-buildiq-square`). The admin designer's link to the page on the site SHALL carry it. Without `canEdit: true` the parameter SHALL do nothing and SHALL say nothing.

#### Scenario: From the admin designer to edit mode on the site
- **GIVEN** an editor in the admin designer for `/over-ons`
- **WHEN** they follow its link to the site
- **THEN** `/over-ons` opens in edit mode and the address no longer carries `cn_edit`

#### Scenario: On a custom portal domain nothing opens
- **GIVEN** a visitor on the portal's own domain, where the editing context answers `canEdit: false`
- **WHEN** they open an address with `cn_edit=1`
- **THEN** the page renders as for any visitor and no editing control is present

### Requirement: The portal edit bar MUST be launchpad's edit bar without its dashboard controls (REQ-PGW-006)

In edit mode the portal SHALL show one edit bar across the top of the page (boards `portaliq/PtSiteEditMode`, `kvk/PtHomeEdit`; Ruben, 7 Dec 2026). It SHALL read "Je bewerkt {page title}" with the state "Concept · {n} wijzigingen" (one: "Concept · 1 wijziging"), and SHALL offer Ongedaan maken, Opnieuw, Widget toevoegen, Concept opslaan, Weggooien and Publiceren, with Publiceren as the primary action. It SHALL NOT offer Kolommen or Dashboardinstellingen: the site grid is always twelve columns and has no settings of its own. Weggooien SHALL discard the draft after a confirmation and leave the published page untouched (the discard of portal-page-designer). The same bar SHALL be used on public pages and on Mijn pages.

#### Scenario: The bar on a public page
- **GIVEN** an editor in edit mode on "Werk in uitvoering" with two unsaved changes
- **WHEN** they look at the edit bar
- **THEN** it reads "Je bewerkt Werk in uitvoering" and "Concept · 2 wijzigingen"
- **AND** it offers Ongedaan maken, Opnieuw, Widget toevoegen, Concept opslaan, Weggooien and Publiceren, and neither Kolommen nor Dashboardinstellingen

#### Scenario: Weggooien keeps the published page
- **GIVEN** a page with a saved draft
- **WHEN** the editor chooses Weggooien and confirms
- **THEN** the draft is gone and visitors still see the published version

## MODIFIED Requirements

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

### Requirement: The editor names a block by its widget's name

The page editor MUST name a placed block by its widget's name, the same name the widget picker shows: the registry entry's `displayName` ("Tekst (markdown)"), else its key written as words. This holds for the block's bar on the page, its accessible name and the title of its configuration dialog. The raw key ("markdown") MUST NOT be shown where a name exists.

#### Scenario: A text block on the page
- **GIVEN** an editor places a `markdown` block
- **WHEN** the page is in edit mode and the editor chooses Configure on it
- **THEN** the block's bar reads "Tekst (markdown)" and the dialog's title names "Tekst (markdown)"
