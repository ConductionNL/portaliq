# Tasks: client-sign-in-link-settings

- [x] 1.1 Decide where the screen lives (the portal's settings, beside the Sign-in settings) and write the spec delta (REQ-COU-007).
- [x] 1.2 An operator-only write of `clientSignIn.<client organisation>` in the presentation override, checked on the server (`ClientSignInSettings`, `ClientSignInSettingsController`, `/api/portals/{slug}/client-signin`).
- [ ] 1.3 The settings screen as manifest configuration over the existing form widgets.
- [x] 1.4 Unit tests for every scenario (tests/Unit/Service/ClientSignInSettingsTest.php, tests/Unit/Controller/ClientSignInSettingsControllerTest.php).
- [ ] 1.5 A Playwright test for the screen.
