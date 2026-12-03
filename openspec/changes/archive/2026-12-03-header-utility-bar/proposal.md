# Proposal: header-utility-bar

## Why

Board zuidwaard/PtHeader draws a company portal's header in two layers: a quiet utility bar
("Storing? Bel 0800 000 0000, …", the languages, the way in) above one masthead row with the
logo, the website menu and an outlined "Offerte aanvragen". The `brandHeader` block could put
the menu on the masthead row (`single`), but had no utility bar, no action of its own and always
printed the portal name beside the logo. Open item (a) of demo-portals' 02:17Z PtStart note.

## What changes

- `brandHeader` block props, set in the portal's `regions.header`:
  - `utilityLine`: text or `{nl, en}`. When set, a utility bar above the masthead carries the
    line, and the designed header's languages and way in move into it.
  - `action`: `{label, route}`, the label as text or `{nl, en}`, an in-site route. It is drawn
    as one outlined button at the end of the masthead.
  - `logoOnly`: the masthead shows the logo alone, and the name stays for screen readers.
- A designed `single` header folds its menu behind the Menu button on a phone, as the two-bar
  header already does.
- `inLanguage()`: a configured text in the page language, else Dutch.
- Example site `mijn-zuidwaard`: `headerVariant` `single`, the header region with the fault
  line, "Offerte aanvragen" / "Request a quote" and the logo alone. The quote leaves both main
  menus, because the board draws it as the button.
