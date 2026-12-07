## Why

Found in the live check of `case-page-tasks-decision-dates-and-next-step` T08 (29 Nov 2026, Zuiddrecht example
site): case 2026-5044 "Verlichting fietspad Lindelaan" is still "In behandeling", has no decision, and the case page
said "De termijn voor bezwaar is voorbij. Neem contact met ons op als u toch bezwaar wilt maken." The objection
window starts at the decision (`decisionSentAt`); with no decision it has not started, so "has passed" is untrue.
REQ-COC-003 already says "Bezwaar maken" is not shown then; the closed sentence still was.

## What Changes

- `CaseActionsResolver::forCase()` leaves out an action whose window has not started: it declares `onCase.window`
  and the case holds no value for the window's `from` field. `window()` is unchanged, so the create route still
  refuses such a submission as closed (409 `case_action_closed`).
- An unreadable `from` value still lists the action as closed with its sentence.
- Tests: `CaseActionsResolverTest::testAnActionWhoseWindowHasNotStartedIsNotListed`; the default-sentence test now
  uses an unreadable date.
