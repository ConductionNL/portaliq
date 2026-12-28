# Proposal: portal-reply-file

## Why

Board commonground/PtTickets draws a "Bestand toevoegen" button beside the send button of a ticket reply. The mijn-commonground reply form had no file field, so Sanne could not send a screenshot with her answer. Pipelinq's reply action now declares an optional `attachmentIds` file field (pipelinq#5717); the portal only has to give it its words.

## What changes

- The mijn-commonground ticket conversation names the reply form's `attachmentIds` field in its `askForm`, with the label "Bestand toevoegen" ("Add a file" in English). The generic form already draws a declared file field and uploads the picked file into the created record, so no code changes.

## Out of scope

- The file field on pipelinq's action (pipelinq#5717).
