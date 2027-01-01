## MODIFIED Requirements

### Requirement: The staff conversations page shows the staff member's record threads and lets them reply
The page is a manifest `chat` page over the staff messaging endpoints.

#### Scenario: The page is manifest config
- **GIVEN** the page `RecordConversations` on `/conversations`
- **WHEN** it loads
- **THEN** the manifest declares it as `type: "chat"` and `RecordConversationsView` is no longer a routed `type: "custom"` page

#### Scenario: A staff member replies in a thread
- **GIVEN** a thread the staff member takes part in
- **WHEN** they send a message from the chat page
- **THEN** the reply is stored through the staff post route after the participation check

#### Scenario: A thread of someone else
- **GIVEN** a thread id the staff member does not take part in
- **WHEN** the chat page asks for its messages
- **THEN** the answer is 404 and the shared not-found state shows
