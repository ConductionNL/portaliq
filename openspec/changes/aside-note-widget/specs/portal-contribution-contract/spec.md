## ADDED Requirements

### Requirement: A side-column note may draw a live widget

A portal's `blockNotes` entry MAY name a `widget`: a public site widget by its
`widgetKey` with plain `props`. In the side column the note MUST draw that
widget under its title, above its text, and MAY then leave out its text. A key
that is not a public widget MUST draw nothing.

#### Scenario: the environment's state beside the tickets

- **GIVEN** mijn-commonground's note 'Storingen en onderhoud' on pipelinq's `clientRequests` with widget `nlOwnHealth` (`summaryOnly: true`)
- **WHEN** Sanne opens the tickets page
- **THEN** the side column shows 'Storingen en onderhoud' with the one-line state of her own environment under it

#### Scenario: an editor-only key

- **GIVEN** a note whose widget names `mijnCases`
- **THEN** the note draws no widget, and without a text it is not drawn
- @e2e exclude covered by PortalBlockNotesTest::testAnAsideNoteKeepsAPublicWidgetWithPlainProps (phpunit)

#### Scenario: props that are not plain values

- **GIVEN** a note widget whose props hold a list
- **THEN** the server keeps the widget without that prop
- @e2e exclude covered by PortalBlockNotesTest::testAnAsideNoteKeepsAPublicWidgetWithPlainProps (phpunit)
