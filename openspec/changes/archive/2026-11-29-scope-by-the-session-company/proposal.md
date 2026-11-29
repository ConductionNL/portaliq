# Proposal: scope-by-the-session-company

## Why

An employer signs in to the portal with eHerkenning for a company. The session carries that company's KVK number as a signed claim (`kvk`, change `site-mandates-the-represented-manage` D8), but a contributed collection can only be scoped by the subject's own reference or by a claim stored on the subject's `portalAccount` (contract v2, A4). The KVK number is never stored on the account, so a collection cannot show "the invoices of the company I sign in for".

shillinq's employer audience (shillinq#3409) needs exactly that for learniq's academy invoices (`academy-invoices-on-the-portal` T3). The decision of 29 Nov 2026 (FINISH-ORDER DECISIONS, b-shillinq 04:24:23Z, option (a)) settles the design: portaliq adds a session-claim scope source, read only from the verified eHerkenning session and failing closed when absent, and the KVK number reaches the pay receiver in the forward assertion.

## What Changes

- A collection or an action MAY declare `scopeClaim: "session.kvk"`. Its scope value is the KVK number of the verified session that makes the request, never a stored claim and never client input.
- A session without a KVK number (DigiD, Yivi, e-mail link, Nextcloud sign-in, a background job with no session) resolves it to nothing: a read answers zero rows and an action does not forward (the existing fail-closed path).
- A forward of an action that declares it carries one extra assertion claim `kvk` with that number, as every declared scope claim already does.
- `session` is no app id: `session.<name>` names a session claim. Only `kvk` is defined; any other `session.<name>` resolves to nothing.

## Not in this change

- Scoping by the branch number of a branch session (`branch` stays reserved).
- Storing the KVK number on the portal account.
- shillinq's side (the employer manifest's `salesInvoices` via `CustomerMaster.kvkNumber`, and the pay receiver resolving the customer by `kvk`): built in shillinq on top of this change.
