# example-site: Mijn Lindenmark

## ADDED Requirements

### Requirement: PortalIQ ships a citizen portal example site for La Frankendesk (REQ-EXS-ML-001)

PortalIQ MUST ship an example site `mijn-lindenmark` whose portal is Mijn Lindenmark in the
`frankendesk` set, open to visitors, with a start page after board frankendesk/PtStart and the
pages its footer and start page link to, in nl and en. Every page MUST say or link to the
statement that the Republic of Lindenmark and its ministry are fictional.

#### Scenario: an administrator installs the site

- GIVEN portaliq is enabled
- WHEN the administrator runs `occ portaliq:example-site:install mijn-lindenmark`
- THEN the portal `mijn-lindenmark` exists with its menus and pages
- AND a visitor of `/` sees "Wat heeft u nodig?", the sign-in card and six service cards

#### Scenario: a signed-in resident's overview follows board PtOverview

- GIVEN the site and the frankendesk example set are installed and the example resident signs in
- WHEN she opens Mijn Lindenmark's overview
- THEN it greets her with a 'Nieuwe aanvraag' action to the services
- AND lists, in this order, 'Vraagt uw actie', 'Mijn zaken' (each case with its number and the day it was submitted) and 'Nieuwe berichten' (each message with its team, case number and day)
- AND shows neither the start tiles nor the list of recent changes

### Requirement: a link in a link list may carry facts (REQ-EXS-ML-002)

A link in `nlLinkList` MAY carry `facts`, a list of short lines (at most four) shown under its
description. Empty lines and values that are no text MUST be left out.

#### Scenario: a service card shows cost, time and turnaround

- GIVEN a card link with facts `Gratis`, `5 minuten`, `Verwerkt in 1 werkdag`
- WHEN the start page renders
- THEN the card shows the three facts under its description

### Requirement: the sign-in card may stand beside the hero, and a portal may set the theme layer's knobs (REQ-EXS-ML-003)

A hero's `aside` MAY be `nlSignIn`, and it MUST then list the portal's ways in as the same card
does on the page. A portal's `tokens` MAY set the `--thematiq-*` family; other families than
the listed ones stay dropped.

#### Scenario: the start page of Mijn Lindenmark

- GIVEN the site is installed
- WHEN a visitor opens `/`
- THEN the sign-in card with the European digital identity and the account stands beside the search
- AND the hero band is white, as board frankendesk/PtStart draws it
