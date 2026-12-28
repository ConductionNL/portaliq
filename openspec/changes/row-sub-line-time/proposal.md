# A row's sub line may name the time of a moment

## Why

Keepiq's handover list tells a second recipient that an item was already opened: "Bekeken, nog niet bevestigd", with who opened it and when (keepiq portal-handover, scenario "Joris opens it after Fatima", board conduction/PtCredentials). The sub line could write a date-time only as a day ("23 december"), so the time Fatima pressed Tonen was lost. For a one-time reveal the time matters: Joris needs to know whether Fatima opened it a minute ago or this morning.

## What changes

- A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) may end in `:time`. A date-time then reads as its day and its clock time in the page language ("23 december om 09:48", "23 December at 09:48"), with the year when it is not this year's. A date without a time reads as the day alone; a value that is no day leaves the part out, as for any empty place.
- The server keeps a sentence with a `:time` place under the same rule as any place: its field must be one the collection projects.

## Out of scope

- Keepiq's template change to use `{revealedAt:time}`; that is keepiq's own PR for keepiq#2456.

Refs ConductionNL/keepiq#2456
