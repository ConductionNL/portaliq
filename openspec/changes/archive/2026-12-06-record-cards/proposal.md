# Proposal: a record page may draw its head and blocks as cards

## Why
Board `kvk-PtStatus` (Mijn KVK, the case status page) draws the case as cards on the grey account ground: a head
card (status badge and case number, title, intro, buttons under it), then "Zo is het gegaan", "Dit kun je nu doen",
"Wat KVK heeft vastgelegd" and "Documenten" as cards in a main column beside aside cards (Termijn, Behandeld door).
Live, mijn-kvk drew dossiq's case page as the Zuiddrecht portal does: "Uw zaak", "Waar staat uw aanvraag?", a tall
beige attention panel with only the task links, the history and the answer forms, no cards (13 high in compdiff,
reports/kvk/20261206-1657).

The page is dossiq's generic citizen case contribution, shared with every portal. Ruben (6 Dec): per-portal options
whose default is today's page.

## What changes
- `--nldesign-website-record-cards: on` (a style query, opt-in per set): on a record page with a titled record
  head, the head and every block of the top, main and aside parts are cards on the account panel tokens (background,
  border, radius, padding), 20px apart; the head stacks its titles over its buttons with 28px padding. An empty block
  takes no room.
- mijn-kvk configures its case page with options portaliq already has:
  - `texts` (the je form): "Uw zaak", "Waar staat uw aanvraag?", "We still need documents from you..." and "Your reply";
  - `recordHeads` for dossiq `mijnZaken`: status badge, "Zaaknummer {identifier}", an intro, "Vraag stellen";
  - `blockLayout` for page `mijnZaken`: the steps "Zo is het gegaan" (list), the tasks "Dit kun je nu doen", the
    detail "Wat KVK heeft vastgelegd", "Documenten", the write button "Vraag stellen", all in `main`; the empty
    outcome panel, the history and the case screen (answer forms, closed-window notice) hidden;
  - `blockNotes` in the aside: "Termijn" (term bar from the record) and "Behandeld door".

## Impact
Opt-in. A set without the token draws every record page as before; only mijn-kvk.json changes, so Zuiddrecht and
every other portal keep their case page byte for byte. thematiq's kvk set opts in (thematiq feat/kvk-record-cards).
