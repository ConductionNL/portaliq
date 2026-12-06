## ADDED Requirements

### Requirement: A message may carry what it is about, its own facts and a note on its files
A portaliq message MAY carry `about`, `details` (label and value) and `fileNote`. The split inbox SHALL
show `about` before the moment in the list and as the Over row of the open message, SHALL list each
`details` entry with a label and a value after the Afzender and Bijlage rows, and SHALL show `fileNote`
under the name of each file. A message without them SHALL show as before.

#### Scenario: Fenna's registration confirmation
- GIVEN her confirmation carries about "HR-2026-0412", a detail "Ook per post" and a file note
- WHEN she opens it
- THEN the list line reads "HR-2026-0412 · vandaag 09.14 uur", the open message lists Over, Afzender,
  Bijlage and Ook per post, and the Bijlage card shows the note under the file name

### Requirement: A split inbox may mark its file, download and settings with an icon
A portal MAY set `inboxSplit.fileIconPath`, `downloadIconPath`, and `settingsIconPath`, each an SVG path on a 24 px
grid. The inbox SHALL draw them in the file's square, before the download button's label and before the notice
settings toggle, which then stands as one row, icon and label centred. A list row's attachment mark SHALL be an
inline icon. Anything but an SVG path SHALL draw nothing.

#### Scenario: no icons configured
- GIVEN a portal without these keys
- WHEN the split inbox shows
- THEN the file square is plain and the buttons carry their labels only

### Requirement: A split inbox may repeat the download at the end and draw compact file buttons
With `inboxSplit.downloadAtEnd` the open message's download button SHALL stand again at its end, before
the read button. With `inboxSplit.compactFileButtons` Openen and Downloaden on an attachment SHALL take
`--pq-inbox-split-file-button-height` (40px when unset). Both SHALL be off by default.

#### Scenario: mijn-kvk
- GIVEN mijn-kvk sets both
- WHEN Fenna opens her confirmation
- THEN "Brief downloaden (pdf)" stands at the top and at the end, and Openen and Downloaden are 40px high

### Requirement: The open message is read whichever arrives first
With `inboxSplit.readOnOpen`, the message the split inbox opens by itself SHALL count as read whether the
portal's settings or the messages arrive first.

#### Scenario: the settings arrive after the messages
- GIVEN the messages load before the portal's inboxSplit
- WHEN the portal's settings arrive with readOnOpen
- THEN the open message is marked read
