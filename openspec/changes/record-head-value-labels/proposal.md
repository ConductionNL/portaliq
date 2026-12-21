# A record head names its own words per value

## Why

Board commonground/PtEnvironment reads the environment's meta line as "Nextcloud 33.0.1 ·
Nederland · pakket Gemeente". stackiq stores the hosting location as a code (`NL`), so the head
drew "NL". The word belongs to the portal's head, in the page language, not to the app.

## What changes

- A `recordHeads` entry, and each of its `translations`, may carry `valueLabels`:
  `{field: {value: word}}`. The meta line, the intro and the trail's last crumb read the word for a
  labelled value; a value without a word reads as stored. The badge is unchanged.
- The server keeps them in the same shape as a table block's (`PortalBlockLayoutValueLabels`); the
  register schema describes the field.
- mijn-commonground's environment head words `hostingLocation` NL, DE and EU in Dutch and English.

## Installed portals

`recordHeads` is a portal-level field. Since beta.19 a site reload applies it; otherwise PUT the
`clientEnvironments` head's `valueLabels` and its English `translations.en.valueLabels` from
`lib/Settings/sites/mijn-commonground.json`.
