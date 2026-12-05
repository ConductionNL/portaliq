# Tasks: sign-out-on-a-device

- [x] **1**: `device` on portalSession (register 0.166.0, portalSession 0.5.0), written by mintSession from the User-Agent (DeviceLabel); PHPUnit
- [x] **2**: OwnSessions: the caller's live sessions, sign one out, sign out everywhere; only rows of the caller's subject and tenant; PHPUnit
- [x] **3**: SessionDevicesController and its three routes; PHPUnit
- [x] **4**: SignInSecurity on My details (portalApi fetchSignInDevices / signOutDevice / signOutEverywhere, nl + en, je-form on Mijn Zuidwaard); node spec tests/sign-in-devices.spec.mjs
- [x] **5**: Live: Nextcloud 34 + PostgreSQL 16, Mijn Zuidwaard as Wilma signed in from two browsers: both listed, one signed out from the other, then everywhere; no page errors
