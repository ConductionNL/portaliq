## ADDED Requirements

### Requirement: A message names the files it came with

A messages provider MAY give an entry `files`, the names of the files the message came with. The
server SHALL keep only non-empty names, at most 10, each cut to 200 characters, and SHALL leave the
key out when none remain. A messages block SHALL draw the names as a list of chips under the
message's text, in the conversation display and in the plain one. A chip names the file only; it is
no link. A provider that sends no `files` changes nothing.

#### Scenario: Ticket T-2026-0871 on Mijn Conduction as board conduction/PtTicket
- **GIVEN** portal `mijn-conduction` lays out the `clientRequests` messages block with `display: "conversation"`
- **AND** pipelinq answers the opening message with `files` ["schermafbeelding-indexeren.png"]
- **WHEN** Fatima opens ticket T-2026-0871
- **THEN** her card shows a chip "schermafbeelding-indexeren.png" under her text
- **AND** a message without files shows no chip list
