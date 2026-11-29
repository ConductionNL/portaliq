# Tasks: activity-staff-side-lives-in-learniq

- [x] 1. Remove the staff activity routes except `contributions` from `appinfo/routes.php` and `openapi.json`. Verify: `OpenApiDocumentTest`.
- [x] 2. `ActivityController` keeps only `contributions`; remove `ActivityDraft`, `ActivityRoster`, `ActivityAttendanceService`, `AttendanceMark` and `ActivitySignupService::setSupervisors()` with their contracts, registrar aliases and tests. Verify: `ActivityControllerTest`, `ActivitySignupServiceTest`, `StaffAuthoringGoldenTest` (re-recorded: only the removed calls leave it).
- [x] 3. The spec points the open-with-consent rule and the more-supervisors scenario at learniq.
