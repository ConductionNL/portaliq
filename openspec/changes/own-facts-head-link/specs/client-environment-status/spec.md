## ADDED Requirements

### Requirement: The facts block may carry a link beside its heading
The facts widget SHALL accept a `link` of `{label, labels?, href}`, href a path in the site, and draw it
beside the heading, opening inside the site. A link without a label or with an address outside the site
SHALL not be drawn, and without a link the heading SHALL stand alone as before.

#### Scenario: Mijn commonground.nu links its contract card to the contract page
- GIVEN mijn-commonground's "Contract en facturen" with the link "Bekijken" to `/mijn/pipelinq/contracts`
- WHEN Sanne opens the overview at `/mijn` signed in
- THEN "Bekijken" stands beside "Contract en facturen" and opens the contract page
