# A split inbox may head each conversation with its sender and moment

## Why

Board conduction/PtMessages lists every conversation with a first line that
holds the sender on the left and when it came in on the right, the subject
under it. The split inbox put the subject first and the sender and moment in
the grey line below (env-portal-match-1220, PtMessages gap "list row
sender-name first line with date right").

## What changes

- A portal's `inboxSplit` may set `itemHead` to `sender`; any other value
  keeps the subject first.
- With it, each listed conversation starts with a head line: the sender
  (its role, else the source app's label) left, the moment right, and the
  subject under it. The grey line then keeps only the record, so the sender
  and the moment are not written twice.
- A conversation with neither a sender nor a moment draws no head line.
- mijn-conduction sets `itemHead: "sender"`.

## Impact

Generic: any portal with a split inbox. Without the option nothing changes.
No new API; sender and moment are already in each message.
