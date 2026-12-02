## ADDED Requirements

### Requirement: The staff thread list names the resident, the record and what is unread

`GET /api/staff/messages/threads` MUST answer every thread the signed-in staff member is party to, newest message first, each with the thread's own fields and: `residentName` (the display name of the portal account of the resident participant, else an empty string), `recordUrl` (the thread's stored record link, else an empty string) and `summary: {unread, lastBody, lastSentAt, lastFromMe}` counted for the staff member (`unread` is the number of messages in the thread that the staff member has not read and did not send; `lastBody` and `lastSentAt` are the newest message as written; `lastFromMe` is whether the staff member sent it). A thread without a `recordRef` (a group thread) MUST still be listed with an empty `recordLabel`.

#### Scenario: A teacher's threads carry who wrote and what is new
- GIVEN Fatima started a thread about Vera's enrolment with Meester Daan and wrote twice after his reply
- WHEN Meester Daan calls `GET /api/staff/messages/threads`
- THEN the thread lists with `residentName` "Fatima El-Amrani", `recordLabel` "Vera, Groep 7", `summary.unread` 2, `summary.lastFromMe` false and `summary.lastBody` the start of her newest message

#### Scenario: A thread of another teacher is not listed
- GIVEN Juf Esra is the only staff party to a thread about Sami
- WHEN Meester Daan calls `GET /api/staff/messages/threads`
- THEN that thread is not in the answer

### Requirement: The staff conversations page shows the staff member's record threads and lets them reply

Portaliq's Nextcloud app MUST have a page `RecordConversations` (route `/conversations`, menu entry "Conversations" under the "My Zuiddrecht" caption, with the number of threads that have unread messages as its counter) drawn to the board `portaliq/PtRecordConversations`. The page MUST show a thread list with, per thread: the resident's name (else the record's words), when the newest message was sent, "about {recordLabel}", the subject (`title`, else the start of the first message), the start of the newest message (prefixed "You:" when the staff member sent it) and a badge with the unread count while `summary.unread` is above zero. The list MUST offer the filters "All", "Unread" and "Waiting for your reply" (threads whose newest message is not the staff member's), each with its count, a choice per record over the records of the listed threads, and a search over resident name, record and subject. Opening a thread MUST show its messages oldest first with day separators, the resident's messages on the left with the sender's name and time and the staff member's own on the right with "Read by {residentName} on {readAt}" when `readAt` is set, a "New since your last visit" separator before the first message the staff member has not read, a labelled reply box "Your reply to {residentName}" with a Send button, a "Mark as read" button, and a link to the record when `recordUrl` is set. Opening a thread MUST call `POST /api/staff/messages/threads/{id}/read` and clear its badge; a sent reply MUST call `POST /api/staff/messages/threads/{id}/messages` and appear in the thread with the box emptied; a refused reply MUST say so in words and keep the text. "Mark all as read" in the page header MUST mark every listed thread with unread messages read. With no threads the page MUST say in words that no resident has written yet; a thread the staff member is not party to MUST show "This conversation was not found" and no messages.

#### Scenario: A teacher opens a parent's thread and replies
- GIVEN Meester Daan's list shows Fatima's thread about Vera with 2 unread
- WHEN he opens it, writes "Dat is goed" and sends it
- THEN the thread was marked read, its badge is gone, the reply is posted to that thread, shows on the right and the reply box is empty

#### Scenario: Filtering on one pupil
- GIVEN threads about Vera, Lotte and Sem
- WHEN Meester Daan chooses "Vera El-Amrani, Groep 7" in the record choice
- THEN only the threads with that `recordRef` are listed and the filter counts follow

#### Scenario: Nothing yet
- GIVEN `GET /api/staff/messages/threads` answers an empty list
- WHEN the page loads
- THEN it says in words that no resident has written yet and shows no thread or reply box

#### Scenario: A thread the teacher is not party to
- GIVEN the page opens a thread id for which `GET /api/staff/messages/threads/{id}/messages` answers 404
- WHEN the thread view loads
- THEN it says "This conversation was not found" and shows no reply box
