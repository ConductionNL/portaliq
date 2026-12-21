## Why

The board conduction/PtHome draws the overview's next step as one card in the side column: a
hexagon badge over the card's corner, the eyebrow "Volgende stap", the planned work as title
("Upgrade naar Nextcloud 32"), one sentence about it and a link "Bekijk het plan". Mijn
Conduction declares the block today as a `list` of stackiq's `clientMaintenance` with
`limit: 1`, so it renders as a one-row list under a heading: the right content in the wrong
shape. Lane portal-boards-conduction-1220, PtHome remainder ("Volgende stap hex card").

## What Changes

- A declared overview `collection` block may take `display: "nextStep"`: it draws its first row
  (after its `where`) as one card, its `label` as eyebrow, the row's title and sub line from its
  `rows` templates, and a link (`more`, per language `mores`) that opens the row as any row of
  the block would. Without a row it says the block's `empty` sentence.
- `PortalOverview` keeps `nextStep` as a display and `more`/`mores` on a collection block; the
  register's overview item takes `more` and `mores`.
- Mijn Conduction's "Volgende stap" block takes the display, with "Bekijk het plan" / "See the
  plan".

Generic: any portal may draw any collection's first row as its next step. Nothing is specific to
Conduction except the site definition.

## Impact

- Portal-level field: on an installed portal the laptop PUTs `overview` again (a site reload does
  not apply portal-level fields until lane portal-reload-settings-1220 lands).
