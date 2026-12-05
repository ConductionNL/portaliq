# A tile says what it does under its label

## Why
Board kvk/PtHome draws "Wat wil je regelen" as six tiles, each with an icon, a title and a line that says what the tile does ("Een digitaal gewaarmerkt uittreksel van je eigen onderneming ..."). A `cta` tile today carries only its label.

## What changes
- A `cta` block may carry `text` (at most 480 characters). Under a heading the tile then shows the label over that line.
- The tile's measures (column width, gap, padding, minimum height, alignment, badge size and radius, label colour and size, line colour and size, chevron size and colour) read `--nldesign-website-quick-tile-*` variables whose defaults are today's values, so a house style can draw its own tiles and every other style stays as it is.

## Configuration (KVK)
mijn-kvk restates its overview (portal-restates-page-blocks) with `cta` tiles carrying `text`; the kvk token set in thematiq names the tile variables.
