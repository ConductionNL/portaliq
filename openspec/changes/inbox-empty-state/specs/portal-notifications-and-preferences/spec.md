## ADDED Requirements

### Requirement: A portal may word what an empty inbox shows

A portal's `inboxSplit` MAY carry `empty` with a sentence (`title`), a line
under it (`lede`), a mark (`iconPath`, an SVG path) and at most two buttons
(`actions`, each a label and an in-site route), each text optionally per
language. While the inbox holds no message the portal SHALL show that card in
the page language instead of its plain "No messages." line; without a
sentence the plain line SHALL stay. A button whose route is not an in-site
path and a mark that is not an SVG path SHALL be left out.

#### Scenario: A client with no messages yet

- GIVEN mijn-conduction words its empty inbox "Je hebt nog geen berichten" with "Naar je tickets"
- WHEN a signed-in client with no messages opens Berichten
- THEN the inbox shows the mark, the sentence, the line under it and the button to their tickets

#### Scenario: A portal that words nothing

- GIVEN a portal without `inboxSplit.empty`
- WHEN a resident with no messages opens the inbox
- THEN the inbox shows its plain "No messages." line

### Requirement: The empty inbox may place a live widget beside it

A portal's `inboxSplit.empty` MAY carry `aside`, a public live site widget
(`widgetKey` and its plain `props`) the empty inbox SHALL draw beside its card
on a wide screen and under it on a narrow one, such as the people who read a
client's message. A key that is not a public site widget SHALL draw nothing.

#### Scenario: A client sees who reads their first message

- GIVEN mijn-conduction places nlOwnPeople "Wie leest je bericht" beside its empty inbox
- WHEN a signed-in client with no messages opens Berichten
- THEN the people of their organisation's team stand beside the empty inbox card

#### Scenario: A key that is no public widget

- GIVEN a portal whose `inboxSplit.empty.aside` names a key that is not a public site widget
- WHEN a resident with no messages opens the inbox
- THEN the empty inbox card stands alone
