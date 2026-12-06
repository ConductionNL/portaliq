# A side-column note may carry an icon before its title

## Why
The Mijn KVK overview board (kvk-PtHome) draws a shield before "Zo herken je KVK" and a link under its text. The overview's side-column blocks (`overviewAside`) take a link already, but no icon, so compdiff flags the title inset (57 on the board, 25 live).

## What changes
- `overviewAside` blocks MAY declare `icon`: a Material Design Icons name. The site draws it before the title when it knows the name (the site's icon list, `menuIcons.js`, gains `ShieldCheck`); an unknown name draws nothing.
- Optional tokens `--nldesign-website-account-aside-icon-size` (1.375rem), `-gap` (0.625rem), `-color` (currentColor).
- mijn-kvk: "Zo herken je KVK" takes `icon: ShieldCheck` and the link "Hoe je oplichting herkent".

## Impact
A block without `icon` renders as before, so other portals are unchanged.
