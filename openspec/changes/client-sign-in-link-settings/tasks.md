# Tasks: client-sign-in-link-settings

- [x] 1.1 Decide where the screen lives (the portal's settings, beside the Sign-in settings) and write the spec delta (REQ-COU-007).
- [x] 1.2 An operator-only write of `clientSignIn.<client organisation>` in the presentation override, checked on the server (`ClientSignInSettings`, `ClientSignInSettingsController`, `/api/portals/{slug}/client-signin`).
- [x] 1.3 The settings screen on the portal's Settings tab (`PortalClientSignin`, placed in src/manifest.json after Sign in), with the node spec tests/portal-client-signin.spec.mjs.
- [x] 1.4 Unit tests for every scenario (tests/Unit/Service/ClientSignInSettingsTest.php, tests/Unit/Controller/ClientSignInSettingsControllerTest.php).
- [x] 1.5 A Playwright test for the screen and the refusal (tests/e2e/client-sign-in-link-settings.spec.ts).
