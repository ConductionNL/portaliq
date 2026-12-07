## ADDED Requirements

### Requirement: A side-column note may show a person
A portal's `blockNotes` entry MAY set `display: 'person'`. Filled from the open record, its first line with ` | `
SHALL draw as a person: a square tile with the initials of the words before ` | ` (the first letter of the first and
of the last word), that name, and the words after ` | ` under it, left out when their value is empty. The other lines
SHALL draw as the note's sentence. A person note whose name is empty SHALL NOT be drawn. A note MAY carry an `action`;
without an in-site route its label SHALL draw as an outlined button that opens the call to action of the page with
that action, as the record head button for that action does, and SHALL draw no button when no head button on the page
opens that action. A note without these keys SHALL draw as before.

#### Scenario: Fenna sees who handles her registration
- GIVEN mijn-kvk's "Behandeld door" note with `display: 'person'` and `action: 'replyToMessage'`
- AND HR-2026-0412 carries `assigneePublicName` "Sanne Verhoeven"
- WHEN Fenna opens the case
- THEN the side column shows a tile "SV", "Sanne Verhoeven", the sentence and a "Vraag stellen" button
- AND the button opens the question form the head's "Vraag stellen" opens

#### Scenario: A case whose team does not publish the handler
- GIVEN a case without `assigneePublicName`
- THEN the person note is not drawn

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose notes set neither key
- WHEN a resident opens a case
- THEN its notes draw as before
