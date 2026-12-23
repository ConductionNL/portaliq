# A split inbox may search its conversations

## Why

Board conduction/PtMessages draws a search field, "Zoek in berichten", above
the filters of the conversation list. The split inbox had the filters but no
search, so a client with many conversations had to scroll to find one
(env-portal-match-1220, PtMessages gap).

## What changes

- A portal's `inboxSplit` may set `search: true` (only a boolean true counts).
- With it, a search field with a magnifier stands above the tabs. The listed
  conversations narrow, as you type, to those whose subject, sender, record or
  text holds every word typed, ignoring case and accents. The tab you are on
  still applies.
- With a search and no match the list says "Geen berichten gevonden met deze
  zoekterm." instead of "Geen berichten.".
- mijn-conduction sets it.

## Impact

Generic: any portal with a split inbox. Without the option nothing changes.
The search runs in the browser over the conversations already loaded; no new
API. The board's "Gearchiveerd" tab, "Archiveer" action and "Nieuw bericht"
head button follow in their own change (they need a stored archive state).
