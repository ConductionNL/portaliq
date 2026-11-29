# Proposal: activity-staff-side-lives-in-learniq

## Why

Decision 286 (3 November 2026) put the staff side of term-long activities in learniq, on board `learniq/LqActiviteiten`. Learniq now serves all of it: the board, open, close, create, supervisors, the roster and attendance (learniq `school-activities-staff-side` and `school-activities-create-close-supervise`, merged 29 November 2026). Portaliq's admin still answered the same staff calls, so there were two staff sides.

The coordinator decided on 29 November 2026 (option (b), delegated by Ruben): once learniq serves them, portaliq drops every staff activity route except contributions, which shillinq raises. Exactly one staff side remains. Nothing is deleted from data.

## What changes

- Removed routes: `POST /api/activities`, `PUT /api/activities/{id}/open`, `PUT /api/activities/{id}/close`, `PUT /api/activities/{id}/supervisors`, `GET /api/activities/{id}/roster`, `PUT /api/activities/{id}/attendance`, and their `/api/v1/` twins in `openapi.json`.
- `ActivityController` keeps only `contributions`.
- The services only those routes used are removed: `ActivityDraft`, `ActivityRoster`, `ActivityAttendanceService` (with `AttendanceMark`) and `ActivitySignupService::setSupervisors()`. The guardian side (feed, sign-up, withdraw, promotion on a withdrawal) is unchanged.
- The `activityOffer`, `activitySignup` and `activityAttendance` schemas and their rows stay as they are; learniq reads and writes them through OpenRegister.

## What this does not do

- No change to the guardian side or to the contribution raise.
- The label of the action `portal.manage-activity` still reads "Create and change activities"; renaming it needs its translations and is left for a later change.
