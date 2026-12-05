# Portal header lockup

## Why

The redrawn Mijn KVK header (design-system kvk/PtHeader, #1380) runs the brand stripe along the very
top of the page, puts the languages and the way in on a grey utility line without any text of its
own, sets the portal's name beside the logo as a product label behind a thin rule, and opens the
first tab on the content edge. The header block could draw none of that: the utility bar needed a
line, the stripe always hung under the menu bar, and the name was a second logo in capitals.

## What changes

New `brandHeader` block props, each off by default:

- `utilityTools`: the utility bar with the languages and the way in, also without a line.
- `otherLanguagesOnly`: that bar names only the language the page is not in.
- `stripePlacement: top`: the set's brand stripe above the whole header; the menu bar closes with
  a hairline instead.
- `lockup`: logo, a thin rule and the portal's name as a label.

New set tokens with today's values as fallbacks: the masthead height, the lockup's gap, rule and
name size, the utility bar's ground, gap and alignment, the menu item's type and room, the current
item's text colour and the first item's start room.

Configuration: `mijn-kvk` declares the header block with the four props and `accountLabel`
"Inloggen". The KVK measures are kvk set tokens in thematiq.

## Impact

`src/site/components/BrandHeader.vue`, `css/site-theme.css`, `lib/Settings/sites/mijn-kvk.json`.
A portal that sets none of the props or tokens renders as before.
