## ADDED Requirements

### Requirement: The notices card may carry a line under its heading (REQ-SON-001)

The notices widget (`nlOwnNotices`) MUST accept an optional `intro`, one line of the portal's own
words, and MUST show it under the card's heading when it is set. Without an `intro` the card MUST
show no such line. Board: conduction/PtAccount ("Meldingen").

#### Scenario: The account page explains the notices
@e2e exclude covered by the node spec tests/own-notices-intro.spec.mjs
- GIVEN Mijn Conduction's account page sets the notices card's intro
- WHEN a signed-in client opens /account
- THEN the line "Waarover we je een e-mail of sms sturen. De bel in de kop toont alles, wat je hier ook kiest." stands under "Meldingen"

#### Scenario: Without an intro nothing is added
@e2e exclude covered by the node spec tests/own-notices-intro.spec.mjs
- GIVEN a portal whose notices card has no intro
- WHEN a signed-in visitor opens its page
- THEN the card shows its heading and its switches, and no line under the heading
