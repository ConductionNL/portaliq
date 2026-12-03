# Design

The interval lives in the component (`startFollowing` on mount, cleared on
`beforeUnmount`). `refresh()` calls the same `fetchCitizenCase` as `load()` and
replaces `data` only when the case is unchanged and nothing is being edited.
Tasks are not re-read; the status, steps and history come with the case read.
Polling over the existing read keeps it generic (no event channel needed) and
off unless a portal asks for it.
