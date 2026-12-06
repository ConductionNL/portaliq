# A resident may mark a message unread again

## Why
Board kvk/PtMessages opens "Bevestiging van je inschrijving" read, with "Markeer als ongelezen"
under it. The split inbox opens the newest unread message by itself without counting it as read,
and a read message only shows a disabled "Gelezen". Live therefore shows "Markeren als gelezen"
where the board has "Markeer als ongelezen" (kvk-PtMessages: 2 medium).

## What changes
- `DELETE /portal/api/inbox/{register}/{schema}/{id}/read` (ContributionController::markUnread): the
  same guards as mark-read (an inbox the subject may read, its trust level, the subject's own row,
  identical 404), and the literal write `read: false`. A collection that keeps its own read date
  (`messageFields.readAt`) answers 409 `unread_not_supported`: clearing it would take back a read
  receipt. A receipt on portaliq's own message (`readAt`) is left as it is.
- `inboxSplit.readOnOpen` (portal 0.78.0): the message the split inbox opens by itself counts as read.
- `inboxSplit.markUnread`: a read open message offers "Markeer als ongelezen".
- mijn-kvk sets both.
- PortaliqRegisterConfigTest pins register 0.187.0, portal 0.78.0, portalMessage 0.10.0 (it still
  pinned 0.185.0 / 0.76.0 / 0.9.0 after #3857 and #3875).

## Impact
Both options default to off: every other portal's split inbox behaves as before.
