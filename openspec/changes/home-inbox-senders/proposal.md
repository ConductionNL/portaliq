# Home inbox by sender

## Why

Board conduction/PtHome draws "Berichten" in the aside of the overview as a
card of the newest three messages: the sender's initials in a hexagon (cobalt
while unread, the light tint once read), the sender in bold with the day in
mono at the end, the subject, and the first line of the text cut off with an
ellipsis. "Alle berichten" stands beside the heading; the whole row opens the
message. The overview's `inbox` block took no display, so Mijn Conduction drew
the action rows with a "Nieuw" badge and a link under the list.

## What changes

- A declared overview `inbox` block MAY take `display: "senders"` (and `list`,
  which the block already drew for contributions). `PortalOverview` keeps those
  two and drops any other display.
- `InboxBlock` draws `senders` as one link per message: the initials
  (`senderInitials`: the first letter of the first and the last word of the
  sender line), the sender and the day, the subject and the first line of the
  text. An unread row is bold and says "Nieuw" to screen readers; "Alle
  berichten" stands beside the heading.
- The mark, the rule between rows, the sizes and the day's type come from
  `--nldesign-website-inbox-sender-*` tokens; without them it is a round mark in
  the primary colour, pale once read.
- mijn-conduction: the overview inbox takes `display: senders`, `limit: 3` and
  sets the tokens to the board's measures (hexagon, Conduction only).

- A declared overview `collection` block MAY carry `headLink` (`label`, `page`,
  `app?`; `Contribution\HeadLink`, shared with the rows display, keeps it when well formed). A table draws it
  beside its heading when the visitor is offered that page: mijn-conduction
  "Alle tickets" beside "Open tickets" (board conduction/PtHome).

## Portal-level fields on an installed portal

`portal.overview` (the inbox block gains `display` and `limit`, Open tickets gains `headLink`), `portal.texts.en` ("Alle tickets") and
`portal.tokens` (19 new `--nldesign-website-inbox-sender-*` entries). A site
reload does not apply portal-level fields; the laptop PUTs both until
portal-reload-settings-1220 lands.

## Not in this change

The board writes an older day short ("9 dec"); the block writes the day as the
plain list does ("9 december"). The messages themselves need the clientRef /
clientId fix (pipelinq `myMessages`) to show on Mijn Conduction at all.
