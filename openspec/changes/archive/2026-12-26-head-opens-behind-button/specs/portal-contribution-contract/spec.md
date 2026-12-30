# Delta: portal-contribution-contract (head-opens-behind-button)

## ADDED Requirements

### Requirement: a behind-button form whose action the page head carries draws no button of its own

When an action block keeps its form behind a button (`behindButton`) and a button of the page's
head names the same call to action, the portal MUST NOT draw the block's own button: the head
button opens the form, and cancelling the form closes it. A behind-button block whose action no
head button names keeps its own button.

#### Scenario: Nieuw ticket shows once on the Tickets page
@e2e exclude covered by tests/page-heads.spec.mjs 'the head opens a behind-button form whose action it carries' (node): the rule, the ActionBlock template condition and Mijn Conduction's head and layout entry.
- GIVEN Mijn Conduction's Tickets page head carries "Nieuw ticket" (action `createRequest`)
- AND the page's `createRequest` form is kept behind a button
- WHEN a client opens Tickets
- THEN "Nieuw ticket" shows beside the title only, not again under the tickets card
- AND pressing it opens the form
