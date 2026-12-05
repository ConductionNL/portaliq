## ADDED Requirements

### Requirement: An action field may be one tick

An action's field config MAY declare `widget: tick`: the field MUST render as one checkbox with its label as the sentence beside the box, answered `true` when ticked and nothing otherwise, so a required tick MUST be ticked before the form sends. The normaliser MUST keep the widget on any field.

#### Scenario: Ahmed ticks the three statements of his quote
- GIVEN pipelinq's `acceptQuote` declares `statementRead`, `statementTerms` and `statementPayment` as required ticks
- WHEN Ahmed Benali opens quote OFF-2026-0141 in Mijn Zuidwaard and chooses "Akkoord geven"
- THEN the form shows three checkboxes with their sentences and his name as a signature, as board zuidwaard/PtQuoteAccept
- @e2e exclude pinned by `tests/action-field-tick.spec.mjs` and `FieldWidgetNormaliserTest::testATickIsKeptOnAnyField`; checked live on Nextcloud 34 + PostgreSQL 16

