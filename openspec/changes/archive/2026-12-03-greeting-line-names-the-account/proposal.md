# Proposal: greeting-line-names-the-account

## Why

Board kvk/PtOverview opens the business overview with the greeting and, under it, the line
"Je bent ingelogd voor Groenwerk Van Dijk & Zn. VOF, KVK-nummer 90587214." (KVK movie step 5:
Fenna signs in for Bakkerij De Gouden Korst). The session already names the company
(`organisationName`), but not the other facts the account carries (the KVK number is a claim the
clerk's account writes, `account-for-a-register-object`), and a greeting has no line under it.
The greeting block is declared by the app's contribution (dossiq), while the wording is the
portal's: one sentence per portal.

## What changes

- **Session** (`GET /api/auth/session`): `organisationFacts`, the text and number claims of the
  claim namespace that names the company (the one `organisationName` comes from), trimmed, at most
  200 characters, keys `[A-Za-z][A-Za-z0-9_]*`. Only the signed-in person's own account.
- **Portal option `greetingLine`** (portal record, served in the site shell): a sentence with
  `{placeholders}` filled from `organisationFacts` (and `organisationName`). Empty (default): no
  line. A line with a placeholder that has no value is not shown.
- **Greeting block**: draws the filled line under the greeting on /mijn.
- **Example site `mijn-kvk`**: `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}."

## Impact

Generic: any portal, any claim. Default unchanged: portals without `greetingLine` draw nothing new
(Zuiddrecht, La Frankendesk).
