# Widget head link

## Why

Board commonground/PtStart draws a link beside the heading of three widget
cards: "Uitbreiden" beside "Opslag en gebruikers", "Beheren" beside "Apps" and
"Bekijken" beside "Contract en facturen". Only the apps widget could carry a
link, and only in its `card` display (environment-apps-card). The usage and
facts widgets, and the apps widget in its plain list, drew a bare heading.

## What changes

- A shared `WidgetHeading` draws a Mijn omgeving widget's heading and, when
  the placement gives `link: {label, labels?, href}` with a path in the site,
  the link beside it in the page language. Without a usable link the heading
  is the plain heading it was.
- `nlOwnUsage`, `nlOwnFacts` and `nlOwnApps` (list display) take `link` and
  draw their heading through it; the editor offers the field for usage and
  facts. A plain click follows the link inside the site (`navigate`), which
  `GridFreeWidget` and the overview now pass on.
- mijn-commonground's overview places the three links of the board.

No server change: a widget's props already keep a map of plain words
(`PortalNoteWidget`, environment-apps-card). No new portal-level field.
