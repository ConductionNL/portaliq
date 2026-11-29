# Proposal: an-endpoint-form-may-carry-files

## Why

learniq `bpv-hours-per-day` T4: on board esdoornveen/MobielDetail the student writes the hours of one day on her phone and may add a photo (of the work, or the board she worked on). Her day form is an endpoint form on her hours page (`writeHourDay`), because a day is a line inside her week, not a record of its own. Portaliq uploads files only into a record's folder after a create, or with an endpoint ROW action (REQ-RAF-001). A one-page endpoint form cannot carry a file.

## What changes

- An endpoint form on a page (an `endpoint-forward` action that is no row action) MAY declare the same `files: {field, max?, maxBytes?}` an endpoint row action declares, kept by the same rules, plus an optional `label` (also for a row action) for the words over the input.
- The one-page form then offers a file input under its fields, refuses too many or too large files before sending, and sends the picked files multipart beside its fields, through both the portal api and the site page's forward.
- The forward reads the uploads only for an action that keeps the declaration, answers 422 `too_many_files` / `file_too_large` before the audit and the forward, and forwards the files as parts `<field>[]`, exactly as the row-scoped forward does.

Without files, nothing changes: the forward stays JSON. A form in steps does not offer the input (not needed yet).

## Who owns what

The app receives the files and decides where they are kept (learniq keeps the photo on the week and names it on the day line). Portaliq stores nothing.

## Boards

- esdoornveen/MobielDetail: the day form with "Foto toevoegen".
