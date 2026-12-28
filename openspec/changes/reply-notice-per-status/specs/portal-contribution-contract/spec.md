## ADDED Requirements

### Requirement: A messages block may show a notice for the open record's status

A messages block MAY carry `askNotices`, a map from a value of the open
record's `status` field to a notice `{text, texts?}` (`texts` per language).
When the open record's status has a notice, the site MUST draw that notice's
text, in the page language, above the reply form. When the status has none,
or there is no record, the site MUST draw no notice. The notice is plain text:
markup in it MUST be shown as text, never rendered.

#### Scenario: a ticket that waits for the client shows the notice

- **GIVEN** mijn-commonground's ticket page whose messages block has `askNotices.awaiting_customer` with text "Wacht op jou. Geef akkoord of stel een vraag, dan gaan we verder." and English text "Waiting for you. Approve or ask a question, and we carry on."
- **WHEN** Sanne de Vries opens ticket T-2026-0418, whose status is `awaiting_customer`
- **THEN** that line stands above the reply field, in Dutch on the Dutch page and in English on the English page

#### Scenario: any other status shows no notice

- **GIVEN** the same messages block
- **WHEN** a ticket with status `in_progress` is opened
- **THEN** no notice is drawn above the reply field
