# Proposal: figure-state-from-data

## Why

Board conduction/PtHome puts a state chip with a coloured mark beside every key figure: "Alles werkt" (green) over the uptime, "Binnen afspraak" (blue) over the open tickets, "Open" (orange) over the invoices, "Gepland" (grey) over the next update. A figure's `state` today is one fixed word, so the portal could only print "Alles werkt" whatever the uptime is, which would vouch for something it never checked. The state has to come from the same rows the figure reads, and its mark needs a tone.

## What Changes

- A figure MAY declare `stateTone` (neutral, success, info, attention, warning) for its own `state`.
- A figure MAY declare `stateWhen`, an ordered list of at most ten rules. Each rule names a `state` (per language in `states`) and a `tone`, and tests the figure's number (`atLeast`, `atMost`) and/or whether some counted row has a field (dotted, such as `agreement.state`) with one of the `in` values. The first rule that holds names the state; without one the figure's own `state` stands; an empty figure shows none.
- Server: `PortalOverviewFigureStates` holds both to a fixed shape; register schema `overview[].figures[]` gains both.
- Site: `figureStates.js` evaluates the rules over the rows that match the figure's `where`; `FiguresBlock` colours the mark by tone.
- mijn-conduction: uptime (Alles werkt from 99,5%, else Let op), tickets (Buiten afspraak when an open ticket is breached, else Binnen afspraak), invoices (Vervallen when one is overdue, else Open), next update (Gepland, neutral).

- A greeting block MAY declare `statusLine`: sentences of clauses, each reading a source like a key figure (optionally only rows dated this month, `inMonth`) and saying the text of its first `when` rule that holds (`{count}` = the tested number). Server: `PortalOverviewStatusLine`; site: `statusLine.js`, `GreetingBlock` reads the sources through the api it is now given. mijn-conduction: "Je omgeving draait. Eén ticket wacht op je antwoord en één factuur vervalt deze maand."

## Impact

Portal-level field: `overview` on an installed mijn-conduction portal (a site reload does not apply it).
