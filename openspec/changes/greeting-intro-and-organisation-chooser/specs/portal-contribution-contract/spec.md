## ADDED Requirements

### Requirement: A portal may set values in the greeting line in bold
A portal MAY list placeholder names in `greetingLineStrong`. The greeting line then sets the values of those placeholders in bold. Without the key the line is plain, as before.

#### Scenario: Mijn KVK sets the company name in bold
- GIVEN portal mijn-kvk with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}." and `greetingLineStrong` ["organisationName"]
- WHEN Fenna of Bakkerij De Gouden Korst opens /mijn
- THEN the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736."
- AND only "Bakkerij De Gouden Korst" is bold

#### Scenario: A portal without the key keeps a plain line
- GIVEN a portal with a greeting line and no `greetingLineStrong`
- WHEN its resident opens /mijn
- THEN the line has no bold part

### Requirement: A portal may name the organisation under the greeting
A portal MAY set `greetingOrganisation` with a label, optional labels per language and an in-site route. The overview then shows a button under the greeting line with that label, filled from the session like the line, which opens the route. A label with a missing value, or a route outside the site, shows no button.

#### Scenario: Mijn KVK names Fenna's company
- GIVEN portal mijn-kvk with `greetingOrganisation` label "Organisatie: {organisationName}, eigenaar" and route "/mijn/details"
- WHEN Fenna opens /mijn
- THEN a button "Organisatie: Bakkerij De Gouden Korst, eigenaar" stands under the line
- AND choosing it opens /mijn/details

#### Scenario: Without the key nothing is added
- GIVEN a portal without `greetingOrganisation`
- WHEN its resident opens /mijn
- THEN the greeting shows no organisation button
