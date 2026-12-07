---
kind: code
---

# Proposal: a-new-case-filed-under-a-mandate

## Why

dossiq change `site-business-and-authorisation` design D2 lists four rows for who a case is
filed for. Three are built (`session-party-reaches-the-case-app`): a resident files as
`subject:<ref>`, a company session with its KVK number as `kvk:<n>`, without one as the
person. The fourth is not: a NEW case filed while acting under a mandate carries the mandate's
party. Today the create path takes no mandate, so a case an intermediary files for a company
lands on the intermediary, and the company it was filed for never sees it.

## What changes

- `POST /portal/api/collections/{register}/{schema}` takes `mandate` (and optionally
  `actingFor`, an entity below the mandate's party), as the writes on an existing case
  already do. `self` or nothing files for the session, as before.
- `lib/Service/Identity/MandatedFiling.php`: the mandate must be one the session holds
  (`mandatesFor` with the session's holders, so a company's mandate counts for its
  employees), active, reach the entity (its own party, or below it when it reaches down the
  tree; a group past the bound reaches nothing), and cover the case type the action files
  (its server `defaults.caseType`; a narrow mandate does not cover a create that names no
  type). Then the action's `partyField` gets the entity in its typed form (`kvk:<n>` or
  `subject:<ref>`, REQ-SMR-001), over the session's own party. Any failed check refuses the
  create with 403 `mandate_refused` before anything is written.
- An action that names no `partyField` ignores the mandate: it has nowhere to record the
  party, so it files for the session as before.
- The site sends the mandate the resident chose to act under (the acting-for switch,
  REQ-SRP-041) on a create; "yourself" sends nothing.

## Not in this change

- The case app's own rows: dossiq already declares `partyField: portalParty` on every case
  filing (dossiq#8067), so nothing changes there.
- A live check with an eHerkenning login: the sandbox has no eHerkenning IdP.

## Capabilities

- Modified: `portal-contribution-contract`.
