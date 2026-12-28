## ADDED Requirements

### Requirement: An app action may be asked on a page of its own

A portal site MAY place an action-form block on a page. The block SHALL show one card per field
the app's action declares, in the declared order: a choice field as radio cards (label and hint
each), a text field as a textarea with its warning, a multi-choice as checkboxes. It SHALL post
only the declared fields to the app's action through the forward, SHALL show the app's refusals
under the field they name, and SHALL keep the form open on every refusal. Its cancel link SHALL
return to the page it names.

#### Scenario: PtCredentialRotate
- **GIVEN** board commonground/PtCredentialRotate and a client employee signed in to mijn-commonground with one handed-over item
- **WHEN** the rotate step of that item is opened at 1440 px in Dutch and in English
- **THEN** its head, blocks, labels and order match the board, with every figure read from keepiq's credentialHandovers and none made up
- @e2e exclude pending: the render check needs a signed-in client on a reference stack (portaliq#5382)

#### Scenario: Reason and urgency are sent
- **GIVEN** the rotate page with reason "Iemand is vertrokken" and urgency "Vandaag" chosen and a note typed
- **WHEN** the employee presses "Rotatie aanvragen"
- **THEN** keepiq's `requestCredentialRotation` receives `itemId`, `reason`, `urgency`, `note` and `notify` and nothing else
- @e2e exclude the forward and its fields are covered by the node spec tests/contact-form.spec.mjs ("the rotation request is forwarded with the item from the address and the typed answers only")

#### Scenario: Phone width
- **GIVEN** the same page at 390 px wide
- **WHEN** it is compared with its Phone board where one is drawn
- **THEN** it matches, the aside stands below the form, and nothing overflows the screen
- @e2e exclude pending: the render check needs a reference stack (portaliq#5382)
