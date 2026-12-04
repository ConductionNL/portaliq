---
kind: code
---

# Proposal: session-party-reaches-the-case-app

## Why

dossiq change `site-business-and-authorisation` asks portaliq two things (its task 0.1,
question Q-dossiq-L2-5):

1. The party a session files for reaches the case app on a write. A case filed by a company
   that signed in with eHerkenning must carry `kvk:<number>` in its party field
   (`portalParty`), else no company mandate ever reaches it and the company's other
   employees never see it. Today dossiq can only write `subject:<ref>` from the portal
   subject it receives.
2. A company session's "Mijn zaken" lists the cases filed for its own company, not only the
   ones the signed-in employee filed.

## What changes

- A create action MAY declare `partyField`, a plain property name. Portaliq writes the party
  the session files for into it, over anything the client sent: `kvk:<8 digits>` for an
  eHerkenning session that carries its company's number, else `subject:<subjectRef>`
  (`MandateParties::partyOf`, the same party the mandates page manages). Without a session
  (an anonymous create) the field is dropped. `lib/Contribution/SessionPartyField.php`,
  applied in `ContributionController::createFrom()` and `writeAnonymous()`.
- `PortalCaseListReader::listCases()`: for an eHerkenning session with its company's number,
  a case collection that declares a party field (`mandateField`) is also read by the company
  as the party, in its typed (`kvk:<n>`) and bare form, merged with the session's own cases
  and listed once; a branch session still sees its branch only.

The stamp was chosen over a claim on the `X-Portal-Subject` assertion: a create writes the
case directly (decision 179), so no assertion reaches the case app on that path.

## Not in this change

- A new case filed under a mandate (acting for another party) on the create path: the create
  path takes no `mandate`/`actingFor`; writes on an existing case already record the mandate
  (`write-record-names-the-mandate`).
- Form bindings (`portalFormBinding.destination`): `fromAccount` already stamps account values;
  a party there is a follow-up when a binding needs it.
- dossiq's declaration (`partyField: portalParty` on its case creates) is a dossiq PR.

## Capabilities

- Modified: `portal-contribution-contract`, `portal-my-cases`.
