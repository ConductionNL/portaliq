# Proposal: inbox-row-names-its-record-title

## Why

Board frankendesk/PtMessages heads the open message with "Van Team Bevolkingsregister · vandaag
10:12 · hoort bij LM-2026-00871, Verhuizing doorgeven". InboxPage already draws the record's title
after its number when the row carries `aboutTitle` (inbox-split-record-filters T2), but an inbox
collection had no way to name the field that holds that title. Mijn Lindenmark showed the case
number alone.

## What changes

- An inbox collection may name `aboutTitleField`, the field with the record's own title. Portaliq
  copies it onto the row as `aboutTitle`, beside `about` (`aboutField`). A malformed name is dropped,
  and the key is dropped on a collection that is not an inbox, as for the other extra fields.

## Impact

portaliq only. An inbox that does not name the field draws as before. dossiq names it from its side
(`caseTitle` on `portaalBericht`).
