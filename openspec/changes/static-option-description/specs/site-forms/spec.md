## ADDED Requirements

### Requirement: A static choice may carry a second line
An option of a `static` options provider MAY declare a `description`. The portal SHALL keep it when it is a
non-empty string, trimmed, and SHALL show it as the second line of that option's choice card. Any other
`description` SHALL be left out and the option kept.

#### Scenario: A kind of ticket reads with its line
@e2e exclude covered by ActionOptionsNormaliserProvidersTest::testAStaticOptionKeepsItsDescription (phpunit): a string description is kept trimmed; a blank or non-string one is left out
- GIVEN a static provider whose options are "Bug melden" with the description "Iets werkt anders dan het hoort.", "Vraag stellen" with a blank description and "Storing melden" with a list as description
- WHEN the portal shapes the action
- THEN "Bug melden" keeps its description, and the other two keep their value and label without one
