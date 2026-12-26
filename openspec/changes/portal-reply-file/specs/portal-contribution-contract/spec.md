# portal-contribution-contract Delta: portal-reply-file

## ADDED Requirements

### Requirement: The ticket reply form may offer a file in the portal's words

The mijn-commonground ticket conversation MUST name the reply action's `attachmentIds` file field in its `askForm` with the label "Bestand toevoegen" and, in English, "Add a file". A reply sent without a file MUST be stored as before.

#### Scenario: A reply carries a file
- GIVEN ticket T-2026-0418 open on mijn-commonground, signed in as Sanne de Vries
- WHEN she writes a reply, picks "Bestand toevoegen" and sends it
- THEN the reply and the file are stored on the ticket, and the file shows with her message in the conversation
- @e2e exclude covered by `node --test tests/portal-reply-file.spec.mjs`; the signed-in render is a follow-up task

#### Scenario: A reply without a file
- GIVEN the same ticket
- WHEN she sends a reply without a file
- THEN it is stored as today
- @e2e exclude covered by `node --test tests/portal-reply-file.spec.mjs`
