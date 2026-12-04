---
kind: code
---

# Proposal: binding-stamps-the-sessions-party

## Why

`session-party-reaches-the-case-app` lets a create action name `partyField`, so a case filed by a
company signed in with eHerkenning carries `kvk:<number>` and lists for the whole company. Hosted
forms do not file through a create action: they file through a form binding into its destination
(decision 179). A business form there (an address change, a permit) still writes only the person's
`portalSubject`, so a colleague of the same company never sees the case.

## What changes

- `portalFormBinding.destination.partyField`: a property of the destination. Portaliq writes the
  party the session files for into it (`SessionPartyField::partyOf()`: `kvk:<8 digits>` for an
  eHerkenning session carrying its company's number, else `subject:<subjectRef>`), on the server,
  beside `subjectField`.
- Nothing is written for an anonymous visitor, nor for a desk employee filling in a form for an
  applicant: the employee is not the party.
- The party travels as the server value `sessionParty` and lands only in the property the binding
  names, never on a property of that name.

## Not in this change

- A submission held for a co-signer or queued, then delivered later without the session: it
  carries `portalSubject` as before; its party is filled by the case app's own fallback.
