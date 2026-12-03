# Design: example-site-binds-its-organisation-and-logo

- `ExampleSitePortalBinding::bound()` runs once in `ExampleSiteInstaller::install()`, before anything is
  written, so shared blocks (owned by the portal's organisation) and the proof read the bound portal.
  It is an optional constructor argument: without it the declaration installs as written.
- The default organisation comes from OpenRegister's `OrganisationService::ensureDefaultOrganisation()`
  (resolved by name through the container, as `PortalOrganisationRestamp` does). Failure is a warning and
  the declared slug stays.
- `logoAsset` becomes `IURLGenerator::imagePath('portaliq', <path>)`: root-relative, correct for `apps/`
  and `custom_apps/`, and accepted by the portal `logo` rules (`SiteIcon` keeps an http(s) or
  root-relative address).
- The header: `SiteShell` passes `portalLogoUrl` (`SiteIcon::logoForPortal`), and `site-stylesheets.php`
  restates `--nldesign-logo-url`, `--conduction-logo-header-background-image` and
  `--conduction-logo-navbar-background-image` after the token stylesheets. All three, because a set such
  as kvk sets the header and navbar images directly instead of through `--nldesign-logo-url`.
- Neutral for every other demo: no shipped site other than `mijn-kvk` declares a logo or the two keys.
