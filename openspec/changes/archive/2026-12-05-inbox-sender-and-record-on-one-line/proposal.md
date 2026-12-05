# Proposal: inbox-sender-and-record-on-one-line

## Why

Board warmtepompacademie/Berichten writes under each message's text one line with who sent it and
the enrolment it is about: 'Rob Maas, administratie · bij inschrijving I-2026-0412'. portaliq drew
the sender above the text and 'Over: inschrijving I-2026-0412' on a line of its own (learniq lane
NOTE, 5 Dec; learniq#3116 already sends the data). Other portals' boards draw it their own way, so
the portal chooses.

## What changes

- `portal.inboxFromLine` (boolean; portal 0.61.0, register 0.168.0), projected by PortalShell.
- With it, the messages page shows '{sender} · bij {record}' under the text, the record linked as
  the 'Over:' line was; the two lines above the text are left out. nl, en, de, fr.
- learniq's training portal declaration sets it (separate learniq PR).
