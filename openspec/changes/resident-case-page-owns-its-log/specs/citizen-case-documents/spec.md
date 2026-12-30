## ADDED Requirements

### Requirement: The portal records a resident's document download and refuses an internal document

The portal SHALL write a download record for every document it serves or refuses, and SHALL answer 403 for a document of the case that is not public.

#### Scenario: A download is recorded
- **GIVEN** a resident with a case that has a public document
- **WHEN** she downloads it through the portal
- **THEN** the portal writes a download record with the actor as a pseudonymous subject reference, the document id, the time and the result `served`

#### Scenario: An internal document is refused
- **GIVEN** a document of her case that is not marked public
- **WHEN** she opens it by a saved URL
- **THEN** the portal answers 403, serves nothing, and writes a download record with result `refused`

### Requirement: The case page draws its timeline, deadline and empty list

#### Scenario: The timeline and the deadline
- **GIVEN** a case with public timeline entries and a deadline
- **WHEN** the resident opens it
- **THEN** the portal draws the steps and the remaining time, turns the warning colour five days before the deadline, and shows the overdue state with a "Vraag om uitleg" action, as board portaliq/CaseOverdue draws it

#### Scenario: No cases
- **GIVEN** a resident without cases
- **WHEN** she opens the case list
- **THEN** the portal shows its empty-list text
