# Proposal: reveal-card-board

## Why

Board PtCredentialReveal (conduction and commonground) draws the value a client sees once as one
card: a dark head with the title "Dit zie je nu, en alleen nu", the time it was shown and the
countdown, a progress bar that runs down, the values each with a copy button, and a foot with the
password vault hint and "Verberg nu". The reveal block drew a warning line, the values and a
primary button. Story portaliq#5233.

## What changes

- `SensitiveReveal.vue` draws the board's card: head with a lock hex, title, "Getoond om {time}",
  the time left, "Wij zien dat je het getoond hebt, niet wat je ermee doet." and a monospace clock;
  a progress bar over the time left; the values as before; a foot with the vault hint and "Verberg nu".
- Five new strings in nl, en, de and fr (the site bundle and the shared catalogues).
- The component stays generic: every sensitive action's reveal gets the card, in both portals.

## Not in this change

The breadcrumb, the step row (Lezen, Tonen, Bevestigen), the note from the sender and the
"Bevestig dat je het hebt opgeslagen" step are page blocks around the card, and the signed-in render
check at 1440 and 390 px needs the reference stack. They stay on portaliq#5233.
