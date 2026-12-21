## ADDED Requirements

### Requirement: A tinted side-column note is tinted on every page

A block note with `tone: tint` placed in the side column SHALL draw on the
set's tint (`--nldesign-website-note-tint-background`, else the record page's
aside tint, else the subtle ground) on a collection page as on a record page.

#### Scenario: The billing address beside the invoices

- **GIVEN** mijn-commonground's Factuuradres note with `tone: tint` and the token `#fef3d7`
- **WHEN** a signed-in client opens Facturen
- **THEN** the Factuuradres card beside the invoices is pale yellow and the e-mail address stays inside it
