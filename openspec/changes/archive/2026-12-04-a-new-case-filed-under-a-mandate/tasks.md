# Tasks: a-new-case-filed-under-a-mandate

- [x] 1 A create sent under a held mandate that reaches the entity and covers the case type files for the mandate's party; anything else is refused before a write
  - Files: lib/Service/Identity/MandatedFiling.php, lib/Controller/ContributionController.php
  - Test: tests/Unit/Service/Identity/MandatedFilingTest.php, tests/Unit/Controller/ContributionControllerMandateTest.php
- [x] 2 The site sends the mandate the resident acts under on a create
  - Files: src/shared/portalApi.js
  - Test: tests/create-names-its-action.spec.mjs (a create sent while acting under a mandate names the mandate)
