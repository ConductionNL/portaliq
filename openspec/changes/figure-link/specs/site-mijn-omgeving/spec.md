# site-mijn-omgeving: delta for figure-link

## ADDED Requirements

### Requirement: A key figure may open the page it summarises

A figure of a figures overview block MAY declare `href`, a path in the site. A figure with a link SHALL be drawn as one link whose accessible name starts with the figure's label, stretched over the whole card, with a visible focus indicator. A plain click SHALL stay in the site. A figure without `href` SHALL be drawn as before. An `href` that is not a path in the site (a scheme, another host, `//host`, whitespace, a backslash, more than 200 characters) SHALL be left out when the overview is stored, and the figure SHALL stay.

#### Scenario: A figure with a link opens its page

- GIVEN mijn-conduction's Tickets figure names a link to the tickets page
- WHEN Fatima opens `/mijn` and activates the Tickets figure
- THEN she is on her tickets page
- AND a screen reader announces the figure as one link whose name starts with its label "Tickets"

#### Scenario: A figure without a link stays plain text

- GIVEN a figure that names no link
- WHEN the overview shows it
- THEN the card is not a link and reads as before

#### Scenario: A link that leaves the site or is not a path is dropped

- GIVEN a figure whose link is `javascript:alert(1)` or `https://elsewhere.example`
- WHEN the portal's overview is stored
- THEN the figure keeps no link

#### Scenario: Both client portals link their figures as the boards do

- GIVEN the boards conduction/PtHome and commonground/PtStart draw every key figure as a link to its detail page
- WHEN the two example sites are installed
- THEN each of their figures links to the page that holds its rows (environment, tickets, invoices, maintenance)
