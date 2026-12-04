# portal-intake-form Delta: binding-stamps-the-sessions-party

## ADDED Requirements

### Requirement: A binding may name the field that holds the session's party

A form binding's destination MAY declare `partyField`, a property of the destination. On a submit by a signed-in session the portal SHALL write the party that session files for into it: `kvk:<8 digits>` for an eHerkenning session carrying its company's number, else `subject:<subjectRef>`. It SHALL write nothing there for an anonymous visitor or for a desk employee filling in the form for an applicant.

#### Scenario: A company's form files as the company
@e2e exclude covered by PortalIntakeControllerTest
- **GIVEN** a binding into dossiq's case with `partyField: portalParty`
- **WHEN** an employee of KVK 12345678 signed in with eHerkenning submits the form
- **THEN** the case's `portalParty` is "kvk:12345678"

#### Scenario: The desk employee is not the party
@e2e exclude covered by PortalIntakeControllerTest
- **GIVEN** the same binding, allowing staff
- **WHEN** a desk employee submits it for a resident
- **THEN** the case carries no `portalParty` from the employee
