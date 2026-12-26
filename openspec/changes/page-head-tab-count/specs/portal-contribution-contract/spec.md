## ADDED Requirements

### Requirement: A page head tab may show a count of the visitor's own rows

A tab of a page head MAY carry `count`: the name (`as`) of one of the head rows' `counts` rules. The
server MUST keep a `count` that is a field name and MUST drop any other. The site MUST read the
head's rows when any of its tabs carries a `count`, also when the head fills no words from them, and
MUST show the number of that rule beside the tab's words. A count of nought, or rows that are not
read yet, MUST show no number. A tab the board draws whose page does not exist on the site MUST be
left out of the head, never drawn as a dead link.

#### Scenario: Board conduction/PtEnvironment, Toegangsgegevens with its count
- **GIVEN** Mijn Conduction's `stackiq:clientEnvironments` head carries the tabs "Overzicht" and "Toegangsgegevens" (`count: openHandovers`), and a head row counts the visitor's keepiq handovers in state sent or shown as `openHandovers`
- **WHEN** a client with two open handovers opens the environment page, in Dutch or in English
- **THEN** the tabs stand under the head, "Overzicht" (Overview) is the current one
- **AND** "Toegangsgegevens" (Access details) shows 2

#### Scenario: Nothing open
- **GIVEN** the same head and no handover in state sent or shown
- **THEN** "Toegangsgegevens" shows no number

#### Scenario: A tab without a page
- **GIVEN** the board's tabs Apps, Koppelingen, Gebruikers and Logboek, which have no page on the portal
- **THEN** the head draws no such tab

#### Scenario: Phone width
- **GIVEN** the environment page at 390 px
- **THEN** the tabs row scrolls sideways and nothing overflows the screen
