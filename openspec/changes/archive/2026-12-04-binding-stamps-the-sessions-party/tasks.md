# Tasks: binding-stamps-the-sessions-party

- [x] 1 A binding that names `destination.partyField` gets the session's party there; not for an anonymous visitor or a desk employee
  - Files: lib/Service/Intake/DestinationMapping.php, lib/Controller/PortalIntakeController.php
  - Test: tests/Unit/Service/Intake/DestinationMappingTest.php (testABindingMayNameTheFieldThatHoldsTheSessionsParty), tests/Unit/Controller/PortalIntakeControllerTest.php (testABindingNamingAPartyFieldGetsTheSessionsParty, testAnEmployeeSendsTheFormForAResidentAndBothAreRecorded)
