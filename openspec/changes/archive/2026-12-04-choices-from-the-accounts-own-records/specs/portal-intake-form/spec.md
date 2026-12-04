## ADDED Requirements

### Requirement: A destination may keep the answers it has no place for as one summary (REQ-DAS-001)

A binding's destination MAY name `summaryAt`, a property of the destination. On submit, and in the check before a binding is published, each answer whose property the destination schema does not declare SHALL be left out of the mapping and written as a line "Label: answer" into `summaryAt`, an option as its words and a file answer as its file names. An answer whose property the schema declares SHALL be written as before. A file answer whose property is a file SHALL be sent as the data address of its first file, and one whose property is a list of files as the data addresses of all its files, so the destination stores them as files. Without `summaryAt` only the file rule applies.

#### Scenario: A fault report becomes a work item
@e2e exclude PHPUnit DestinationAnswerFitTest
- **GIVEN** a form bound to planninq's task with `summaryAt: description`
- **WHEN** Wilma reports "De omvormer geeft een foutmelding" with code "Grid fault 32" and a photo
- **THEN** the task's installation is the one she chose, its photo is stored as a file of the task
- **AND** its description reads "Wat is er mis?: De omvormer geeft een foutmelding" and "Foutcode op het display: Grid fault 32" on lines of their own
