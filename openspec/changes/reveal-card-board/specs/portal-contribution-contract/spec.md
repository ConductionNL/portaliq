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

#### Scenario: The steps of the handover
- **GIVEN** the open card
- **THEN** a step row reads "Read it", "Show" and "Confirm", with "Read it" done and "Show" marked as the current step (board conduction/PtCredentialReveal)
- @e2e exclude covered by tests/sensitive-reveal-card.spec.mjs 'the card names the three steps of the handover and marks the current one' (node render); the signed-in dialog needs a client stack

#### Scenario: The client confirms the value is saved
- **GIVEN** the open card, with the box "I saved it in a password vault, not in mail, chat or a document." unticked
- **WHEN** the client presses "I saved it"
- **THEN** nothing happens: the button is disabled and the values stay shown
- **WHEN** the client ticks the box and presses "I saved it"
- **THEN** the card drops the values, tells the page it was hidden and that the client confirmed
- @e2e exclude covered by tests/sensitive-reveal-card.spec.mjs '"I saved it" hides the values and tells the page only once the box is ticked' (node mount); the signed-in dialog needs a client stack

### Requirement: The reveal card shows the sender's note and the trail

A sensitive action's answer MAY carry a `note` (`author`, `text`, the text at most 500 characters) and a
`trail` (up to five labels, the last being the page the client is on). The card SHALL draw the note above the
progress bar, titled "Note from <author>" (or "Note" without an author), and the trail as a breadcrumb
above the step row, marking the last label as the current page. An answer without them SHALL draw neither.
The note and the trail are text only and are dropped with the values when the card hides.

#### Scenario: A note and a trail on the card
- **GIVEN** an answer with the note "Alleen lezen op het register Zaken." from Noor de Vries and the trail "Toegangsgegevens", "API-sleutel OpenRegister"
- **WHEN** the card opens
- **THEN** the card shows "Note from Noor de Vries" with that text, and a breadcrumb whose last label is the current page
- @e2e exclude covered by tests/sensitive-reveal-card.spec.mjs (node render); the signed-in dialog needs a client stack

#### Scenario: An answer without a note or a trail
- **GIVEN** an answer with values only
- **WHEN** the card opens
- **THEN** it draws no note and no breadcrumb, as before
- @e2e exclude covered by tests/sensitive-reveal-card.spec.mjs (node render); the signed-in dialog needs a client stack
