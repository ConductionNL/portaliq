# Resident menu: only the declared groups

## Why
Cloud showed a raw "Stackiq" tab in Mijn Conduction's header menu, a group under an app's own name that the
site definition does not place (env-portal-match-1220, board conduction/PtHome). Any app that starts to
contribute a page the layout does not name adds such a tab again.

## What changes
- `residentMenu.onlyDeclared: true` makes the declared groups the whole menu of the own area: a contributed
  page they do not place is left out. Without it, the rest is added after them as before.
- mijn-conduction and mijn-commonground set it.
