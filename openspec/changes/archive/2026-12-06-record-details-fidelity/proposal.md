# Proposal: record-details-fidelity

## Why
Measured on board kvk/PtCompany (workspace-demo run 47645084928, report 20261206-1140): My details drew the
linked record, but with only three rows of Onderneming and no Vestiging or Activiteiten card. The kvk site's
`detailsRecord` read paths the company schema does not declare (`startedOn`, `mainBranch`, `contact`, ...), and
OpenRegister's magic tables drop an undeclared property on save without an error, so the seed's fields never
landed. The line above the title was missing too: a magic-table entity can carry its moment only in its `@self`
metadata. And two card details differed: the outlined page button let the account ground through, and a card of
notes had no rule under its heading where the board draws one.

## What changes
- `LinkedRecord::dataOf` takes the moment the record changed from the entity, else from its `@self`
  (`updated`, then `created`), as a date or a text.
- The kvk example site's `detailsRecord` reads the company schema's declared properties (`incorporatedOn`,
  `employees`, `establishments.0.*`, `activityCodes`) and the ones dossiq declares for it (`tradeNames`,
  `registrationChannel`, `activityDescription`, `representationNote`, `contactDetails`, `pendingChange`).
- On the account ground an outlined button keeps the card colour also against nlds-app.css (`!important`, as the
  edge and colour rules of the same button).
- A card of notes opens with a rule under its heading, 12px above and below it.

## Impact
Generic: the moment fallback and the note rule apply to any portal with a `detailsRecord` (only the kvk example
site sets one today). The button rule stays inside the opt-in `--nldesign-website-account-ground: on`. Other
portals and sets are unchanged.
