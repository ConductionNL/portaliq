# Proposal: greeting-status-line

## Why

Board conduction/PtHome reads under "Goedemorgen, Fatima": "Je omgeving draait. Eén ticket wacht op je antwoord en één factuur vervalt deze maand." The greeting can carry the portal's fixed `greetingLine`, but nothing that says what the client's own rows hold.

## What Changes

- A greeting block MAY declare `statusLine`: at most three sentences of at most four clauses. A clause reads a collection like a key figure (`source` with `where`), MAY keep only the rows whose date field falls in the current month (`inMonth`), and says the `state` of its first `when` rule that holds, in the shape of a figure's `stateRules` from figure-state-from-value (`from`, `below`; `{count}` is the number).
- Server: `PortalOverviewStatusLine`, projected on greeting blocks by `PortalOverview`; register schema `overview[].statusLine`.
- Site: `statusLine.js`; `GreetingBlock` takes `api` and `contributions` (passed by `ContributionPage`) and reads each source once; the status line follows the portal's own greeting line.
- mijn-conduction: the environment, the tickets waiting on the client and the invoices due this month; and value-driven figure states (figure-state-from-value) for its uptime and invoices.

Builds on figure-state-from-value (portaliq#4830).

## Impact

Portal-level field: `overview` on an installed mijn-conduction portal (a site reload does not apply it).
