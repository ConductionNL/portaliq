# Proposal: credential-done-step

## Why

Boards commonground/PtCredentialDone and conduction/PtCredentialDone draw what a client sees right after confirming that they stored a handed-over key or password: the item with its three steps done, "Opgeslagen en bevestigd" with who and when, the two lines the platform sees, what happens next, the item's log and "Goed om te weten". Today the portal returns to the list after the confirm, so the client never sees that the confirmation landed or what comes next (portaliq#5383, mijn-commonground; portaliq#5235, mijn-conduction).

keepiq's portal contract (`openspec/changes/portal-handover/portaliq-contract.md` in keepiq) already answers everything the board needs: `listCredentialHandovers` rows carry `label`, `type`, `environmentLabel`, `sentAt`, `sentByName`, `revealedAt`, `revealedByName`, `confirmedAt`, `confirmedByName`, `expiresAt` and `status`; `credentialLog` answers the item's log lines; `confirmCredential` answers `{itemId, status: "confirmed", confirmedByName, confirmedAt}`. Nothing has to be made up.

## What changes

The done step is the record page of one handover, filled from its row. Both portals share the same configuration shape and differ only in wording ("het platformteam" on commonground.nu, "Conduction" on mijn.conduction.nl). It is built from generic, configurable parts (ADR-017, ADR-109), never a page-specific component:

- **A row action may open its row's record page when it succeeds.** An endpoint row action MAY say `thenOpen: "record"`. When it answers 2xx, the site opens the record page of that row (`<collection route>/<row id>`) after the list is read again, instead of staying on the list. A refused or failed answer keeps today's behaviour. keepiq's handover rows carry `itemId` and no `id`, so a row action now runs on the value under its `rowField` when the row has no `id` (today the reveal and confirm on those rows are refused before they are sent), and a sourced collection may name `source.idField` so its rows get an `id` a record page can open.
- **A main-column note may be filled from the open record and shown only for some of its states.** A `blockNotes` entry with `fromRecord: true` MAY be placed in the main column, and MAY carry `whenRecord: {field, in}`: it is then drawn only when the open record's field holds one of the values. This draws "Opgeslagen en bevestigd" (who and when, `Getoond`, `Bevestigd`, "Het platform ziet: deze twee regels, niets meer") only on a confirmed item.
- **A record may show its log from an endpoint action.** A sourced collection MAY name `source.log: {action, rowField}`; its timeline block then reads the record's log through that endpoint action (`credentialLog`) whose answer `{results: [{event, at, actorName, text}]}` is drawn as the record's log, newest first, read with the record id under the action's `rowField`. A failed read draws nothing.
- **Configuration** in `lib/Settings/sites/mijn-commonground.json` (and, for the twin story, `mijn-conduction.json`): a record head for `keepiq:credentialHandovers` (eyebrow, label, type, "Klaargezet door {sentByName}, {sentAt}.", the steps Lezen, Tonen, Bevestigen), the confirmed-state note, "Wat er nu gebeurt" (the first other row with status `sent` and its reveal call to action, and the rotation link), the buttons back to the list and to the environment, the log and "Goed om te weten".

## Impact

- New spec delta: `specs/portal-contribution-contract/spec.md` (three requirements above).
- Changed: the site bundle's row-action completion (`src/site/modals/c/RowActionConfirm.vue`, `src/site/pages/collections/ContributionPage.vue`), the note placement in `src/site/components/mijn/blockNotes.js`, a log block for an endpoint-read record log; the two site files.
- PHP: `EndpointCollectionSource` keeps a source's `idField` and its `log` read (a declared, readable action); `BlockNoteRowFilter` keeps `whenRecord`. No secret value is read or drawn on the done step.
- keepiq declares `thenOpen`, `source.idField` and the record page: ConductionNL/keepiq#2673.
