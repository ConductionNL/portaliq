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

### Requirement: A form may word its buttons

A portal's `form` (and a messages block's `askForm`) MAY word the action's own button with `label` and its submit button with `submitLabel`, each per language under `labels` and `submitLabels`. The action keeps its own words where the form gives none.

#### Scenario: The reply buttons in English
- GIVEN the ticket page's reply form worded with `label`, `submitLabel` and their English forms
- WHEN the page is opened with `lang=en`
- THEN the action's button reads "Reply" and its submit button "Send reply"
- @e2e exclude covered by tests/action-form.spec.mjs and tests/mijn-conduction-ticket-english.spec.mjs (node) until the signed-in render

#### Scenario: A form without button words
- GIVEN a form that words only its fields
- WHEN the action is drawn
- THEN its own button and submit words stay
- @e2e exclude covered by tests/action-form.spec.mjs (node)
