# The overview's card titles may take the website's title measure

## Why
Board commonground/PtStart draws every card head of the overview's two columns at 20px with a 1.2
line height ("Gezondheid van je omgeving", "Opslag en gebruikers", "Open tickets", "Apps", "Contract en
facturen"). Rendered signed in on a seeded mijn-commonground, the declared collection blocks take the
heading-3 measure (24px) and the own-area widgets (usage, maintenance, apps, facts, people) the
heading-2 measure (32px): one or two steps too large, and not equal to each other.

## What changes
- Generic, optional and neutral when unset (fallback = the heading measure the title takes today):
  `--nldesign-website-overview-card-title-font-size` / `-line-height` on every `h2` card title in the
  declared overview's two columns, both the heading-2 and the heading-3 titles.
- mijn-commonground sets 20px / 24px in `portal.tokens`.

Other boards draw their card titles at other sizes (conduction/PtHome, kvk/PtHome), so this is a set's
choice, not a new default.

## Also: the greeting and its eyebrow
Same board: the greeting is 32px (ours took heading-1, 36px) and the eyebrow "OVERZICHT" is 12px, 800,
0.12em, capitals, in #006b99 (ours: the muted date line). The greeting's size token
`--nldesign-website-account-greeting-font-size` was read only on a band greeting; it is now read on every
greeting (fallback heading-1, unchanged). The eyebrow gets `--nldesign-website-account-greeting-eyebrow-color`
(fallback the date line's muted colour). mijn-commonground sets both plus the existing eyebrow tokens.
