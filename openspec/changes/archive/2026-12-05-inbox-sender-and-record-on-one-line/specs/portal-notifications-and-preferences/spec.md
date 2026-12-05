# portal-notifications-and-preferences: sender and record on one line

## ADDED Requirements

### Requirement: A portal may draw a message's sender and record on one line

A portal MAY ask (`inboxFromLine: true`) that each row of its messages page shows who sent the
message and the record it is about as one line under the message text, '{sender} · bij {record}',
the record a link to its page when the message carries one; the separate sender line and 'Over:'
line above the text MUST then not be shown. With only a sender the line MUST be the sender; with
only a record it MUST read as the 'Over:' line. Without the setting, or with any value other than
true, the page MUST keep the separate lines.

#### Scenario: board warmtepompacademie/Berichten
- **GIVEN** the Warmtepompacademie portal sets `inboxFromLine: true`
- **AND** a notice from 'Rob Maas, administratie' about 'inschrijving I-2026-0412'
- **WHEN** the employer opens Berichten
- **THEN** under the notice's text one line reads 'Rob Maas, administratie · bij inschrijving I-2026-0412', the enrolment a link to its page
- **AND** no 'Over: inschrijving I-2026-0412' line is shown
- @e2e exclude rendering asserted in `node --test` (tests/site-inbox-fields.spec.mjs); live check recorded in the change's tasks

#### Scenario: a portal without the setting
- **GIVEN** a portal without `inboxFromLine`
- **WHEN** a resident opens Berichten
- **THEN** the sender and the 'Over:' line stay above the text
- @e2e exclude asserted in `node --test`
