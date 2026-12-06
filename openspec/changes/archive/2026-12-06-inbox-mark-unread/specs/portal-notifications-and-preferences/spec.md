## ADDED Requirements

### Requirement: A resident may mark a message unread again
The portal SHALL let a resident set one of their own inbox messages unread again, with the guards
of mark-read: an inbox collection the subject may read, its trust level re-checked, and a write of
only `read: false` on the subject's own row (another resident's message, or none, answers 404). An
inbox collection that keeps its own read date SHALL refuse with 409 and write nothing. A split inbox
whose portal sets `inboxSplit.markUnread` SHALL offer "Markeer als ongelezen" on a read open message.

#### Scenario: Fenna marks the confirmation unread
- GIVEN mijn-kvk sets `markUnread` and Fenna has read "Bevestiging van je inschrijving"
- WHEN she chooses "Markeer als ongelezen"
- THEN the message is unread again and the Nieuw tab counts it

#### Scenario: an app inbox with its own read date
- GIVEN an inbox collection that names `messageFields.readAt`
- WHEN a resident asks to mark one of its messages unread
- THEN the answer is 409 `unread_not_supported` and nothing is written

### Requirement: The message a split inbox opens by itself may count as read
A split inbox whose portal sets `inboxSplit.readOnOpen` SHALL mark the message it opens by itself
read, as it does for a message the resident chooses. Without the option it SHALL stay unread until
chosen.

#### Scenario: Mijn KVK opens the newest unread message
- GIVEN mijn-kvk sets `readOnOpen`
- WHEN Fenna opens Berichten
- THEN the newest unread message opens, counts as read, and offers "Markeer als ongelezen"
