# Tasks: sign-out-on-a-device

- [x] **1**: `device` on portalSession (register 0.166.0, portalSession 0.5.0), written by mintSession from the User-Agent (DeviceLabel); PHPUnit
- [x] **2**: OwnSessions: the caller's live sessions, sign one out, sign out everywhere; only rows of the caller's subject and tenant; PHPUnit
- [x] **3**: SessionDevicesController and its three routes; PHPUnit
- [x] **4**: SignInSecurity on My details (portalApi fetchSignInDevices / signOutDevice / signOutEverywhere, nl + en, je-form on Mijn Zuidwaard); node spec tests/sign-in-devices.spec.mjs
- [x] **5**: Live: Nextcloud 34 + PostgreSQL 16, OpenRegister main, Mijn Zuidwaard (example site) as resident wilma from a phone (Pixel 7) and a laptop (1440): both listed, this one marked Dit apparaat (je-form texts); the phone signed out from the laptop ("Telefoon, Android is uitgelogd.", its bearer then 401); another resident's DELETE of that id 404 and anonymous 401; Overal uitloggen cleared the token and lands on the sign-in page; 0 page errors
