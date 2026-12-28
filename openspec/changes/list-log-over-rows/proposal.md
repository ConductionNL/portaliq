# Proposal: list-log-over-rows

## Why

Board commonground/PtCredentials draws a Logboek card beside the access details list: the log of
every handover of the environment, newest first, with the line "Dit logboek is hetzelfde als wat
het platform ziet. Niets meer, niets minder." keepiq answers its log per item (`credentialLog` with
`itemId`), and a record page already shows one item's log through the collection's `source.log`.
A list page cannot show one log over its rows yet.

## What changes

- A list page may show one log over its rows: the portal reads the log of the first rows (at most
  six) through the collection's `source.log`, as a record page does, merges the lines newest first,
  an undated line last, and keeps at most the block's limit. A row whose log cannot be read is left
  out; with no log read the block is not drawn.
- mijn-commonground's access details page gets the Logboek card with its closing line, in Dutch and
  English.

Tracking: ConductionNL/portaliq#5380.
