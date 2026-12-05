# Proposal: an-inbox-shows-a-conversation-once

## Why

Board zuidwaard/PtMessages draws Wilma Brands' messages as conversations: the list shows each
conversation once, by its newest message, and the opened message shows "Eerder in dit gesprek"
with the earlier lines of the same conversation (Kees Rozendaal on 1 December, Wilma herself on
30 November). Portaliq's inbox shows every message as its own row and has no notion of a
conversation, so a staff member's answer and the question it answers stand apart
(pipelinq change client-messages-in-the-customer-portal, T05).

## What changes

- An inbox collection may name a `threadField`: the field of a message that holds the id of the
  message that opened its conversation. The inbox row carries it as `thread`. Generic: any app
  that links its messages into a conversation can declare it; pipelinq declares `parentTicket`.
- The messages page lists a conversation once, by its newest message. The tabs count
  conversations, and every tab names its count, as the unread one already did (board: Alle 6,
  Nieuw 2, Over mijn project 4, Facturen 1); the unread badge still counts every unread message.
- An opened message shows "Earlier in this conversation": the other messages of its conversation,
  newest first, each with sender, date and text.
- A collection without `threadField` reads exactly as before.
