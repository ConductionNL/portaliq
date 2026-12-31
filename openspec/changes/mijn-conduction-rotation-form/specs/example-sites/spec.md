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


### Requirement: A form step may list who will be told about the request
A portal's action form step MAY carry a `recipients` block: a title, a role, and a line for those no longer listed, each in Dutch and, under `translations`, in other languages. The form draws it as a card that cannot be edited. The card names the contacts that hold the role, the signed-in user first. The names come from the record the form acts on, from the field the block names (`field`, by default `recipients`), as the app that owns the record answers it. The "Wie mag bekijken" aside on the same page reads keepiq's credential handovers the same way, so both name the same people. They never come from the form's own data. A contact who has left the organisation is no longer in that field, so the card does not name them, and the block's line says so. When no contact holds the role, the card says that nobody else will be told. The rotation form on both mijn portals uses the card for "Wie krijgt bericht" with the role `beheer`.

#### Scenario: The rotation form names the people who will be told
- **GIVEN** a client signed in to mijn-conduction whose organisation has two approved contacts with the role `beheer`, the client being one of them
- **WHEN** they open "Vraag rotatie aan"
- **THEN** the form shows a card "Wie krijgt bericht" naming the client first and then the other contact, each with the role, and the line that a departed colleague is no longer listed
- @e2e tests/e2e/mijn-conduction-rotation-recipients.spec.ts

#### Scenario: A departed colleague is not named
- **GIVEN** a contact with the role `beheer` whose link to the organisation was withdrawn
- **WHEN** a client of that organisation opens "Vraag rotatie aan"
- **THEN** the card does not name the withdrawn contact
- @e2e exclude who is listed is decided by keepiq; pinned by keepiq's handover recipients test and tests/action-form.spec.mjs

#### Scenario: Nobody else holds the role
- **GIVEN** a client who is the only approved contact of their organisation, without the role `beheer`
- **WHEN** they open "Vraag rotatie aan"
- **THEN** the card says that nobody else will be told
- @e2e exclude layout of an empty list; pinned by tests/mijn-conduction-rotation-form.spec.mjs
