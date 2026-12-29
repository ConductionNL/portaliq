## ADDED Requirements

### Requirement: The access details page asks for a rotation in the portal's words
The mijn-conduction example site MUST lay out keepiq's `rotateCredential` action on the `credentialHandovers` page behind a button, also in the page head, as one step asking which value, why, how fast and a note, in Dutch and English, offering only the options keepiq declares.

#### Scenario: A client asks for a rotation
- **GIVEN** a client signed in to mijn-conduction whose organisation has a handed-over value
- **WHEN** they press "Vraag rotatie aan" on the access details page
- **THEN** a form asks which value, why, how fast and for a note, and the urgency cards offer only today and the next maintenance window
- @e2e exclude layout declaration; pinned by tests/mijn-conduction-rotation-form.spec.mjs

### Requirement: A form step may carry a note with a short list of lines
A portal's action form step MAY carry a `note` with a title, a text and at most eight lines, each in Dutch and, under `translations`, in other languages. The form draws it after the step's questions. Both mijn portals use it for "Wat er daarna gebeurt" on the rotation form.

#### Scenario: The rotation form says what happens next
- **GIVEN** a client who opened "Vraag rotatie aan"
- **WHEN** the form is shown in Dutch or English
- **THEN** it ends with a note "Wat er daarna gebeurt" or "What happens next" listing four steps
- @e2e exclude layout declaration; pinned by tests/mijn-conduction-rotation-form.spec.mjs and PortalBlockLayoutFormTest

