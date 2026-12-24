# Inbox empty state

## Why

Board conduction/PtMessagesEmpty draws the inbox of a client who has no
messages yet: a card with a hex mark, "Je hebt nog geen berichten", a line on
what will show here (a ticket keeps its own conversation) and the page's call
to action. The portal shows only the plain line "No messages.".

## What changes

- A portal's `inboxSplit` MAY carry `empty`: `title` (the sentence), `lede`
  (the line under it), `iconPath` (an SVG path for the mark), `actions` (at
  most two buttons, the same shape as `greetingActions`: label, in-site route,
  labels per language, primary), with `titles` and `ledes` per language.
- `PortalInboxEmptyState` holds it to that shape (`PortalInboxSplitLayout`
  carries it); `InboxEmptyState.vue` draws it while the inbox holds no
  message, else the plain line stays.
- mijn-conduction words its empty inbox, with "Naar je tickets".
- The board's primary "Stuur je eerste bericht" opens mijn-conduction's
  `/bericht` page: the message goes through pipelinq `createRequest` (filed
  under Support) and becomes a ticket, which keeps its own conversation.
- Register 0.239.0, portal 0.122.0 (`inboxSplit.empty`).

## Not in this change

- The side card "Wie leest je bericht" (the people block beside the inbox)
  and the Dark and Phone twins' own rules.
