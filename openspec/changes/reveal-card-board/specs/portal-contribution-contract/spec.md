## ADDED Requirements

### Requirement: The reveal card draws the board's head, countdown and foot

The block that shows the values of a sensitive action once SHALL draw one card: a head with the
title, the time the values were shown, the time left and a clock; a progress bar that shortens
with the time left; the values, each with a copy button; and a foot with the hint to store them in
a password vault and a "Hide now" button. The values SHALL stay in the component only, and the
card SHALL hide them at zero, on "Hide now" and when it leaves the page, as before.

#### Scenario: The head and the bar
- **GIVEN** a reveal of two values for 60 seconds
- **WHEN** the card opens
- **THEN** the head reads "This is what you see now, and only now", "Shown at" the time, "Hides in 1:00" and that the sender sees that it was shown, not what is done with it; the clock reads 1:00; the progress bar is full with aria-valuenow 60 of 60
- @e2e exclude covered by tests/sensitive-reveal-card.spec.mjs (node render); the signed-in dialog needs a client stack

#### Scenario: The values and the foot
- **GIVEN** the open card
- **WHEN** it is read
- **THEN** each value stands with its own "Copy <label>" button, and the foot says to paste it into the password vault right away and offers "Hide now"
- @e2e exclude covered by tests/sensitive-reveal-card.spec.mjs (node render); the signed-in dialog needs a client stack
