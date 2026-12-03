## ADDED Requirements

### Requirement: Portaliq ships a customer portal example site for the business example (REQ-EXS-MZ-001)

Portaliq SHALL ship the example site `mijn-zuidwaard`: a published portal `mijn-zuidwaard` of
organisation `zuidwaard` with theme `zuidwaard`, open to visitors (`public`), with the main menu,
footer and start page of the boards zuidwaard/PtHeader, PtFooter and PtStart, and every page the
menus and the start page link to. Every page SHALL say or link to the statement that the company
is fictional, and every name, number and address in it SHALL be fictional.

#### Scenario: Installing the site
- **WHEN** an administrator runs `occ portaliq:example-site:install mijn-zuidwaard`
- **THEN** the portal `mijn-zuidwaard`, its three menus and its 17 pages exist, and the list of installable sites names `mijn-zuidwaard`

#### Scenario: A visitor opens the start page
- **GIVEN** the site is installed
- **WHEN** a visitor opens `/index.php/apps/portaliq/site?portal=mijn-zuidwaard`
- **THEN** the page shows "Mijn Zuidwaard", the sign-in card with the note that the demo signs in as Wilma Brands, and the footer's example statement

### Requirement: The business example's client signs in with one click (REQ-EXS-MZ-002)

Portaliq's fragment of the zuidwaard example set SHALL give the cast's client Wilma Brands a portal
account on `mijn-zuidwaard`, an example-resident card, and the `nextcloud` way in on that portal.

#### Scenario: The demo signs Wilma in
- **GIVEN** the site and then the zuidwaard example set are installed, and `example_resident_demo_login` is `yes`
- **WHEN** a visitor opens the sign-in page of `mijn-zuidwaard`
- **THEN** it offers the card "Wilma Brands", and choosing it opens her signed-in overview
