# Proposal: the-chosen-time-names-the-button

## Why

After a-message-carries-its-answer-form, the mentor's message on board vaartveld/Berichten still differed from the board in two ways. The button read "Deze tijd boeken" where the board names the chosen time ("Dinsdag 16:30 uur vastleggen"). And the optional note box of the booking action showed in the message, where the board draws only the times and the button.

## What Changes

- An action MAY declare `choiceSubmitLabel`, a string with a `{choice}` place. Once the form's `timeChoices` question has an answer, the button reads it with the chosen time's weekday and clock time filled in. Before that it reads `submitLabel`. Portaliq drops a `choiceSubmitLabel` without its place.
- An inbox collection with a `formAction` MAY name `formFields`, the action's fields the message asks. The other optional fields are hidden in the message, and a required field always shows. Portaliq keeps only fields the action whitelists.
- learniq: the booking's `choiceSubmitLabel` 'Book {choice}' (nl '{choice} vastleggen'); the mentor notice asks only `slotId`.
