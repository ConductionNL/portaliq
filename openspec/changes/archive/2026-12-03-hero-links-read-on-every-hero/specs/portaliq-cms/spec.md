## ADDED Requirements

### Requirement: The hero's popular links read on the band the set draws (REQ-HLR-001)

When the portal's set, and every set it extends, declares no `--nldesign-hero-background-color`,
the hero band is the primary colour, and the plain hero's popular label and links SHALL take
the hero's own type colour (`--nldesign-hero-body-color`). When the set declares a hero ground,
they SHALL keep the set's muted ink and primary link colour.

#### Scenario: A municipal portal restyled to a set with a primary hero
- **GIVEN** portal `zuiddrecht` wearing `rijkshuisstijl`, which declares no hero ground
- **WHEN** a visitor opens the home page
- **THEN** "Veel gezocht:" and its links are drawn in the hero's type colour on the blue band

#### Scenario: A set with a light hero of its own
- **GIVEN** portal `zuiddrecht` on its own set `zuiddrecht`, which declares a light hero ground
- **THEN** the label stays muted ink and the links the primary colour
