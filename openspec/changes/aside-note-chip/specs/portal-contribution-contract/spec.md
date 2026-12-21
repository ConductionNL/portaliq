## ADDED Requirements

### Requirement: A side-column note may show a chip from the visitor's own row

A block note MAY declare `chip` with `app`, `collection` and `field`, each a plain name. The site MUST read the visitor's own rows of that collection only through the contributions the server answered for the signed-in visitor, and MUST draw the first non-empty text or number of the field (at most 40 characters) as a chip beside the note's title. Without a word, signed out, or with a malformed chip, no chip MUST draw and the note MUST lay out as before.

#### Scenario: SLA Plus beside Je afspraken
- GIVEN mijn-conduction's note "Je afspraken" names `stackiq` / `clientEnvironments` / `supportTier`
- AND the signed-in client's environment has `supportTier` "SLA Plus"
- WHEN the tickets page shows the side column
- THEN "SLA Plus" stands as a chip beside "Je afspraken"

#### Scenario: a malformed chip is dropped
- GIVEN a note whose chip names the field `a.b`
- WHEN the portal is projected
- THEN the note carries no chip
