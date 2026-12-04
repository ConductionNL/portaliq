# Proposal: choices-from-the-accounts-own-records

## Why

Board zuidwaard/PtFault draws "Storing melden" in Mijn Zuidwaard: Wilma
Brands, signed in, first picks which of her installations has the fault,
each as a card with its address line and a status ("in gebruik", "in
aanbouw"). Her installations are a collection planninq contributes to the
portal. A form could offer a reference list or a product's variants, but
not the signed-in account's own records. The report then lands as a work
item in planninq, which has a place for the installation and the photo but
not a property per question of the form, and a portal file answer is not
the shape OpenRegister stores as a file.

## What changes

- A choice field may name a contributed collection in `options.collection`
  (with `options.app`). The server fills its options at render and again at
  submit with the rows that collection shows the signed-in account, through
  the collection's own scoped read: value the row id, label and second line
  from templates over the row, an optional status badge with its words and
  tone. Without a session, or with no rows, the field offers and takes
  nothing.
- A choice card may carry a badge beside its label.
- A binding's destination may name `summaryAt`: the answers its schema has
  no property for are written there as "Label: answer" lines, file answers
  as their names. A file answer bound for a file property travels as its
  data address, so OpenRegister stores it as a file of the object.

## Impact

- `lib/Service/Intake/AccountRecordChoices.php` (new),
  `PortalIntakeController` (fills the options on the form and on submit).
- `lib/Service/Intake/DestinationAnswerFit.php` (new), `DestinationIntake`
  (submit and the publish check fit the answers the same way).
- `src/site/components/forms/ChoiceCards.vue` (the badge).
- Nothing here names an app or a procedure. The Mijn Zuidwaard fault form
  is configuration in the zuidwaard example set.
