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
@e2e exclude covered in part by tests/record-page-head-tabs.spec.mjs 'the environment page of mijn-commonground carries Apps, Updates and Toegangsgegevens, Apps current' and 'a tab is current where its currentOn names the page, one name or a list' (node --test, run by check:specs): the Dutch and English tab rows of stackiq:environment with Apps current. Not covered: a signed-in render of the page; the sandbox stack has no commonground example data (task 2.1 stays open for it).
- **GIVEN** mijn-commonground's `stackiq:environment` head carries the tabs Apps, Updates and Toegangsgegevens
- **WHEN** Sanne de Vries of Gemeente Noorderwaard opens noorderwaard.commonground.nu from the environment list, in Dutch or in English
- **THEN** the three tabs stand under the environment's head, and Apps is the current one

#### Scenario: A record page without tabs
@e2e exclude covered in part by tests/record-page-head-tabs.spec.mjs 'a record page without tabs draws no tab row' (node --test): no pageHeads entry, or one without tabs, gives no tabs, and the row is drawn only when there are tabs. Not covered: a rendered record page without a tab row.
- **GIVEN** a record page whose pageHeads entry has no `tabs`, or that has no entry
- **THEN** the page draws no tab row, and its head is unchanged

#### Scenario: Phone width
@e2e exclude covered in part by tests/record-page-head-tabs.spec.mjs 'the tab row takes its own line and scrolls with the list tabs styles' (node --test): the row reuses the list tabs' markup, which scrolls sideways. Not covered: a 390 px render showing nothing overflows; the sandbox stack has no commonground example data (task 2.1 stays open for it).
- **GIVEN** the environment page at 390 px
- **THEN** the tab row scrolls sideways and nothing overflows the screen
