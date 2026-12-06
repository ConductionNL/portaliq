## ADDED Requirements

### Requirement: A choice field may show its options as a radio list

A form field with options MAY declare `display: radios`. The form block SHALL then draw the field as a fieldset whose legend is the question, with one radio button per option and the option's words (`optionLabels`, or an option object's `label`) beside it. The form SHALL send the stored value.

#### Scenario: A visitor says how the home is heated now
@e2e exclude A rendering rule; tests/quote-form-fields.spec.mjs mounts the block and asserts the fieldset, the radios and their words.

- **GIVEN** the Zuidwaard quote form's field `verwarming` with `display: radios` and four options
- **WHEN** a visitor opens the form
- **THEN** "Hoe verwarm je nu?" is the legend of a fieldset with four radio buttons, "Cv-ketel op gas" first
- **AND** no select and no cards are drawn for it

### Requirement: A field may be one tick

A form field MAY declare `type: checkbox`. The form block SHALL draw one checkbox with the field's label as the sentence beside it, without the "(niet verplicht)" suffix, and start it unticked. The answer SHALL be true or false; the server SHALL accept any value for it and store it as a boolean, the review SHALL show "Ja" (English "Yes") for a ticked box, and the confirmation mail SHALL leave an unticked box out.

#### Scenario: A visitor asks for the ISDE amount too
@e2e exclude A rendering and storing rule; tests/quote-form-fields.spec.mjs asserts the checkbox and its label, tests/Unit/Service/Intake/PortalFieldChecksTest.php the stored boolean.

- **GIVEN** the Zuidwaard quote form's field `isde` of type checkbox
- **WHEN** a visitor ticks it and sends the form
- **THEN** the lead's intakeAnswers hold `isde: true`

### Requirement: A step may close with a note

A form step MAY declare `note: {title, text, items}`. While that step is open, the form block SHALL show the note under the step's questions: the title as a heading, the text as a paragraph and the items as a bulleted list (board zuidwaard/PtQuote, "Goed om te weten"). A note with no words SHALL not be shown.

#### Scenario: Good to know under the first step
@e2e exclude A rendering rule; tests/quote-form-fields.spec.mjs asserts the note's heading and lines on the first step and its absence on the review.

- **GIVEN** the Zuidwaard quote form whose first step has a note "Goed om te weten" with four lines
- **WHEN** a visitor is on that step
- **THEN** the note shows under the questions with its four lines
- **AND** on the review step it does not show
