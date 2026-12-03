# Tasks: account-for-a-register-object

- [x] **T01**: `ObjectAccountService::provision()` (REQ-PIS-OBJ-001): read as the clerk, name, portal organisation, find-or-create the user, provision, claims; delete a created user on refusal
  - PHPUnit `tests/Unit/Service/Identity/ObjectAccountServiceTest.php`
- [x] **T02**: `ObjectAccountController::create()` and route `POST /api/accounts/for-object`: right check, status per refusal, the clerk's sentence (en, nl)
  - PHPUnit `tests/Unit/Controller/ObjectAccountControllerTest.php`
- [x] **T02b**: `GET /api/accounts/for-object` and the setting `object_account_portal` (REQ-PIS-OBJ-002)
  - PHPUnit `ObjectAccountServiceTest::testTheConfiguredPortalMustBePublished`, `ObjectAccountControllerTest`
- [x] **T03**: Strings in `l10n/` (en, nl)
- [x] **T04**: Live: dossiq's organisation page action creates Fenna's account; she signs in through "Met een account" (live NC34 + PostgreSQL 16, 2026-12-03: done)
