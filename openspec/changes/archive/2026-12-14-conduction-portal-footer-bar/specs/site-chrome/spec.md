## ADDED Requirements

### Requirement: A portal may draw its footer as one light row

A portal whose `footer.layout` is `bar` MUST render its footer as one light row: the logo, the
links of every footer menu in order followed by each legal link whose address no menu carries, and
the colophon (or the portal's title when it has none). Each link appears once. The layout MUST be
the same in every language. Any other value, or none, MUST keep the column footer.

#### Scenario: Mijn Conduction draws board conduction/PtFooter

- GIVEN the portal mijn-conduction with `footer.layout` `bar` and a footer menu Support, Documentatie, Privacy, Voorwaarden
- WHEN a visitor opens any page in Dutch or English
- THEN the footer is one row with the logo, those four links in a line and the colophon "Conduction B.V. · KVK 76741850 · Amsterdam"

#### Scenario: An unknown layout keeps the columns

- GIVEN a portal with `footer.layout` `stack`
- WHEN the content API serves the footer
- THEN it carries no `layout`, and the site draws the column footer
