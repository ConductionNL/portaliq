## ADDED Requirements

### Requirement: A split inbox may show the start of each conversation's text

A portal's `inboxSplit` MAY set `itemPreview` to `true`; any other value MUST
draw no preview line. With it, each listed conversation MUST show, under its
subject, the start of its shown text on one line: line breaks joined with a
space, list marks at the start of a line dropped, and at most 160 characters,
ending in an ellipsis when it was cut. A conversation without text MUST draw no
preview line.

#### Scenario: The list shows the start of a conversation's text

- @e2e exclude covered by tests/inbox-split-item-preview.spec.mjs (node) and PortalInboxSplitLayoutTest::testTheItemPreviewIsOnOnlyForTrue (phpunit); the signed-in render is compared with the board in portaliq#5225
- **GIVEN** mijn-conduction's inbox with `inboxSplit.itemPreview: true`
- **WHEN** a conversation whose text starts "Hoi Fatima, hierbij het draaiboek voor 18 december." is listed
- **THEN** a line under its subject reads "Hoi Fatima, hierbij het draaiboek voor 18 december."
- **AND** a longer text is cut to one line ending in an ellipsis

#### Scenario: Without the option no preview is drawn

- @e2e exclude covered by tests/inbox-split-item-preview.spec.mjs (node) and PortalInboxSplitLayoutTest::testTheItemPreviewIsOnOnlyForTrue (phpunit)
- **GIVEN** a portal whose `inboxSplit` has no `itemPreview`, or one that is not `true`
- **WHEN** its inbox lists conversations
- **THEN** no preview line is drawn and the rows keep their earlier layout
