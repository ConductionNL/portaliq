## ADDED Requirements

### Requirement: An action whose window has not started is not listed

When an action declares `onCase.window` and the case holds no value for the window's `from` field, the server MUST
leave the action out of the case's `caseActions`, so the case page shows neither its button nor its closed sentence.
The create route MUST still refuse a submission of that action with 409 `case_action_closed`.

#### Scenario: A running case without a decision
@e2e exclude PHPUnit CaseActionsResolverTest; checked live on the Zuiddrecht example site
- GIVEN case 2026-0082, in behandeling, with no `decisionSentAt`
- WHEN Sanne opens the case page
- THEN neither "Bezwaar maken" nor "De termijn voor bezwaar is voorbij" is shown
