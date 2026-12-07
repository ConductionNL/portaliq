## ADDED Requirements

### Requirement: A list may mark each line with a tick

An `nlList` with `display: checks` SHALL draw each line with a tick in the primary colour before
it and no bullet. Without it the list SHALL render as before.

#### Scenario: A start page lists what waits after signing in
- **GIVEN** a page with an `nlList` of three lines and `display: checks`
- **WHEN** a visitor opens the page
- **THEN** each line shows a tick before its text and no bullet

### Requirement: A task list may draw each task as a tile with a line of text

An `nlQuickTasks` with `look: tiles` SHALL draw each task as a tile of its own: its name and a
chevron on one line and the task's `text`, when given, under it, on the set's card line and corner
tokens. With `look: list` (the default) the list SHALL render as before and ignore `text`.

#### Scenario: Six tasks as tiles
- **GIVEN** a task list with `look: tiles`, three columns and six tasks that each carry a `text`
- **WHEN** a visitor opens the page
- **THEN** six tiles show in two rows of three, each a single link with its name, a chevron and its text

### Requirement: A note may stand on a ground with buttons

An `nlNote` with `tone: subtle` or `tone: inverse` SHALL draw a block on the set's subtle ground or
its primary colour, its heading a level-2 heading, its text under it and up to three `buttons`
(`{label, href}`) under the text: outlined in the action colour on the subtle ground, a ghost button
in the text colour on the primary colour. A button without a label or a usable address SHALL be left
out. Without a `tone` the note SHALL render as the plain note it was.

#### Scenario: A help block on the primary colour
- **GIVEN** a note with `tone: inverse`, the heading "Hulp nodig?" and two buttons
- **WHEN** a visitor opens the page
- **THEN** the block shows on the primary colour with its heading, its text and two ghost buttons

### Requirement: The sign-in card's note may end in a link

An `nlSignIn` card MAY carry `noteLink` (`{label, href}`): a link after the note's text. A set MAY
name the card's padding, the gap between its parts and a rule above the note as tokens; a set that
names none keeps the card as it was.

#### Scenario: The note leads to how an account is made
- **GIVEN** a sign-in card with a note and `noteLink` "Lees hoe dat werkt"
- **WHEN** a visitor opens the page
- **THEN** the note ends in the link "Lees hoe dat werkt"

### Requirement: A set may name the band's room and the grid's gaps

The site SHALL read the room above and under rows on a band, the gap between grid cells and the
gap in a stack of cells from set tokens, with 40px, 8px and 1rem as the defaults.

#### Scenario: A set without the tokens
- **GIVEN** a portal whose set names none of these tokens
- **WHEN** a visitor opens a page with rows on a band
- **THEN** the band keeps 40px above and under its rows and the cells keep their gaps

### Requirement: A link may carry a chevron before its text

An `nlLink` with `chevron: true` SHALL draw a small chevron in the link's colour before its text.
Without it the link SHALL render as before.

#### Scenario: A start page's "read more" link
- **GIVEN** a page with an `nlLink` "Lees meer over Mijn KVK" and `chevron: true`
- **WHEN** a visitor opens the page
- **THEN** a chevron shows before the link's text, in the link's colour

### Requirement: A page's lead takes the set's website measures

A paragraph block's lead SHALL read the set's website lead tokens (size, weight, line, width)
before its Utrecht lead tokens, so a set that names both shows its website lead on the site. A set
that names no website lead token SHALL keep the Utrecht lead.

#### Scenario: Mijn KVK's start page lead
- **GIVEN** the kvk set, which names an 18px light website lead at most 600px wide and a 20px Utrecht lead
- **WHEN** a visitor opens the Mijn KVK start page
- **THEN** the lead is 18px, light and at most 600px wide

