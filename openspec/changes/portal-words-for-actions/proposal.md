# A portal's own words reach an app's actions

## Why

A signed-in client reading mijn.conduction.nl in English still saw "Reageren"
and "Bijlage" with its hint on the ticket page. They are the label, form field
and help text of pipelinq's reply action. The portal's own words (`texts`)
reached an app's collections, columns and field configs, but not the actions
an app contributes.

## What changes

- `withOwnCollectionWords` also words each contributed action: its `label`,
  `submitLabel`, `successMessage` and its field configs.
- A field config's `help` text is worded like its `label`.
- Mijn Conduction's English `texts` give "Reageren", "Bijlage" and the
  attachment hint English words.

No server change and no new portal field.
