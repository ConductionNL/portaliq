# Tasks: example-site-binds-its-organisation-and-logo

- [x] **T01**: `ExampleSitePortalBinding`: `bindsDefaultOrganisation` and `logoAsset` (REQ-EXS-BIND-001, REQ-EXS-BIND-002)
  - PHPUnit `ExampleSitePortalBindingTest`, `ExampleSiteInstaller*`
- [x] **T02**: The site header draws the portal's own logo (`SiteIcon::logoForPortal`, `SiteShell` `portalLogoUrl`, `site-stylesheets.php`) (REQ-PCMS-LOGO-001)
  - PHPUnit `SiteIconTest`
- [x] **T03**: `mijn-kvk` binds the default organisation and ships `img/example-sites/kvk-logo.svg`
- [x] **T04**: Live: reinstall `mijn-kvk`, "Account aanmaken" answers 200, header shows the KVK logo (live NC34 + PostgreSQL 16, 2026-12-03: done)
