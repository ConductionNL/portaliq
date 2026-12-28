## ADDED Requirements

### Requirement: A timeline entry reads in the page language its app sent

A timeline entry MAY carry `messages`, its words per language. The site SHALL show the words for the page language, or for its base language, in place of the entry's `message`, and SHALL show `message` when the entry has no non-empty words for that language. The portal's own words SHALL still apply to the result.

#### Scenario: A ticket's assignment reads in English
@e2e exclude covered by tests/timeline-entry-words.spec.mjs and tests/mijn-documents.spec.mjs (node): an entry with message 'Toegewezen aan Sam Pieters' and messages.en 'Assigned to Sam Pieters' reads the English words on an English page and in en-GB

- GIVEN a ticket timeline entry "Toegewezen aan Sam Pieters" whose app sent `messages.en` "Assigned to Sam Pieters"
- WHEN the signed-in client opens the ticket with `lang=en`
- THEN the entry reads "Assigned to Sam Pieters"

#### Scenario: Dutch and entries without words read as before
@e2e exclude covered by tests/timeline-entry-words.spec.mjs (node): on a Dutch page, and for an entry without words or with empty words for English, the entry keeps its message

- GIVEN the same ticket opened in Dutch, or an entry without `messages`
- WHEN the timeline is read
- THEN each entry reads its `message`, as before
