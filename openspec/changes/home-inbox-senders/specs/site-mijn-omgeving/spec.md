## ADDED Requirements

### Requirement: The overview inbox may list its messages by sender

A declared overview `inbox` block MAY take `display: "senders"`. It SHALL then
draw each message as one link to it: the sender's initials in a mark, the
sender and the day the message came in, the subject, and the first line of the
text without markup. An unread message SHALL read in bold and say "Nieuw" to
screen readers; "Alle berichten" SHALL stand beside the heading. The mark's
shape, size and colours SHALL come from the portal's
`--nldesign-website-inbox-sender-*` tokens, a round mark in the primary colour
(pale once read) without them. Any other display than `list` or `senders` SHALL
be dropped from an inbox block. Board conduction/PtHome "Berichten" places it in
the overview aside.

#### Scenario: the client reads who wrote what on the overview

- **GIVEN** a contact of a Conduction client with an unread message from Noor de Vries today and a read one from Fenna Smit on 9 December
- **WHEN** they open `/mijn` on mijn-conduction
- **THEN** "Berichten" lists NV in a cobalt hexagon with "Noor de Vries", "Vandaag", the subject in bold and the first line of the text, then FS in a light hexagon with the subject in regular weight, and "Alle berichten" beside the heading
- @e2e exclude covered by tests/home-inbox-senders.spec.mjs 'display senders draws a row per message by its sender, unread first in weight' (node)

#### Scenario: an unknown display is dropped

- **GIVEN** a portal overview with an inbox block whose display is `cards`
- **WHEN** the portal is saved
- **THEN** the block keeps no display and draws its action rows
- @e2e exclude covered by tests/Unit/Service/Cms/PortalOverviewTest.php testInboxKeepsAKnownDisplay (PHPUnit)

### Requirement: An overview collection may link to its page beside its heading

A declared overview `collection` block MAY carry `headLink`: `label`, the `page`
id it opens and, for another app's page, `app`. The portal SHALL keep it only
when the label is set (at most 120 characters) and page and app are plain ids.
A table SHALL then draw the label, in the page language, as a link beside its
heading, and only when the visitor is offered that page; a plain click SHALL
stay in the site. Board conduction/PtHome draws "Alle tickets" beside "Open
tickets".

#### Scenario: the client opens all tickets from the overview

- **GIVEN** mijn-conduction's overview "Open tickets" with `headLink` "Alle tickets" to `organisationRequests`
- **WHEN** a contact who is offered the tickets page opens `/mijn`
- **THEN** "Alle tickets" stands beside "Open tickets" and opens the tickets page
- @e2e exclude covered by tests/home-inbox-senders.spec.mjs 'a table links to its page beside its heading only when the visitor is offered it' (node)

#### Scenario: a malformed head link is dropped

- **GIVEN** an overview collection block whose `headLink` page is `../evil` or whose label is empty
- **WHEN** the portal is saved
- **THEN** the block keeps no head link
- @e2e exclude covered by tests/Unit/Service/Cms/PortalOverviewTest.php testCollectionKeepsAWellFormedHeadLink (PHPUnit)
