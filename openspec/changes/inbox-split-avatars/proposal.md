# A split inbox may show the sender's initials before each conversation

## Why

Board conduction/PtMessages draws a hexagonal badge with the sender's initials
before every conversation in the list, so a client sees at a glance who wrote.
The split inbox listed the subject and a grey line only
(env-portal-match-1220, PtMessages gap "hex initials avatars").

## What changes

- A portal's `inboxSplit` may set `itemAvatar` to `round` or `hex`; any other
  value draws nothing.
- With it, each listed conversation starts with a badge in the portal's
  primary colour holding the sender's initials (first letter of the first and
  the last word). The badge is decorative (`aria-hidden`); the row's words
  still name the sender. The open conversation shows the same badge beside
  its text, and a read conversation's badge in the list is pale. A conversation without a sender draws no badge.
- The hexagon is the Conduction motif, so it is a per-portal choice:
  mijn-conduction sets `hex`; other portals keep no badge or pick `round`.

## Impact

Generic: any portal with a split inbox. Without the option nothing changes.
No new API; the sender is already in each message.
