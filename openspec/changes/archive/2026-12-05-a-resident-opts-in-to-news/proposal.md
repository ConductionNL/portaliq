# A resident opts in to news

## Why

Board zuidwaard/PtMessages ("Zo houden we je op de hoogte") asks for a news opt-in next to the
e-mail choice per new message. Ruben decided (5 Dec 2026, coordinator queue, answer to
helper-pipelinq-1): build only what sends, the e-mail toggle per new message (exists) plus a news
opt-in kind; the board's SMS row is not built until an SMS transport exists.

## What changes

- A third notice kind, `news`. An app's rule key whose last part is `news` (`pipelinq.news`) is of
  this kind; it reaches the resident through the existing path (a `portalMessage` with that rule key,
  sent only when the app declares the key).
- News is off until the resident switches it on: a missing choice means off, unlike the other kinds.
- The e-mail says it is news from the organisation and links to it; no content.
- The inbox's notification settings show a News row only when an app on the portal declares a news
  rule, so the page never offers a choice that sends nothing.

## Out of scope

- SMS, and an appointment reminder a day before (no SMS transport, no reminder kind in the fleet).
- Which app sends news and when: pipelinq's side is its change client-messages-in-the-customer-portal T07.
