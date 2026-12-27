## ADDED Requirements

### Requirement: The inbox line under the heading appears once

A site whose inbox page head carries a lede MUST NOT also set the inbox split's intro, so the line under the heading is shown once. mijn-conduction's inbox MUST show "Gesprekken met je team bij Conduction. Tickets hebben hun eigen gesprek." once in Dutch and "Conversations with your team at Conduction. Tickets have their own conversation." once in English, as board conduction/PtMessages does.

#### Scenario: Fatima opens her inbox
- GIVEN Fatima el Idrissi is signed in to mijn-conduction
- WHEN she opens Berichten in Dutch or in English
- THEN the line under the heading appears once, as the page head's lede
- @e2e exclude covered by tests/site-inbox-split.spec.mjs (node) and the signed-in render of 26 December 2026
