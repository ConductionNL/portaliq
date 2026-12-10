## ADDED Requirements

### Requirement: A split inbox may filter by record and answer in the open message

A portal's `inboxSplit` MAY lay out its list and open message beyond the texts (board
frankendesk/PtMessages). `listTitle` and `listUnread` (each with a per-language map, both taking
`{count}` and `{unread}`) SHALL head the list. `tabs` SHALL choose which fixed tabs show (all,
unread, files) and in what order, and `tabNames` / `tabNamesByLanguage` name them. `recordTabs`
SHALL add one filter per record (`about`) that has an unread message, showing that record's
messages. `tabCounts: false` SHALL leave the counts off. `tabStyle: pills` SHALL draw the tabs as
round filters. `itemSender` SHALL start a row's line with its sender. `fromLine` SHALL head the open
message with one line, "Van <sender> · <moment> · hoort bij <record>", with the record linked to
its page, in place of the sender, received line, top buttons and facts. `bodyBubble` SHALL put the
text in a tinted bubble. `reply` SHALL show the app's answer form inside the open message: only the
answer text, labelled "Uw antwoord", with "Document toevoegen" and "Verstuur antwoord", and the
subject kept from the message. `endActions: false` SHALL leave the read buttons off the end of the
open message. Without these keys the split inbox MUST draw as before.

#### Scenario: Noor opens her Berichten on Mijn Lindenmark
- **WHEN** Noor has five messages, two unread (about LM-2026-00871 and LM-2026-00794), and the site sets the board's layout
- **THEN** the list is headed "Postvak (5)" with "2 ongelezen", the filters read Alles, Ongelezen, LM-2026-00871 and LM-2026-00794 without counts, and the first row's line reads "Team Bevolkingsregister · LM-2026-00871 · vandaag …"
- **AND** the open message is headed "Van Team Bevolkingsregister · vandaag … · hoort bij LM-2026-00871", the case number linking to her case

#### Scenario: Noor filters on one case
- **WHEN** Noor chooses the filter LM-2026-00794
- **THEN** the list shows the two messages about that case only

#### Scenario: Noor answers in the open message
- **WHEN** the message's app lets her answer and she types her answer and presses "Verstuur antwoord"
- **THEN** the answer is sent with the message's subject and case, and the form says it was sent

#### Scenario: The kvk split inbox is unchanged
- **WHEN** the kvk site sets `inboxSplit` without layout keys
- **THEN** its tabs read Alle, Nieuw and Met bijlage with their counts, and its open message keeps its head, buttons and read button
