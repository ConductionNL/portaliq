# Design

- Bold values: `greetingLinePartsFor(line, session, names)` cuts the filled line around the values of the named placeholders (longest first, in line order). The component draws parts; a strong part is `<strong translate="no">`.
- Organisation button: `greetingOrganisationFor` reuses `greetingActionsFor` (label per language, in-site route) and `greetingLineFor` (placeholders; a missing value hides the button). It is a `<button>` that navigates in the site, with a generic shop glyph and a chevron (inline SVG, colour from a token).
- Neutrality: every new CSS property reads a token whose fallback is the value the property had (margins 0.25rem / 0.375rem, `inherit` font size and line height, `none` max width). The button padding token falls back to the Utrecht padding the button had. Zuiddrecht and other portals set none of the keys or tokens.
- The organisation button opens the company's details page; a chooser between several organisations is out of scope (Fenna acts for one).
