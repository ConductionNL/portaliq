## ADDED Requirements

### Requirement: Portaliq ships a citizen portal example site for the ministry example (REQ-EXS-MO-001)

Portaliq SHALL ship the example site `mijnoverheid-voorbeeld`: a published portal
`mijnoverheid-voorbeeld` of organisation `voorbeeldzaken` with theme `rijkshuisstijl`, open to
visitors (`public`) and offering the `digid` way in, and a start page `/` with the start board's
copy (the notice, "MijnOverheid (voorbeeld)", two promises, a DigiD sign-in card with a demo note,
the columns Berichtenbox, Lopende zaken and Uw gegevens, the connected organisations and contact).
Every page SHALL say or link to the statement that the site is an example and no website of the
Rijksoverheid, and every name, number and organisation in it SHALL be fictional.

#### Scenario: Installing the site
- **WHEN** an administrator runs `occ portaliq:example-site:install mijnoverheid-voorbeeld`
- **THEN** the portal `mijnoverheid-voorbeeld`, its start page and its six linked pages exist, and the list of installable sites names `mijnoverheid-voorbeeld`

#### Scenario: A visitor opens the start page
- **GIVEN** the site is installed
- **WHEN** a visitor opens `/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld`
- **THEN** the page shows "MijnOverheid (voorbeeld)", the button "Inloggen met DigiD" with the note that no real DigiD is used, and the footer's example statement
