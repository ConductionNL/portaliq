# A messages block may keep its reply form open under the conversation

## Why

Board conduction/PtTicket draws the reply form under the conversation, always
open: a label 'Je antwoord', a text field and 'Verstuur antwoord'. The portal
drew a 'Reageren' button above the conversation that opened the form there.

## What changes

- A portal's `blockLayout` entry for a `messages` block may set `askOpen: true`
  and the form's heading in its own words (`askLabel`, per language in
  `askLabels`).
- With `askOpen` the ask form stands under the messages, open from the start,
  without a button. Cancel and a sent reply leave an empty form in place.
- mijn-conduction sets it on pipelinq's ticket page (organisationRequests).

## Impact

Generic: any app's messages block with an `askAction`. Without the option
nothing changes. Stacked on portal-ticket-conversation-on-the-list (#4580).
