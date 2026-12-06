## ADDED Requirements

### Requirement: A resident downloads everything the portal shows them as one zip, by a link in their e-mail

The portal SHALL offer a signed-in resident one export of every collection in their own aggregate,
except collections the app declares `anonymous`, each read through the same passes as the screen
that lists it, so the file holds nothing the screens do not. The export MUST be a zip with one JSON
file per collection and an `index.json` naming each file's app, collection, title and row count. It
MUST be stored under a random token for at most 7 days and mailed as a link to the site carrying
`#download=<token>` to the account's e-mail address; the request answers without the token. A
second request by the same resident within an hour MUST be refused with 429. The download MUST
answer the zip once, and only to a session of the resident who asked; an unknown, expired, used or
foreign token MUST be one 404.

A `detailsCards` row MAY carry `action: "exportAll"`; such a row asks for the export and then says
the link is on its way, and while one is shown My details SHALL offer "Alles downloaden" beside its
heading that does the same. The site MUST keep `#download=<token>` through a sign-in, open My
details and save the zip.

#### Scenario: board zuidwaard/PtAccount, Download alles wat we over je hebben
- **GIVEN** Mijn Zuidwaard declares the row "Download alles wat we over je hebben" with `action: "exportAll"`
- **WHEN** Wilma presses it, or "Alles downloaden"
- **THEN** the row says the link is on its way and she gets a mail with a link to Mijn Zuidwaard
- **AND** opening that link signed in saves one zip with a JSON file for each of her collections and `index.json`

#### Scenario: the link works once and only for her
- **GIVEN** Wilma's export link
- **WHEN** she opens it a second time, or another resident opens it
- **THEN** nothing is downloaded and the page says the link no longer works
