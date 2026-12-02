# Proposal: staff-screen-for-record-messages

## Why

`site-messages-per-record` lets a parent, pupil or student write to the people a school app names for one of their records (a teacher about Vera, a mentor about an enrolment). The resident side is built: tabs per record, a card per conversation, a reply form and "Nieuw bericht". The staff side is not on screen. A teacher answers only through the staff endpoints (`GET /api/staff/messages/threads`, `GET` and `POST /api/staff/messages/threads/{id}/messages`, `POST /api/staff/messages/threads/{id}/read`), so in practice no teacher sees a parent's message unless the school app happens to show it.

This was task T5 of `site-messages-per-record`. It moves here because it needs a screen design first: no board draws the staff view of these threads yet.

## What changes

- **A staff screen for record conversations** in portaliq's Nextcloud app (the signed-in staff member is the Nextcloud user, as the endpoints already require): the threads the staff member is party to, grouped or filterable by record ("over Vera, Groep 7"), each with who wrote, when, the subject, the start of the newest message and an unread count.
- **Opening a thread** shows its messages and a labelled reply form, and marks it read for the staff member, through the existing staff endpoints. No new endpoint unless the design asks for one.
- **Empty and refused states in words**: no conversations yet; a thread the staff member is not party to is not found.

## Open before building

- The board: a staff "Gesprekken" screen on identity.conduction.nl/screens, drawn next to the Wilgenboom and Vaartveld `Berichten` boards. The drawn board is the UI canon; the spec follows it.
- Where it lives: a page in portaliq's own app navigation, or a widget the school app (learniq) places on its staff dashboard. The proposal assumes portaliq's app, because the threads and the endpoints are portaliq's.

## Not in this change

- Staff starting a conversation about a record (the resident starts it, as in `site-messages-per-record`); group threads stay on `createGroupThread`.
- A push or mail to the staff member on a new message.
- Changes to the resident side.

## Impact

- `src/` (a staff view and its route), reusing `src/shared/portalApi.js` where it fits; no change to `lib/` expected.
- Tests: node specs for the view's logic, Playwright for the screen once it exists.
