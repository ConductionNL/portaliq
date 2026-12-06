## ADDED Requirements

### Requirement: A header menu item may take a fixed box, a gap and a shadow mark
A portal with the designed header SHALL read the optional tokens `--nldesign-website-nav-gap`,
`--nldesign-website-nav-item-height`, `--nldesign-website-nav-item-display`,
`--nldesign-website-nav-current-bar-size` and `--nldesign-website-nav-current-shadow`. A token that is not
set SHALL leave the menu as it was.

#### Scenario: Mijn KVK draws its menu items as the board does
- GIVEN the kvk token set with gap 4px, item height 52px, display flex, bar 0px and shadow
  `inset 0 -4px 0 #aa418c`
- WHEN Fenna opens the overview at `/mijn` on a 1440 px screen
- THEN each menu item is 52 px high with its label centred, the items stand 4 px apart and "Overzicht"
  is marked by a 4 px purple inset shadow and no separate bar

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the five tokens
- WHEN a resident opens a page of the portal
- THEN the menu items keep their padding, gap and 4 px bar, and a set with the in-line bar keeps it
