## ADDED Requirements

### Requirement: A portal may show its messages as a list beside the open message

A portal that sets `inboxSplit` SHALL show its inbox as a list in a column, with tabs for all
messages, the new (unread) ones and those with an attachment, each tab with its count, and the chosen
message open beside the list with its sender, title, when it came in, what it is about, its text,
its attachments and a way to mark it read. Until the resident chooses, the newest unread message
SHALL be open, else the newest. Choosing an unread message SHALL mark it read. The line under the
heading MAY carry `{count}` and `{unread}`. A portal without `inboxSplit` MUST keep its inbox as it
was.

#### Scenario: Fenna opens her Berichten
- **WHEN** Fenna has six messages, two unread, and the kvk site sets `inboxSplit` with the intro "Je hebt {count} berichten, {unread} zijn nieuw."
- **THEN** the line reads "Je hebt 6 berichten, 2 zijn nieuw.", the tabs read Alle 6 and Nieuw 2, and "Bevestiging van je inschrijving", the newest unread, is open beside the list

#### Scenario: Fenna chooses another message
- **WHEN** Fenna chooses "We hebben nog een document nodig voor Marktplein 4"
- **THEN** that message opens beside the list and is marked read, and the Nieuw count drops by one

#### Scenario: A portal without the split
- **WHEN** the zuiddrecht site does not set `inboxSplit`
- **THEN** its inbox shows the cards, the bulk delete and its tabs as before
