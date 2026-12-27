## ADDED Requirements

### Requirement: A page head tab shows the count its menu entry shows

When the resident menu shows a count beside a page (a `badges` entry of the portal, or another count
the menu draws), a head tab whose `route` is that page's link MUST show the same count after its
words, with the same read-out label. A tab whose page carries no count in the menu MUST draw none.
The count's look MUST come from `--nldesign-website-head-tab-count-*` tokens.

#### Scenario: Board commonground/PtEnvironment, Updates 1
- **GIVEN** Mijn commonground.nu counts the client's maintenance windows with status `planned` beside "Updates" in the menu
- **AND** the client has one planned window
- **WHEN** they open Omgeving en apps
- **THEN** the tab "Updates" shows 1, in the board's yellow diamond
- **AND** the tabs "Apps" and "Toegangsgegevens" show no count

#### Scenario: No count in the menu, none on the tab
- **GIVEN** the client has no planned maintenance window
- **WHEN** they open Omgeving en apps
- **THEN** the tab "Updates" shows its words only
