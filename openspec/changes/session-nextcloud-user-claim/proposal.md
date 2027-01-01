# An endpoint action can scope by the signed-in Nextcloud account

## Why
decidiq's `answerWrittenRound` portal action (ConductionNL/decidiq#3651, REQ-DKPORT-007) must accept an answer only when the signed-in portal identity is the member's own Nextcloud account, and must never take a Nextcloud user id from the client. The forward's signed assertion carries no such fact today: the only session claim is `session.kvk`. Story ConductionNL/portaliq#6079.

## What changes
- A new session claim, `session.nextcloudUser`: the Nextcloud user id of a session signed in with the resident's own Nextcloud account (provider `nextcloud`), and nothing for any other session.
- An endpoint action declaring `scopeClaim: "session.nextcloudUser"` forwards with the extra assertion claim `nextcloudUser`, through the existing scope-claim path; a session without it does not forward.
