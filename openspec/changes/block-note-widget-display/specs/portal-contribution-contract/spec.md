## ADDED Requirements

### Requirement: A side-column note may be only its live widget

A side note MAY say `display: widget`. The site SHALL then draw the note's
live widget alone, without the note's own ground, edge or padding, so a widget
that draws its own card stands as one card. Such a note MAY leave out its
text; a note with neither text nor widget SHALL still be left out.

#### Scenario: The maintenance window as one card
- **GIVEN** mijn-conduction's environment page has a side note with `display: widget` and the `nlOwnMaintenance` card widget
- **AND** the client's environment has a planned maintenance window
- **WHEN** the client opens the environment page
- **THEN** the side column starts with one card headed "Onderhoudsvenster" with the window, what it means and the buttons "Lees het draaiboek" and "Verzet"
- **AND** no note frame or heading stands around it

#### Scenario: A note without text or widget
- **GIVEN** a side note with `display: widget` and no widget and no text
- **WHEN** the portal's notes are read
- **THEN** the note is left out
