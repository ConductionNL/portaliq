## ADDED Requirements

### Requirement: A resident may start a conversation from the inbox
The inbox page SHALL open the call to action a page-head button names when a contribution declares it
as an endpoint action: a form with a subject and a message, both required, sent through the portal's
endpoint forward; on success the inbox SHALL reload and say the message was sent.

#### Scenario: Fatima writes to her team
- GIVEN mijn-conduction's messages head carries "Nieuw bericht" for pipelinq's `sendMessage`
- WHEN Fatima fills in a subject and a message and sends it
- THEN the message is forwarded to pipelinq and the inbox reloads
- @e2e exclude covered by tests/inbox-new-message.spec.mjs (node) until the signed-in render

#### Scenario: Fatima sends an empty form with a screen reader
- GIVEN Fatima opened "Nieuw bericht" and focus moved to the subject field
- WHEN she sends it with the subject empty
- THEN the subject field is marked invalid and is described by the error line, which is announced
- AND opening a single message closes the new message, so the page holds one task at a time
- @e2e exclude tests/inbox-new-message.spec.mjs (node) renders the form and checks `aria-invalid` and `aria-describedby` before and after a failed send, the focus call on open and the close on opening a message; the browser's focus and the screen reader's announcement wait for the signed-in render (task 2.1)
