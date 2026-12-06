## ADDED Requirements

### Requirement: The header menu bar may run edge to edge
A portal with the designed header SHALL read the optional tokens `--nldesign-website-nav-padding-inline`,
`--nldesign-website-nav-bar-bleed` and `--nldesign-website-nav-bar-min-width`. A token that is not set
SHALL leave the menu as it was.

#### Scenario: Mijn KVK draws one menu bar the width of the screen
- GIVEN the kvk token set with item room 16px, bleed `max(0px, calc((100vw - 1212px) / 2))` and min width
  `calc(100% + 2 * bleed)`
- WHEN Fenna opens the overview at `/mijn` on a 1440 px screen
- THEN the menu bar runs from x 0 to x 1440, "Overzicht" starts at x 114 and the items stand 32 px apart

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the three tokens
- WHEN a resident opens a page of the portal
- THEN the menu is as wide as its items, with 14 px room on each side of an item, as before
