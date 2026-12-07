# Tasks: session-party-reaches-the-case-app

- [x] 1 A create action that names `partyField` gets the session's party written into it
  - Files: lib/Contribution/SessionPartyField.php, lib/Controller/ContributionController.php
  - Test: tests/Unit/Contribution/SessionPartyFieldTest.php
- [x] 2 A company session's case list also reads the collection by its company as the party
  - Files: lib/Service/PortalCaseListReader.php
  - Test: tests/Unit/Service/PortalCaseListReaderTest.php (testACompanySessionListsTheCasesFiledForItsCompany, testNoOtherSessionReadsByTheParty)
