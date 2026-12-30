## ADDED Requirements

### Requirement: A split inbox may search its conversations

A portal's `inboxSplit` MAY set `search: true` (only a boolean true counts).
With it, the split inbox MUST draw a labelled search field above its tabs, and
the listed conversations MUST be those on the chosen tab whose subject, sender,
record or text holds every word typed, ignoring case and accents. An empty
search MUST keep every conversation of the tab. With a search that matches
nothing the list MUST say so in its own sentence. Without `search` no field is
drawn.

#### Scenario: An empty search keeps every conversation

- **GIVEN** mijn-conduction's inbox with `inboxSplit.search: true` and seven conversations
- **WHEN** the client has typed nothing, or only spaces
- **THEN** all seven conversations are listed, newest first

#### Scenario: A search keeps the conversations that hold every word

- **GIVEN** the same inbox
- **WHEN** the client types "support 0871"
- **THEN** only the conversation from Conduction support about ticket T-2026-0871 is listed
- **AND** typing "zoe" also finds a conversation from "Zoë Smit"
