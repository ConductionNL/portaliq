# Record head link buttons

## Why

Board commonground/PtEnvironment draws two buttons in the head of the
environment page: "Open de testomgeving" and "Open de werkplek". They open
the client's own environment, an address that is a field of the record
(`testHost`, `host`). A record head's buttons could only open a call to
action of the page, so the page drew neither.

## What changes

- A record head button (`recordHeads[].buttons[]`) may carry `href` in place
  of `action`: a site path or an https address. Its `{field}` names are
  filled from the open record, URL-encoded; a button whose field is empty,
  or whose filled address is no site path or https address, is left out.
- It is drawn as a link styled like the head's other buttons; an https
  address opens in a new tab. `secondary` and `translations` work as for an
  action button, and the first button that is not secondary is primary.
- The register's `buttons` item requires `label` only and describes `href`.
- A record head may carry `eyebrow`, a fixed line over the title; the
  meta line then stands under the title (board: "Omgeving en apps").
- mijn-commonground's environment head carries both buttons and the eyebrow.

## Impact

Portal-level field `recordHeads` on mijn-commonground: an installed portal
needs a site reload to pick up the buttons (a reload applies portal-level
fields since beta.19). No other site changes.
