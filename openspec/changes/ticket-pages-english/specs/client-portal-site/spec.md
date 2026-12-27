## ADDED Requirements

### Requirement: A ticket page reads in the page language

The ticket page of mijn-conduction MUST show the words it can word itself in the page language: the conversation heading, the reply field's label, and the Details block's labels (Number, Priority, Handler, Followers, Agreement) and priority descriptions. In Dutch every word MUST read as before.

#### Scenario: Ticket page in English
- GIVEN a signed-in ticket page opened with `lang=en`
- WHEN its blocks are read
- THEN the conversation heading, the reply field label, the Details labels and the priority description are English
- @e2e exclude covered by tests/mijn-conduction-ticket-english.spec.mjs (node) until the signed-in render

#### Scenario: Dutch unchanged
- GIVEN the same page in Dutch
- WHEN it is read
- THEN every label reads as before
- @e2e exclude covered by tests/mijn-conduction-ticket-english.spec.mjs (node)
