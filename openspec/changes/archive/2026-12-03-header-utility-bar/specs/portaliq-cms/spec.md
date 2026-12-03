## ADDED Requirements

### Requirement: The header may carry a utility bar and one action (REQ-HUB-001)

A `brandHeader` block MAY name `utilityLine` (text, or text per language), `action`
(`{label, route}`, the label as text or per language) and `logoOnly`. A text per language SHALL
read in the page's language, else in Dutch, else not at all. With a `utilityLine` the header
SHALL draw a bar above the masthead with the line, and a designed header SHALL draw its languages
and its way in there, once. An `action` whose route is an in-site route and whose label is not
empty SHALL be drawn as one outlined button at the end of the masthead, linking to that route on
this host; any other action SHALL draw nothing. With `logoOnly` the portal name SHALL be read by
screen readers only. Without these props the header SHALL be drawn as before. On a phone, a
designed `single` header SHALL fold its menu behind the Menu button.

#### Scenario: The company header in English
- **GIVEN** portal `mijn-zuidwaard` with `headerVariant` `single` and a header block with `utilityLine` `{nl: "Storing? Bel 0800 000 0000, …", en: "A fault? Call 0800 000 0000, …"}`, `action` `{label: {nl: "Offerte aanvragen", en: "Request a quote"}, route: "/offerte-aanvragen"}` and `logoOnly`
- **WHEN** a visitor opens the site in English
- **THEN** the bar above the masthead reads "A fault? Call 0800 000 0000, …" beside the languages and the way in
- **AND** the masthead shows the logo, the menu and an outlined "Request a quote" to /offerte-aanvragen

#### Scenario: An action off the site
- **GIVEN** an `action` with route `https://example.org`
- **THEN** no action is drawn
