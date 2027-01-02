# Proposal: portal-written-decision-answer

Tracking: ConductionNL/portaliq#6042. Depends on ConductionNL/decidiq#3651.

## Why

A member of a body gets a mailed link to answer a written decision. The link must open a page on the portal where they read the decision and answer, without opening Nextcloud.

## What changes

- A contributing app may declare `answerLink: { path, params, read, show }` on a member action. The path `/<path>/<value>/<value>` opens the answer page: the values fill `params` in order, `read` names the action that fills the page, `show` lists the fields it prints.
- The page reads through the `read` action, prints the declared fields, and offers the answer action's options as buttons. After an answer it reads again, so the tally shows. A refusal (403) or a closed round shows a plain sentence and no buttons.
- The site holds no knowledge of any one app. decidiq declares its link (`written-answer/{roundId}/{token}`) on `answerWrittenRound` in a follow-up in decidiq.

## Out of scope

- The identity check: decidiq compares the signed `nextcloudUser` claim with the token's member (portaliq#6079).

## ADRs

ADR-109 (shared runtime), ADR-017 (generic widgets), ADR-005 (authorisation on the server).
