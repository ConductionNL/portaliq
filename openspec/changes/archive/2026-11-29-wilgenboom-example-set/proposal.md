# Proposal: wilgenboom-example-set

## Why
learniq's change learner-list-and-page-follow-the-boards (T6) needs the conversation the pupil-page board wilgenboom/LqDetail draws: Fatima Hulstkamp's question about Vera's topography and Meester Daan's answer. That conversation lives in portaliq's messageThread and guardianMessage, and no school set seeded portaliq. Decision 29 Nov 2026 (coordinator, delegated by Ruben, option (a)): a new OpenRegister example set 'wilgenboom' with portaliq's part in `lib/Settings/example-sets/wilgenboom.json`, installed after learniq's po set, like zuiddrecht.

## What changes
- `lib/Settings/example-sets/wilgenboom.json`: portaliq's fragment with the thread and its two messages.
- A unit test that the fragment reads as the board.

## Impact
Example data only; no code path changes. Depends on the OpenRegister master file `wilgenboom.json` (integrator PR) for `occ openregister:example-set:install wilgenboom`.
