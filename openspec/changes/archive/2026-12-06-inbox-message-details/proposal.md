# A message says what it is about, carries its own facts and a note on its files

## Why
Board kvk/PtMessages shows, in the open message, an "Over" row and an "Ook per post" row, a Bijlage card
with a page glyph and a line under the file name, the letter's download again at the end, icons on the
download buttons and on "Hoe je post van KVK ontvangt", and compact Openen / Downloaden buttons. The split
inbox drew none of these, so the detail pane stood 77 px shorter than the board and its cards paired wrongly.
A split inbox also left the message it opened by itself unread when the portal's settings arrived after the
messages.

## What changes
- portalMessage 0.12.0: optional `about` (list line and Over row; the inbox already reads it), `details`
  (label and value rows after Afzender and Bijlage) and `fileNote` (a line under each file's name).
- portal 0.81.0 `inboxSplit`: `fileIconPath`, `downloadIconPath`, `settingsIconPath` (SVG paths, empty draws
  nothing), `downloadAtEnd` and `compactFileButtons` (booleans, off by default; the compact height reads
  `--pq-inbox-split-file-button-height`, 40px when unset). Register 0.191.0.
- readOnOpen watches the open id only while the option is on, so the order the portal and the messages
  arrive in no longer matters.
- mijn-kvk turns them on. Every option is off by default: other portals are unchanged.
