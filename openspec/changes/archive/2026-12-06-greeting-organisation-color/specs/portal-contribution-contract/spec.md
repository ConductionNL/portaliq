## ADDED Requirements

### Requirement: The organisation button's label may take the set's colour
The greeting's organisation button MUST read `--nldesign-website-account-greeting-organisation-color` for its label, falling back to the inherited colour.

#### Scenario: The kvk set
- GIVEN the kvk set with the colour #343434
- WHEN Fenna opens /mijn
- THEN "Organisatie: Bakkerij De Gouden Korst, eigenaar" is #343434

#### Scenario: A set without the token
- GIVEN the zuiddrecht set
- WHEN a resident opens their own area
- THEN the button's label keeps the inherited colour
