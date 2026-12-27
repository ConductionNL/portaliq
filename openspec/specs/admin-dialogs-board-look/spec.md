# admin-dialogs-board-look Specification

## Purpose
The admin dialogs (issue an account, invite someone, choose media) are the library's board dialog when the manifest declares the board look: the boards' width, header and context line, and the media picker draws the library as selectable cards.

## Requirements

### Requirement: An admin dialog is the library dialog

Every dialog in `src/dialogs` SHALL render nextcloud-vue's `CnDialog` and SHALL accept a `look` prop that it passes on. Under `look: "board"` it is the board dialog; under the Nextcloud look it is Nextcloud's dialog, unchanged.

#### Scenario: The invite dialog is drawn as the board draws it
- **GIVEN** the portaliq manifest declares `look: "board"`
- **WHEN** staff open "Iemand uitnodigen" on the invitations page
- **THEN** the dialog is 640px wide with the board header and its close button
- @e2e exclude covered in part by tests/admin-dialogs-board-look.spec.mjs 'every dialog renders CnDialog and passes its look prop on' and 'the media picker is the wide dialog, the others keep the form width' (node --test, run by check:specs: the invite dialog is a CnDialog that passes `look` on and sets no width of its own); the 640px width and the board header are drawn by the library and no test measures them here

#### Scenario: The media picker is the wide dialog
- **WHEN** an editor opens Media in the page layout designer
- **THEN** the dialog takes the `wizard` width, 720px
- @e2e exclude covered in part by tests/admin-dialogs-board-look.spec.mjs 'the media picker is the wide dialog, the others keep the form width' (node --test, run by check:specs: MediaPickerDialog sets `width="wizard"` and no other dialog sets a width); the 720px the library draws for `wizard` is not measured here

### Requirement: A spawned dialog takes the app's look

A dialog opened with `spawnDialog` SHALL be opened through `spawnLookDialog`, which passes the manifest's look as the dialog's `look` prop. An explicit `look` passed by the caller SHALL win.

#### Scenario: Issuing an account opens the board dialog
- **GIVEN** the portaliq manifest declares `look: "board"`
- **WHEN** staff press "Account uitgeven"
- **THEN** the dialog opens with `look` set to `board`
- @e2e exclude covered by tests/admin-dialogs-board-look.spec.mjs 'every spawned dialog goes through spawnLookDialog' and 'spawnLookDialog hands the manifest look over, and an explicit look wins' (node --test, run by check:specs: the account dialog is opened through `spawnLookDialog`, which passes `board` because the manifest declares it)

### Requirement: An admin dialog names where it was opened

In the board look a dialog SHALL carry the boards' context line above its title: the page it was opened from ("Uitnodigingen", "Accounts"), and for the media picker the page the media is chosen for ("Afval scheiden en ophalen, media kiezen").

#### Scenario: The invite dialog names the invitations page
- **WHEN** staff open "Iemand uitnodigen"
- **THEN** "Uitnodigingen" stands above the title
- @e2e exclude covered in part by tests/admin-dialogs-board-look.spec.mjs 'the invite, issue and media dialogs carry the boards' context line' (node --test, run by check:specs: InviteDialog passes `t('portaliq', 'Invitations')` as its eyebrow and the Dutch catalogue reads "Uitnodigingen"); no test opens the dialog and reads the line above the title

#### Scenario: The media picker names the page
- **GIVEN** the page "Afval scheiden en ophalen" is open in the layout designer
- **WHEN** the editor opens Media
- **THEN** "Afval scheiden en ophalen, media kiezen" stands above the title
- @e2e exclude covered in part by tests/admin-dialogs-board-look.spec.mjs 'the invite, issue and media dialogs carry the boards' context line' (node --test, run by check:specs: the designer passes the page title to the picker, whose eyebrow is "{title}, choose media", and the Dutch catalogue reads "{title}, media kiezen"); no test opens the picker and reads the rendered line

### Requirement: The media picker draws the library as cards

The media picker SHALL draw the portal's published library items as a grid of cards, three to a row where the dialog is wide enough. Each card SHALL show a thumbnail for an image (from the public media route of the page's portal, with the item's alt text as its alternative text) or a file mark for a file, the name of the file the item serves, and the item's alt text. Pressing a card SHALL select it, and only one card SHALL be selected at a time. The uses of the selected item (hero image and share image for an image, "Copy for a text" for any item) SHALL stand in one action bar under the grid, and copying SHALL be confirmed in a status line.

#### Scenario: The editor picks a hero image from the cards
- **GIVEN** the page's portal has two published images and one published file
- **WHEN** the editor opens Media and presses the card of the first image
- **THEN** three cards show, the first selected, each with its file name and alt text
- **AND** the action bar offers "Use as hero image", "Use as share image" and "Copy for a text" for the selected image
- @e2e exclude covered in part by tests/admin-dialogs-board-look.spec.mjs 'the media picker draws the library as selectable cards with one action bar' (node --test, run by check:specs: the picker source has the card grid, the selected state, the file name and alt text on each card, and the hero, share and reference buttons in one bar under the grid) and tests/media-library.spec.mjs for the thumbnail and file name; the source is read, so no test shows three cards for two images and one file

#### Scenario: A file offers only the text reference
- **WHEN** the editor selects the card of a file
- **THEN** the action bar offers only "Copy for a text"
- **AND** after copying, "Copied. Paste it into a text widget." is announced
- @e2e exclude covered in part by tests/admin-dialogs-board-look.spec.mjs 'the media picker draws the library as selectable cards with one action bar' (node --test, run by check:specs: the page-image buttons sit behind `v-if="selected.kind === 'image'"` and the copy confirmation is in a `role="status"` region); no test selects a file card and reads the bar
