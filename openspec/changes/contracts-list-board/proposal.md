# The contracts list matches board PtContracts

## Why

Board conduction/PtContracts draws the signed-in contracts page of mijn-conduction with a banner for the contract that waits for the customer's signature ("SLA Plus 2027 wacht op je handtekening", with the action "Lees en teken") and a table with the columns Contract, Looptijd, Per maand, Status and Acties. The page at /documenten/contracten has the head, the lede and the folders, but no banner, and its table uses the generic columns of the own-record list (Document, Folder, Date, Amount, Status).

## What changes

- The own-record list (`nlOwnRecordList`) may name its columns. A `columns` list picks and orders the cells from `title`, `folder`, `date`, `term` (the date to the `until` date), `amount`, `status` and `action` (a link to the row), each with its own heading in Dutch and English. Without `columns` the table stays as it is.
- The own-record list may raise a banner above the table for the first row in a given status (`highlight`: the status, a title and a line with `{title}` and `{until}` read from that row, and an action label that opens the row). Without such a row no banner is shown.
- mijn-conduction's contracts page (pages 14 and 16) uses both: the banner for a quote that waits for a signature, and the board's five columns for the contracts.

## Out of scope

The contract's own page and signing it are portaliq#5253 and portaliq#5254.

## Decisions

Content stays configuration over a generic widget (ADR-109, ADR-017): the banner and the columns are options of the own-record list, not a contracts component.
