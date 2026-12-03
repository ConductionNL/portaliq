# Proposal: greeting-line-in-the-page-language

## Why

Live check of the KVK chain (portaliq#3472, 3 Dec 2026): on Mijn KVK in English, the line under the
greeting still read "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736." and the
resident menu's card "Je bent ingelogd voor". `greetingLine` and `residentMenu.cardLabel` take one
string, while every other portal text on that page (greeting buttons, the organisation card, menu
group titles, sign-in page, footer) already names itself per language.

## What changes

- Portal `greetingLines` and `residentMenu.cardLabels`: the same text per language code, the way
  `greetingActions[].labels` and `residentMenu.groups[].titles` do it. A language without its own
  entry reads the single-language field, so existing portals are unchanged. Portal 0.45.0,
  register 0.148.0.
- The overview and the menu card pick the page language's entry (`portalTextIn`).
- Example site `mijn-kvk` gives both in English.
