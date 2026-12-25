# Proposal: site-block-notes-limit

## Why

The shipped mijn-conduction site names 13 `blockNotes` since #5150 added the notes for the credentials page. The register schema and `PortalBlockNotes` both allow at most twelve. As a result, `npm run check:site-schema-valid` has been red on main since then, and the portal silently drops the thirteenth note: the last note under the client's environments. Story ConductionNL/portaliq#5213.

## What changes

- A portal MAY name up to twenty-four `blockNotes`, up from twelve. `PortalBlockNotes::MAX` and the register schema's `maxItems` move together.
- Register 0.258.0, portal schema 0.141.0. Additive: every portal that was valid stays valid.
- mijn-conduction is unchanged. Its thirteenth note now shows, and the site validates against the schema again.

## Impact

- `lib/Service/Cms/PortalBlockNotes.php`, `lib/Settings/portaliq_register.json`, their unit tests.
- Portal-level field on an installed portal: none. A register import applies the schema, and the notes already on the portal start to show.
