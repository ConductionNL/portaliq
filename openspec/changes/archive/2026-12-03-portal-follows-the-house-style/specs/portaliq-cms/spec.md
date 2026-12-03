## ADDED Requirements

### Requirement: A portal follows the instance's house style (REQ-PHS-001)

The site SHALL render a portal with the theme app's active set (its app config `token_set`) when
the portal names no `theme`, or when Portaliq's app config `theme_follows_house_style` is `1`.
Otherwise the portal's own `theme` SHALL win. The stock set `nextcloud`, an empty value and a set
that does not resolve SHALL NOT count as a house style. When the house style replaces a set the
portal named, the portal's own `tokens`, `logo` and `favicon` SHALL NOT be applied. The stored
portal SHALL NOT be changed, and the choice SHALL be read per request.

#### Scenario: The instance asks every portal to follow
- **GIVEN** portal `mijn-kvk` with `theme` `kvk` and its own logo
- **AND** `thematiq token_set` is `rijkshuisstijl` and `portaliq theme_follows_house_style` is `1`
- **WHEN** a visitor opens the portal
- **THEN** the page links `css/tokens/rijkshuisstijl.css` and the rijkshuisstijl logo
- **AND** `/api/content/site` answers `theme` `rijkshuisstijl`

#### Scenario: A portal keeps its own set without the switch
- **GIVEN** the same portal and `theme_follows_house_style` unset
- **THEN** the page links `css/tokens/kvk.css` and the portal's own logo

#### Scenario: A portal without a set
- **GIVEN** a portal without `theme` and `thematiq token_set` `zuiddrecht`
- **THEN** the page links `css/tokens/zuiddrecht.css`

#### Scenario: No house style
- **GIVEN** `thematiq token_set` `nextcloud`
- **THEN** every portal renders as it did
