# A create action may run a row action on the record it wrote

## Why

Board vaartveld/HandIn ("Mijn Zuiddrecht: werk inleveren") ends the hand-in form with two buttons,
"Inleveren" and "Bewaren als concept", and the sentence "Na Inleveren ziet mevrouw Kramer je werk
meteen. Een concept ziet alleen jij, tot je het inlevert." A pupil's hand-in is a record that starts
as a draft and is handed in by a lifecycle step the app runs (learniq's `handIn` row action). Today a
create action has one button, so the form can only write the draft; handing it in takes a second
press on the list below. The form's own "Inleveren" cannot do what it says.

The same shape returns elsewhere: a request saved as a concept or sent at once, a reply kept or
posted. It is one generic contract key, not a learniq special.

## What changes

- A `type: create` action may declare `followUp: {action, collection, skipLabel, note?}`
  (CreateFollowUpKeys; kept whole or dropped whole, plain identifiers, texts of at most 300 characters,
  never the action itself).
- The site's form (SchemaForm): the submit button creates the record and then runs the row action
  `action` on it through `collection`, with the ordinary row-action forward (the server reads the new
  record under the collection's scope and checks `rowWhen`). A second button labelled `skipLabel`
  creates the record only. `note` stands under the buttons. On a form with steps both sit on the
  review.
- A follow-up that does not go through keeps the record as written and says "Opgeslagen, maar de
  volgende stap is niet gelukt. U kunt die vanuit de lijst nog doen."

## Out of scope

- A follow-up on an endpoint action, and more than one follow-up.
