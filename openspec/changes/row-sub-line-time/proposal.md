# The server keeps a sub line with a `:time` place

## Why

Keepiq's handover list tells a second recipient that an item was already opened: "Bekeken, nog niet bevestigd", with who opened it and when (keepiq portal-handover, scenario "Joris opens it after Fatima", board conduction/PtCredentials). Its sub line for `shown` is "{revealedByName} · {revealedAt:time}".

The site already writes a `:time` place as a day with its clock time (change `sentence-date-time`). The server did not accept the suffix: `RowSentence::PLACE` matched no place in "{revealedAt:time}", so the sentence was dropped before it reached the site.

## What changes

- The server keeps a sentence with a `:time` place under the same rule as any place: its field must be one the collection projects.
- A node test shows keepiq's handover row reading through the site's existing `:time` output, in Dutch and English.

How a `:time` place reads is specified by `sentence-date-time`, not here.

## Out of scope

- Keepiq's template change to use `{revealedAt:time}`; that is keepiq's own PR for keepiq#2456.
- `:relative` and `:soon`, which the server's place rule does not accept either; a separate story.

Refs ConductionNL/keepiq#2456
