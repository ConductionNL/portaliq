## ADDED Requirements

### Requirement: The apps block may draw as a card with the environment line

The apps block (`nlOwnApps`) MAY take `display: card`. It SHALL then draw a
heading, under it the `lede` filled from the visitor's environment row (a
part whose field is empty left out with its separator), beside it the `link`
when it is a path in the site, and per app a mark, its name, its use, its
installed version and its state. Without apps the card SHALL keep its frame
and heading and say its `empty` sentence in the page language. The mark's
shape SHALL come from the set's tokens; without them it is no hexagon.

#### Scenario: Board conduction/PtHome

- **GIVEN** mijn-conduction's overview with the apps card on stackiq `clientEnvironments`
- **WHEN** the client's environment is zuiddrecht.conduction.cloud on Nextcloud 31.0.4 with 212 users and five apps
- **THEN** the card reads "Je omgeving", "zuiddrecht.conduction.cloud · Nextcloud 31.0.4 · 212 gebruikers" and "Alles over je omgeving", and lists the five apps with their versions

#### Scenario: No environment yet

- **GIVEN** the same card
- **WHEN** the client has no environment rows
- **THEN** the card keeps its heading and says "Je omgeving staat hier zodra we die voor je hebben ingericht."
