# Delta: portal-contribution-contract

## ADDED Requirements

### Requirement: A portal may lay out the blocks an app contributes

A portal MAY name `blockLayout`, at most twenty-four entries. An entry names its block by `type` and
`collection`, and optionally by `app` (the contributing app) and `page` (the id of the page the
block stands on, for a block type that stands on several pages). It MAY carry a `display` the block
type knows (steps: `list`, `bars` or `highlight`), a `label` and `labels` (the heading per language
code), and a `place`: `top` (across the width), `main` or `aside` (a side column). The site SHALL
draw every block an entry names with that display and that heading in the page language, and
SHALL leave a block no entry names as the app wrote it. An unknown display or place SHALL be
dropped; an entry that names no block or changes nothing SHALL be left out.

A page on which a block or a note is placed `aside` SHALL draw the blocks placed `top` across the
width, then the `main` blocks beside a side column with the `aside` blocks, on a wide screen, and
one column with the side column after the main one on a narrow screen. A page that places nothing
SHALL draw as before. A `blockNotes` entry MAY name the block's `type` (the note then stands only
with that block of its collection) and `place: aside`: the note then stands in the side column as a
section under its title instead of under its block, and only while its block is on the page; a
text of several lines there reads as a short list. The steps as bars SHALL read the colours
`--nldesign-component-step-bar-done-color`, `-current-color` and `-todo-color` when the portal's
`tokens` set them, and their former colours otherwise.

#### Scenario: The ministry's case page as board rijkshuisstijl/PtCase
- **GIVEN** portal `mijnoverheid-voorbeeld` lays out dossiq's case page `mijnZaken`: the steps as bars across the top under "Stappen", the facts under "Uw verzoek", "Documenten", "Verloop", the case's tasks aside, and a note "Uw rechten" aside
- **WHEN** Esther van Dam opens MVZ-2026-1187
- **THEN** the steps stand as bars across the width, done green, current blue, to do grey
- **AND** "Uw verzoek", "Documenten" and "Verloop" stand in the main column, "Uw taken bij deze zaak" and "Uw rechten" with its three rights as a list in the side column

#### Scenario: In English
- **WHEN** the page is in English
- **THEN** the headings read "Steps", "Your request", "Documents", "History" and "Your rights"

#### Scenario: The overview keeps one column
- **GIVEN** the tasks entry names page `mijnZaken`
- **WHEN** Esther opens the overview, whose tasks list is a block of the same type and collection
- **THEN** the overview draws one column, without "Uw rechten"

#### Scenario: A portal without a layout
- **GIVEN** a portal without `blockLayout` and without notes placed aside
- **THEN** every page draws as before
