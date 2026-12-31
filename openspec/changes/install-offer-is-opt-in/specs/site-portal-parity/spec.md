## MODIFIED Requirements

### Requirement: The install offer is opt-in

The site SHALL offer to be installed as an app only on a portal whose `installOffer` setting is true (default false). A portal that has not opted in SHALL NOT link the web app manifest from the page head and SHALL NOT show its install control. A portal that opted in keeps the dismissible control of REQ-SRP-046.

#### Scenario: A portal that has not opted in never offers an install
- **GIVEN** a portal whose settings do not turn the install offer on
- **WHEN** a visitor opens any page of its site in a browser that supports installing web apps
- **THEN** no install dialog appears, and the page head links no web app manifest
- test: `SiteShellTest::testThePageConfigOffersTheInstallOnlyWhenThePortalOptsIn`, `tests/install-banner.spec.mjs` (the manifest link sits inside the opt-in guard)

#### Scenario: A portal that opts in keeps the dismissible offer
- **GIVEN** a portal with the install offer turned on
- **WHEN** the browser fires `beforeinstallprompt`
- **THEN** the site shows its own install control and "Niet nu" hides it
- test: `tests/install-banner.spec.mjs` (the shell keeps the browser offer only for a portal that opts in; "Not now" hides the banner)

#### Scenario: Zuiddrecht asks nothing
- **GIVEN** the zuiddrecht example site
- **WHEN** zuiddrecht.nl is opened for the first time in Chrome
- **THEN** no install dialog opens, because `lib/Settings/sites/zuiddrecht.json` leaves `installOffer` off
- @e2e exclude `beforeinstallprompt` cannot be driven reliably in headless Chromium; covered by the config default and the page-config test above
