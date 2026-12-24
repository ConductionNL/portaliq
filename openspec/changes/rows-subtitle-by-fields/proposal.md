# A list picks a row's sub line by more than its status

## Why

Board commonground/PtStart lists ticket T-2026-0420 as "T-2026-0420 · vraag
van Team Communicatie": a ticket a team reported names that team, whatever its
status. A rows block could only pick its sub line by the status field
(`subtitleTemplates` per stored status), so an in-hand ticket a team reported
read "Joris werkt eraan" like any other.

## What changes

- A list's `rows` MAY declare `subtitleTemplateFields`: the fields whose value
  picks a `subtitleTemplates` entry, in order. The first field whose value has
  an entry wins; else `subtitleTemplate`. Without it the status field picks, as
  before.
- mijn-commonground's open tickets on PtStart pick by `reporterKind`, then
  `status`, with a `team` entry "{reference} · vraag van {reporterName}" (en
  "{reference} · asked by {reporterName}").

`reporterKind` ("team" for a ticket without a reporting contact that holds a
reporter name) comes from pipelinq (ticket schema 1.31.0, pipelinq#5533). Until
a pipelinq release carries it, no row has the value and the line reads as
before. Register 0.247.0, portal schema 0.130.0 (additive; above main's 0.246.0 / 0.129.0).
