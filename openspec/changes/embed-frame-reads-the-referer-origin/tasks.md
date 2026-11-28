# Tasks: embed-frame-reads-the-referer-origin

- [x] **T1**: `PortalEmbedController::framingOrigin()`: `Origin`, else the origin of `Referer`; the frame route and the submit both judge it with the existing guard
  - Files: lib/Controller/PortalEmbedController.php
  - Test: PHPUnit `PortalEmbedControllerTest::testAFrameWithoutOriginIsJudgedByItsReferersOrigin`, `testARefererOnAnotherOriginIsRefusedBeforeTheFormIsRead`, `testAFrameWithNeitherOriginNorRefererServesNobody`, `testAnOriginHeaderWinsOverTheReferer`, `testASubmissionWithoutOriginRecordsTheReferersOriginOnly`
- [x] **T2**: e2e: the render test frames with an allowed Referer; new tests for a Referer on another origin, neither header, Origin winning over Referer, and the recorded origin of a Referer-only submission (destination schema gains `origin`)
  - Files: tests/e2e/embedded-intake-form.spec.ts; written, runs in nightly
- [ ] **T3**: Live: a page on an allowed origin frames the form in a real browser and the visitor sees the fields; a page on another origin sees the refusal (live lane)
  - Run live 28 Nov 2026 (sandbox Nextcloud 34, PostgreSQL 16, OpenRegister main, buildiq and portaliq development): `embedded-intake-form.spec.ts` 11/11, including a new test where Chromium loads a page from a real server on the allowed origin and frames the embed: the visitor sees the fields and the submit button (the browser sends only its own Referer). A page on another origin frames it too: no field reaches the visitor, but the browser shows the frame blank rather than the refusal's words, because the refusal carries this form's own `frame-ancestors`. The scenario "A frame on another site gets a message" expects words; whether the refusal may be framed by any site is queued for Ruben (COORDINATOR-QUEUE). Left unticked for that half.
  - Sandbox note: the framing pages are local servers. Chromium's Local Network Access refuses a public site framing the local test instance (`ERR_BLOCKED_BY_LOCAL_NETWORK_ACCESS_CHECKS`).
