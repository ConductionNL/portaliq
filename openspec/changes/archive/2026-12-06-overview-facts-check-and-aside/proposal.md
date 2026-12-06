# Overview facts check and side column

## Why
Board kvk/PtHome closes the signed-in overview with two columns: a card "Klopt je inschrijving nog?"
that lists five facts of the company, each with a "Wijzigen" link, and a side column with the
company card "Je organisatie" (stacked facts, link "Bekijken") and two short blocks ("Zo herken je
KVK" tinted, "Hulp nodig?" plain). The portal could only draw the company card, full width, as a
table. compdiff reports the check card and the aside as missing on live.

## What changes
- `organisationCard` may take `placement: aside`, an `intro`/`intros` and a `link`; a row may take a
  `change` link (`{label, labels?, route}`, in-site routes only).
- New portal key `factsCheck`: the same shape as `organisationCard`, drawn as the main card of the
  overview's closing row, each row with its change link.
- New portal key `overviewAside`: at most four blocks `{title, titles?, text, texts?, tone?, link?}`
  drawn in the side column, `tone: tint` on the tinted surface, otherwise a plain card.
- The closing row splits 2:1 when it has both a main card and a side column; panel padding, border,
  radius, background, tint and gap are tokens (`--nldesign-website-account-panel-*`,
  `--nldesign-website-account-aside-tint`, `--nldesign-website-account-closing-gap`) with
  neutral fallbacks.
- mijn-kvk sets all three after the board. Register 0.179.0, portal schema 0.71.0, additive.

## Impact
Generic: any portal may ask its signed-in company to check facts and add side blocks. A portal
that sets none of the new keys renders as before (its organisation card under the overview).
