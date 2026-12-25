## ADDED Requirements

### Requirement: A page head may name how many items a list of the visitor's own row holds

A page head row MAY carry `sizes`: up to three rules, each naming a list
`field` of the collection's first own row and a placeholder `as`. The site
SHALL fill the placeholder with the number of items in that list, written as a
word from one to twelve in the page language when the rule says `spelled`, and
as digits otherwise. The site SHALL leave the placeholder unset when the list is
empty or missing, so a template alternative naming it does not fill.

#### Scenario: The environment's apps counted in the lede
- **GIVEN** mijn-conduction's environment head counts `apps` of stackiq `clientEnvironments` as `appCount`, spelled
- **AND** the client's environment lists seven apps and runs Nextcloud 31.0.4
- **WHEN** the client opens the environment page in Dutch
- **THEN** the lede starts "Nextcloud 31.0.4 met zeven apps van Conduction."

#### Scenario: An environment without apps
- **GIVEN** the same head
- **AND** the client's environment lists no apps
- **WHEN** the client opens the environment page
- **THEN** the lede reads "Nextcloud 31.0.4 met de apps van Conduction." and names no number
