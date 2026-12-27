## ADDED Requirements

### Requirement: A record page may show the tabs of its page head

A pageHeads entry keyed by a record page (`<app>:<page>`) MAY carry `tabs`. The
site MUST draw those tabs under the record page's own head, with the same
markup, current-tab marking and sideways scrolling as the tabs of a list page.
The site MUST NOT take the entry's eyebrow, lede or buttons on a record page:
those stay with the record head. A record page whose entry has no tabs MUST draw
no tab row.

A record page's route never equals a tab's route, so a tab MAY name the pages on
which it is the current one in `currentOn` (an `app:page` key or a section, or a
list of them). The site MUST mark such a tab current there, with `aria-current`.

#### Scenario: Board commonground/PtEnvironment, the environment's own page
- **GIVEN** mijn-commonground's `stackiq:environment` head carries the tabs Apps, Updates and Toegangsgegevens
- **WHEN** Sanne de Vries of Gemeente Noorderwaard opens noorderwaard.commonground.nu from the environment list, in Dutch or in English
- **THEN** the three tabs stand under the environment's head, and Apps is the current one

#### Scenario: A record page without tabs
- **GIVEN** a record page whose pageHeads entry has no `tabs`, or that has no entry
- **THEN** the page draws no tab row, and its head is unchanged

#### Scenario: Phone width
- **GIVEN** the environment page at 390 px
- **THEN** the tab row scrolls sideways and nothing overflows the screen
