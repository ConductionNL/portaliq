# Tasks: inbox-sender-and-record-on-one-line

- [x] **1**: `inboxFromLine` on the portal schema and in PortalShell's projection; PHPUnit
- [x] **2**: InboxPage draws sender and record as one line under the text when the portal asks (`senderRecordLine`, nl/en/de/fr); node spec
- [x] **3**: Live: Nextcloud 34 + PostgreSQL 16, OpenRegister main, learniq development with the training set loaded (its portal declaring `inboxFromLine`, learniq PR): Linda Jansen's Berichten on Mijn academie shows under each of the four notices 'Rob Maas, administratie · bij inschrijving I-2026-0412' (and the other three), each enrolment linked to /mijn/learniq/employerBookings/<id>; no 'Over:' line; 0 page errors. Without the setting: node spec (tests/site-inbox-fields.spec.mjs)
