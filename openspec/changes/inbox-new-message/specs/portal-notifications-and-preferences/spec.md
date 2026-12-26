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
