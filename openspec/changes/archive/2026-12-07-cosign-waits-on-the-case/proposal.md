# Proposal: cosign-waits-on-the-case

## Why

A form that needs a second signature still holds the submission in portaliq's own queue
(`portalIntakeSubmission`, state `awaiting-cosign`) until the co-signer answers, and delivers it
only then. Decisions 179, 181 and 271 put every submission straight into its destination: the case
is created at once and waits on what the form asked for in `case.intakeObligations`, which dossiq
places, settles and lapses (dossiq `obligations-placed-at-intake`). What was missing is who may
settle: the form names the co-signer by name and e-mail, not by portal subject, so at submit there
is no `holderSubject` to write (helper-dossiq-3, 2 Dec 19:21Z BLOCKED).

Ruben decided on 3 Dec 2026 (coordinator ANSWER 09:01:19Z, option a): a one-time-code claim. The
entry carries `claimDigest`, the sha256 of the code portaliq already mails the co-signer; dossiq's
settle takes `code`, and while the entry has no holder the first subject with the matching code
becomes it (never the case's own subject). Same assurance as before (mailed code plus the
co-signer's own DigiD), no portal queue, no BSN of a third person in the submission.

## What changes

- **Submit**: when the binding needs a co-signer and its destination declares `intakeObligations`,
  the submit writes one entry (`kind` from `cosign.kind`, default `cosign`; `title` from
  `cosign.title`; `holderName`, `holderEmail`, `dueAt` after `cosign.deadlineDays`, default 14;
  `state: awaiting`; `claimDigest`) and creates the case at once. The invitation link names the
  case and the kind beside the code (`#cosign=<code>&case=<id>&kind=<kind>`). The submitter reads
  the case's reference and the waiting line, as before.
- **Co-sign page**: a link that names a case opens, signs and refuses through dossiq's
  `POST /api/portal/obligations/open|settle` (dossiq#7948), server to server with the co-signer's
  signed `X-Portal-Subject` assertion and the code. The address is the app setting
  `cosign_obligation_endpoint`, default `/index.php/apps/dossiq/api/portal/obligations`.
- **Lapse and refusal**: dossiq's daily job lapses the entry and the case shows the state;
  portaliq's `CosignDeadlineJob` keeps running only for requests the portal still holds.
- **Fallback**: a destination without `intakeObligations` kept the portal hold, and invitations
  already sent (a link without a case) kept working until those requests were answered or lapsed;
  the hold went with `submit-creates-the-case-directly` 4.3 (T05, 7 Dec 2026: the demo-host drain
  read zero). Since then such a submit is refused as `cosign_unavailable`.

## Impact

portaliq only; needs dossiq#7948 (merged). No register change in portaliq. The submitter is no
longer mailed when a co-signer refuses or lets a request on a case lapse: the case shows it, and a
mail from the case app is dossiq's to add.
