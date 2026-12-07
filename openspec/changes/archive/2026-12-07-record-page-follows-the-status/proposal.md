# Proposal: record-page-follows-the-status

## Why

`case-page-follows-the-status` made the case block (`CitizenCase`) read the case
again every `caseRefreshSeconds`. A portal whose case page is a record page
(record head with a status badge, a steps block) and keeps the case block
hidden shows nothing of that: the head and the steps were read once. On Mijn
KVK the business keeps seeing "Ontvangen, 0 van 4 stappen klaar" after the
clerk has moved and closed the case.

## What

- A record page (`ContributionPage` with `record` or `records`) reads its record
  collection again every `caseRefreshSeconds` (at least 5), in place: no loading
  state, skipped while the tab is hidden or the resident is sending something on
  the page; a failed read keeps what the page shows. The record head, its badge
  and every block over the open record follow the fresh row.
- The steps block reads its steps again, in place, when the open record's
  revision (`@self.updated`, else `@self.version`, else `status`) changes.
- Opt-in through the existing portal setting; at 0 (the default) nothing changes.
