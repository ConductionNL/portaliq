# Contact note on the e-mail address

## Why

Board zuidwaard/PtAccount let Wilma change her e-mail address from the Contact card and promised
a confirmation to the old and the new address. Security review H2 allows a sign-in address change
only by staff or in a session at substantial trust or higher, never in the low e-mail-link session
a Mijn Zuidwaard customer has. Ruben decided on 5 Dec 2026 (option a): the e-mail address stays out
of "Wijzigen", and the Contact note reads "Ander e-mailadres? Bel of mail ons, dan passen wij het
aan." The board was redrawn in design-system#1463.

## What changes

- Mijn Zuidwaard (`lib/Settings/sites/mijn-zuidwaard.json`) gains a portal block note under
  shillinq's `myContact` detail card, in Dutch and English. No code change: portal `blockNotes`
  already draw a note under a contributed detail card.
- site-forms: a scenario that the Contact card's change offers no e-mail address (H2 stands).
- portal-contribution-contract: a scenario for the note under the Contact card.

## Impact

Configuration and specs only. An installed portal keeps its stored declaration; reinstall the
example site (`example-site:remove` + `example-site:install mijn-zuidwaard`) to see the note.
