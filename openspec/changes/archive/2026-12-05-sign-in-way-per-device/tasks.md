# Tasks: sign-in-way-per-device

- [x] **1**: `way` on portalSession, written by mintSession from the login's provider, kept on rotation; listed by OwnSessions; PHPUnit
- [x] **2**: SignInSecurity: 'ingelogd via de link van {date}' and the e-mail link sentence (nl, en, je-form on Mijn Zuidwaard); node spec
- [x] **3**: Live: Nextcloud 34 + PostgreSQL 16, OpenRegister main, Mijn Zuidwaard: the newest session row of a dev-login resident marked `way: email-link` in the database (a real link needs the mail rig; mint and rotation of `way` are covered by PHPUnit): that device reads 'Laatst actief vandaag 09:58 · ingelogd via de link van 5 december' and the card opens with 'Je logt in met een link die we naar je e-mailadres sturen. …'; the other device keeps 'ingelogd op'; 0 page errors
