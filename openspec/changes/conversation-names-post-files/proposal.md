# A message names the files it came with

## Why
Board conduction/PtTicket draws a file chip ("schermafbeelding-indexeren.png") under the client's post in a ticket's conversation. pipelinq stores a portal client's attachments on the ticket that holds the post and now names them on the conversation entry as `files` (pipelinq change conversation-names-post-files). The portal dropped every field it does not know, so the names never reached the page.

## What changes
- `CaseMessageEntries` keeps `files`: non-empty names only, at most 10, each at most 200 characters; a message without files has no `files` key.
- `MessagesBlock` draws the names as a list of chips under the message body, in both the conversation and the plain display.
- No register, schema or portal-level field changes.

## Out of scope
Downloading the file from the chip; that needs its own route and access check in the app that stores it.
