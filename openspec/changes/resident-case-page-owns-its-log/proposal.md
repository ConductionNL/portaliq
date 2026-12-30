# Resident case page owns its log

## Why
A resident's document download is the portal's own act, so the portal records it, refuses a document the case's app does not mark public, and draws the case page itself. Moved here from dossiq's `zaakportaal-mijngemeente` spec.

## What changes
- A download through the portal writes an audit record with the pseudonymous subject, the document id, the time and the result (`served` or `refused`).
- A document the case's documents provider marks `public: false` is not listed, and opening it by a saved URL answers 403, serves nothing and records `refused`.
- The case timeline, the deadline states and the empty case list are drawn from the contribution as manifest configuration over the existing widgets (next slice).

## Impact
Portaliq only. A provider that never sends `public` keeps every entry public, as before.
