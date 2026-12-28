# example-set-lars-gathers-documents Specification

## Purpose
The Zuiddrecht example set: Lars de Koning gathered the documents of the Lindelaan Woo case.

## Requirements

### Requirement: Lars de Koning gathered the Lindelaan documents

The Zuiddrecht fragment SHALL assign the completed task "Stukken opvragen bij Mobiliteit en verkeer" on `woo-fietspad` to Lars de Koning, and SHALL record him as the one who completed it.

#### Scenario: The case history
- **GIVEN** the set is installed
- **WHEN** a handler opens the Lindelaan case's tasks
- **THEN** "Stukken opvragen bij Mobiliteit en verkeer" SHALL show as done by Lars de Koning
- @e2e exclude covered by tests/Unit/Settings/ZuiddrechtLarsGathersDocumentsTest.php::testLarsGatheredTheDocuments (phpunit)
