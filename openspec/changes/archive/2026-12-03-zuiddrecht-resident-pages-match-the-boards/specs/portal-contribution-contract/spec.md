# Spec: Portal contribution contract

## ADDED Requirements

### Requirement: A contribution may declare the board displays
A contribution MAY declare, and the server MUST keep only when well formed: on a `cases` block
`display: compact` (the number left, a tag right, the title as a link, a bar and one line under
it), `showAll: true` (the link to every case beside the heading whenever the collection has a
page) and `yourTurn` (the values of the collection's `turnField` at which the tag reads the turn's
words in the warning tone instead of the status); on a `tasks` block with `display: highlight`
a `tone` of `warning` or `info`, `dueInLine: true` (the due day joins the sub line) and a
`buttonLabelField` the collection projects (a row's own non-blank value names its button, a fee
reads "Betalen"; `buttonLabel` stays the words for a row without one); on an
`inbox` block `display: list` (a title and the day in words, no badge); on a `documents` block
`upload: true` (an outlined button beside the heading that adds a document through the case
screen's route); on a `detail` block a `label` (a heading over the facts) and `timeline: false`
(the card draws no history of its own); on a `citizenCase` block `display: actions` (the closed
window sentence as a notice in the ok tone, no status block, no documents section; the fields,
save and withdraw stay); on a page `record` `heading: record` (the record's name is the page's
h1, the page label and the record's reference its eyebrow) and `under: cases` (the breadcrumb
passes through Mijn zaken). A block or page that declares none of these MUST render as before.

#### Scenario: The keys survive normalisation and nothing else does
@e2e exclude Static: tests/Unit/Contribution/BoardKeysTest.php and tests/zuiddrecht-resident-boards.spec.mjs
- GIVEN a contribution whose blocks declare the keys above, some well formed and some not
- WHEN the contribution is normalised
- THEN each well formed key MUST be on its block or page
- AND a malformed one (an unknown display, a tone outside the two, a non-boolean flag, a non-string turn value) MUST be dropped

#### Scenario: A compact case card reads the resident's turn
@e2e exclude Static: tests/zuiddrecht-resident-boards.spec.mjs renders the card
- GIVEN a `cases` block with `display: compact` and `yourTurn: ['applicant']` on a collection with `turnField: portalTurn` and the value labelled "Wacht op u"
- WHEN a row with `portalTurn: applicant` is rendered
- THEN the tag MUST read "Wacht op u" in the warning tone
- AND a row at another turn MUST carry its status in the info tone

#### Scenario: Every moved control keeps a route
@e2e exclude Static: tests/zuiddrecht-resident-boards.spec.mjs
- GIVEN the Zuiddrecht pages as dossiq declares them with the keys above
- WHEN the overview and the case page render
- THEN Bezwaar maken, Klacht indienen, Mijn wijziging opslaan and Aanvraag intrekken MUST be on the case page
- AND the documents block MUST offer Document toevoegen

### Requirement: A run of tiles may stand under a heading and a line

A `cta` block that opens a page or a route MAY declare `groupHeading` (at most 120 characters) and
`groupLead` (at most 240, kept only with a heading). Such a tile MUST start a new run of tiles, and the
run MUST render as a section named by that heading, with the line under it, above its tiles. A run
whose first tile declares no heading MUST render as the bare tile list it was.

#### Scenario: "Wat kan ik regelen" on Mijn overzicht
@e2e exclude Rendered in node: tests/tiles-heading.spec.mjs; normalised in PHPUnit CtaBlockNormaliserTest
- GIVEN a resident overview whose first start tile declares `groupHeading: "Wat kan ik regelen"` and `groupLead: "Dit kunt u meteen online regelen."`
- WHEN Sanne opens Mijn overzicht
- THEN "Wat kan ik regelen" is a heading with "Dit kunt u meteen online regelen." under it, and the start tiles stand under it

### Requirement: A tile under a heading may draw an icon before its label

A `cta` block that opens a page or a route MAY declare `icon`, a named icon of the site's task-tile
family, or `iconPath`, its own SVG path data on a 24 by 24 grid of at most 400 characters. In a run
under a heading the tile MUST draw that icon before its label, in a round ground of the light
primary colour, and the chevron after the label. `iconPath` MUST win over `icon` and MUST be drawn
filled; a named icon MUST be drawn as a line. A name outside the family, or a path that is not path
data, MUST draw no icon and leave the tile as it is.

#### Scenario: "Melding doen" with its pin
@e2e exclude Rendered in node: tests/tiles-heading.spec.mjs; normalised in PHPUnit CtaBlockNormaliserTest::testATileKeepsAWellFormedIcon
- GIVEN a start tile under "Wat kan ik regelen" declaring the pin as `iconPath`
- WHEN Sanne opens Mijn overzicht
- THEN the tile reads the pin in a light round ground, "Melding doen" as a link, and a chevron at its end, as board MyOverview draws it

#### Scenario: A path that is not path data
@e2e exclude normalised in PHPUnit CtaBlockNormaliserTest::testATileKeepsAWellFormedIcon
- GIVEN a tile whose `iconPath` holds markup
- WHEN the contribution is normalised
- THEN the path is dropped and the tile draws no icon

### Requirement: An inbox block may list recent changes to the resident's records

An `inbox` block with `display: "recent"` MUST list only the messages that carry a `recordLink` (the
change messages portaliq writes when a record changes, and app messages that name their record), newest
first, each as a mark, the message's subject as a link with the first line of its text under it, and
the day ("vandaag", "gisteren", or the date) at the end. While any listed change is unread, a button
"Alles gezien" beside the heading MUST mark each listed unread change read, as the inbox marks a message.
With no change to list the block MUST say "Er is de laatste tijd niets veranderd aan uw zaken.".

#### Scenario: "Recent" on Mijn overzicht
@e2e exclude Rendered in node: tests/zuiddrecht-resident-boards.spec.mjs; normalised in PHPUnit BoardKeysTest
- GIVEN Sanne's change messages "Nieuw document bij zaak 2026-0082" (unread) and "Status gewijzigd bij zaak 2026-0061", and an ordinary message without a record
- WHEN the overview renders an inbox block with `display: recent` and label "Recent"
- THEN the two changes are listed with their first lines and days, the ordinary message is not, and "Alles gezien" marks the unread one read

### Requirement: Every other portal renders unchanged
The blocks, pages and menu of a portal that declares none of the board keys MUST render the
markup they rendered before the keys existed: the Den Haag folder card, action rows with badges,
the site's own menu groups with icons, folder cards on Mijn zaken, the page label as h1.

#### Scenario: The school blocks keep their markup
@e2e exclude Static: tests/zuiddrecht-resident-boards.spec.mjs renders each block without the keys
- GIVEN a `cases`, `tasks`, `inbox`, `documents`, `detail` and `citizenCase` block without the keys
- WHEN each is rendered
- THEN none MUST carry a compact, row, list, tone or actions class
- AND the case card MUST still be a Den Haag case card with its step line above the bar
