# Proposal: staff-screen-for-record-messages

## Why

`site-messages-per-record` lets a parent, pupil or student write to the people a school app names for one of their records (a teacher about Vera, a mentor about an enrolment). The resident side is built: tabs per record, a card per conversation, a reply form and "Nieuw bericht". The staff side is not on screen. A teacher answers only through the staff endpoints (`GET /api/staff/messages/threads`, `GET` and `POST /api/staff/messages/threads/{id}/messages`, `POST /api/staff/messages/threads/{id}/read`), so in practice no teacher sees a parent's message unless the school app happens to show it.

This was task T5 of `site-messages-per-record`. It moves here because it needs a screen design first: no board draws the staff view of these threads yet.

## What changes

- **A staff screen for record conversations** in portaliq's Nextcloud app (the signed-in staff member is the Nextcloud user, as the endpoints already require): the threads the staff member is party to, grouped or filterable by record ("over Vera, Groep 7"), each with who wrote, when, the subject, the start of the newest message and an unread count.
- **Opening a thread** shows its messages and a labelled reply form, and marks it read for the staff member, through the existing staff endpoints. No new endpoint unless the design asks for one.
- **Empty and refused states in words**: no conversations yet; a thread the staff member is not party to is not found.

## Decided with the board (2 Dec 2026)

- The board: [portaliq/PtRecordConversations](https://identity.conduction.nl/screens/board?id=portaliq/PtRecordConversations) (design-system #1324), under "portaliq: ouders en school" next to ParentMessages. The drawn board is the UI canon; the spec deltas in `specs/` follow it.
- Where it lives: a page in portaliq's own app (`RecordConversations`, route `/conversations`, menu "Conversations" under the "My Zuiddrecht" caption with an unread counter), because the threads and the endpoints are portaliq's. The school app only declares where a record opens.
- Two small backend additions the board asks for, both over the existing endpoints: the staff thread list carries `residentName`, `recordUrl` and the same `summary` the resident list has; a collection's `contacts` key may declare `recordLink` (a path of this instance with `{id}`), copied into the thread as `recordUrl` when it starts (messageThread 0.3.0). No new endpoint.

## Not in this change

- Staff starting a conversation about a record (the resident starts it, as in `site-messages-per-record`); group threads stay on `createGroupThread`.
- A push or mail to the staff member on a new message.
- Changes to the resident side.

## Impact

- `src/` (a staff view and its route), reusing `src/shared/portalApi.js` where it fits; `lib/` only for the staff thread list fields and `contacts.recordLink`.
- Tests: node specs for the view's logic, Playwright for the screen once it exists.
