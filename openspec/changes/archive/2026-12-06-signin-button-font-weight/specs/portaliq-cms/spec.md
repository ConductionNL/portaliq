## ADDED Requirements

### Requirement: The outline sign-in card's button takes the set's weight
On a site with a designed header, the button of an outline sign-in card SHALL be set in `--nldesign-website-signin-button-font-weight`, and in 600 when the set does not set it.

#### Scenario: Mijn KVK's start page
- GIVEN the kvk set with `--nldesign-website-signin-button-font-weight: 500`
- WHEN a visitor opens Mijn KVK's start page
- THEN "Inloggen" in the "Mijn KVK" card is set in 500

#### Scenario: A set without the token
- GIVEN a set that does not set `--nldesign-website-signin-button-font-weight`
- WHEN a visitor opens a page with an outline sign-in card
- THEN its button is set in 600, as before
