# portal-page-designer Delta: page-grid-on-the-shared-page-editor

**Status**: draft
**Scope**: the layout canvas of the page editor is the shared nextcloud-vue `CnPageEditor` (hydra shared-page-editor-kit 4.3). Related: REQ-PIE-002 (one editor core), REQ-PIE-004 (undo), REQ-PIE-005 (newer save).

## ADDED Requirements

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
