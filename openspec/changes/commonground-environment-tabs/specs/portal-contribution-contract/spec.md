## ADDED Requirements

### Requirement: The environment pages share one row of tabs

The heads of the environment pages of mijn-commonground SHALL list the same tabs,
Apps, Updates and Toegangsgegevens, each a route of the site, and the tab of the
page on screen SHALL be marked current.

#### Scenario: Access details page

- **GIVEN** the access details page of mijn-commonground at `/mijn/keepiq/credentialHandovers`
- **WHEN** it is opened signed in, in Dutch or in English
- **THEN** its head lists Apps, Updates and Toegangsgegevens, with Toegangsgegevens marked current
- @e2e exclude covered by tests/commonground-environment-tabs.spec.mjs 'every environment page head lists the same tabs, in both languages' (node); the marking is the shared head's behaviour, tested with page-head-tabs
