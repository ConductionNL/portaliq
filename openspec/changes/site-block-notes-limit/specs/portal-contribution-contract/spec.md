# portal-contribution-contract: delta for site-block-notes-limit

## MODIFIED Requirements

### Requirement: A portal may place a note under a contributed block

A portal MAY name `blockNotes`, at most twenty-four entries. An entry names its block by `collection`
(the collection id of a collection block an app contributes) and optionally by `app` (the
contributing app); it carries an optional `title`, a `text` and optionally a `link` of a `label`
and an in-site `route` (one leading slash), and MAY carry `translations` keyed by language with
`title`, `text` and `label`. Under every collection block or detail card (`type: detail`) that
matches, the own area SHALL draw the note in the page language: its heading, its text and its link, each word of the page language when
`translations` has it. The note SHALL show only where its block shows (a block hidden when empty
hides its note). An entry without a collection or a text SHALL NOT be drawn; a link without a label
or with another route SHALL be left out. The words are the portal's own, so the contributing app's
page stays generic.

#### Scenario: Thirteen notes all show

- **GIVEN** portal `mijn-conduction`, which names thirteen block notes
- **WHEN** the portal's notes are read for the own area
- **THEN** all thirteen are kept, the last one under the client's environments included
- **AND** the site is valid against the portal schema

#### Scenario: More than twenty-four notes

- **GIVEN** a portal that names thirty block notes
- **WHEN** they are read
- **THEN** the first twenty-four are kept and the rest are left out
