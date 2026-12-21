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
