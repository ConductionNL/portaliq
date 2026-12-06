# One of portaliq's own messages may carry files

## Why
Board kvk/PtMessages opens "Bevestiging van je inschrijving" with the letter attached: a Bijlage card
with the PDF, a "Brief downloaden (pdf)" button above the text and a "Bijlage" row in the facts.
The split inbox draws all of that from a message's `_files`, but only a contributed inbox collection
that declares `filesDownload` lists files. Portaliq's own messages (`portalMessage`, the built-in
source every resident reads) never carry any, so the letter cannot be shown or downloaded (kvk-PtMessages:
the attachment card is missing and the safety note pairs with its place, 2 high).

## What changes
- `portalMessage` declares `withFiles` (boolean, default false; schema 0.10.0, register 0.186.0). The
  sender sets it after adding files to the message object.
- PortalInboxReader: an own message with `withFiles: true` gets `_files` from the same file reader a
  declared collection uses; other own messages are not looked up.
- ContributionController::downloadFile: when no declared collection matches, portaliq's own message
  source (`portaliq`/`portalMessage`, collection '' or `portalMessages`) is the download source. The
  message is still read on the bearer's own subjectRef before the file layer runs; a foreign or
  absent message is the same 404 as every other refusal.

## Impact
Generic: any portal's own messages can carry a letter. Nothing changes for a message without
`withFiles`. The kvk seed (workspace-demo) adds the PDF to Fenna's registration confirmation and sets
the flag.
