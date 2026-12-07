## ADDED Requirements

### Requirement: The button may name the chosen time

An action MAY declare `choiceSubmitLabel`, a text with a `{choice}` place. When the form has a `timeChoices` question with an answer, its submit button SHALL read that text with the chosen time's weekday and clock time in the site's language in the place. Without an answer the button SHALL read the action's `submitLabel`. Portaliq SHALL drop a `choiceSubmitLabel` that is not a text with the place.

#### Scenario: Tuesday half past four
- **GIVEN** the booking declares `{choice} vastleggen` and Fenna chose Tuesday 16:30
- **WHEN** the message's form is drawn in Dutch
- **THEN** the button reads "Dinsdag 16:30 uur vastleggen" (board vaartveld/Berichten)

### Requirement: A message may ask only some of its form's fields

An inbox collection with a `formAction` MAY name `formFields`, the fields of that action the message asks. Portaliq SHALL keep only fields the action whitelists. The message SHALL hide every other optional field of the form and SHALL always show a required one.

#### Scenario: The note stays on the booking page
- **GIVEN** the mentor notice names `formFields: [slotId]` and the booking also has an optional note
- **WHEN** Fenna opens her Berichten
- **THEN** the message asks only the time, and the booking page still asks the note
