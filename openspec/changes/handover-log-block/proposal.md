# Proposal: handover-log-block

## Why

Board commonground/PtCredentials ends with a log block: who viewed or confirmed which access
detail, and when, with the line "Dit logboek is hetzelfde als wat het platform ziet. Niets meer,
niets minder." keepiq answers the log per item (`credentialLog`, POST with `itemId`, answer
`{results: [{event, at, actorKind, actorName, text}]}`, keepiq's portal contract section 1.1), and
the board shows one log for the whole environment. portaliq has no block that reads a
per-row action and merges the answers. Builds on block-note-from-a-row (portaliq#5605). Part of
portaliq#5380.

## What changes

- A block note MAY name `log: {action, rowField}`: the own area calls the block's endpoint action
  of that name once per row of the block (forwarding the row id under `rowField`), merges the
  `results` of the answers, orders them newest first and draws them as a list of lines
  (time, who, text), under the note's title and text.
- At most ten rows are read and at most twenty lines are drawn; a row whose call fails adds no
  lines and does not hide the others. While the calls run the block shows the loading state of
  the page; with no lines the note's `emptyText` is drawn.
- The call is not sensitive (`sensitive: false` in keepiq's declaration), so it goes through the
  ordinary relay with its normal logging.
- mijn-commonground places the log under keepiq's list in Dutch and English, with the board's
  closing line.

## Out of scope

The render at 1440 and 390 stays open on portaliq#5380 (task 2.1). The two head buttons ("Rotatie
aanvragen", "Bekijk wat klaarstaat") are part of this change: mijn-commonground's page head names
them, and tests/commonground-credentials-head-buttons.spec.mjs reads them in both languages. A per-environment log endpoint in keepiq would replace the per-row
calls; until it exists portaliq merges.
