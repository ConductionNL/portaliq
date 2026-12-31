## ADDED Requirements

### Requirement: A portal may draw a note inside its block's card

A note in `blockNotes` without a `place` MAY say `in: card`. When its block is drawn as pairs (display `pairs`), the own area SHALL draw the note's widgets inside that block's card, after the pairs, and SHALL NOT draw the note under the block as well. Under a block with any other display, and for a note without `in` or with another value, the note SHALL stand under its block as before.

#### Scenario: Storage and users inside the facts card
- **GIVEN** portal `mijn-conduction` with the note "Opslag en gebruikers" for stackiq's `clientEnvironments`, `in: card`, naming the `nlOwnUsage` widget
- **WHEN** a client opens the environment page
- **THEN** the storage and users bars draw inside the Kerngegevens card, under the facts, as board conduction/PtEnvironment draws them
- @e2e exclude covered in part by tests/block-note-in-card.spec.mjs 'a note with in: card draws inside its block card' (node) and PortalBlockNotesTest::testANoteMayDrawInsideItsBlockCard (phpunit); the rendered card is checked by the screenshots of portaliq#5242

#### Scenario: Any other value stands under its block
- **GIVEN** a block note without `in`, or with `in` set to another value
- **WHEN** the page draws its block
- **THEN** the note stands under the block
- @e2e exclude covered by tests/block-note-in-card.spec.mjs 'a note without in, or with another value, stands under its block' (node) and PortalBlockNotesTest::testANoteMayDrawInsideItsBlockCard (phpunit)
