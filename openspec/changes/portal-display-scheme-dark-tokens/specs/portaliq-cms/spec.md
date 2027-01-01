## ADDED Requirements

### Requirement: A portal may set its own dark tokens

A portal SHALL carry an optional `tokensDark` map of token name to value. The same name and value rules as `tokens` (REQ-PTB-002) SHALL decide what is kept. The kept declarations SHALL apply when the page is set dark (`data-theme-dark` on the body), and when the page has no stored choice and the device prefers a dark colour scheme. A portal without `tokensDark` SHALL render as before.

#### Scenario: A chosen dark scheme uses the portal's dark tokens
@e2e exclude covered by tests/Unit/Service/PortalTokenCssTest.php (phpunit): the declarations are rendered under body[data-theme-dark]; the stored choice reaching the body is covered by tests/e2e/identity-display-scheme.spec.ts
- **GIVEN** a portal whose `tokensDark` sets `--nldesign-color-page-background` to `#0a172f`
- **WHEN** a client who chose Donker opens a page
- **THEN** the page ground SHALL be `#0a172f`

#### Scenario: Following the device
@e2e exclude covered by tests/Unit/Service/PortalTokenCssTest.php (phpunit): the same declarations are rendered under prefers-color-scheme: dark for a body without data-theme-light or data-theme-dark
- **GIVEN** the same portal and a client who chose Volg mijn apparaat
- **WHEN** their device prefers a dark colour scheme
- **THEN** the page ground SHALL be `#0a172f`, and the light ground otherwise

#### Scenario: A value that is not allowed is dropped
@e2e exclude covered by tests/Unit/Service/PortalTokenCssTest.php (phpunit): darkCss uses the same filter as css
- **GIVEN** a `tokensDark` entry whose name is outside the themed families or whose value is not allowed
- **WHEN** the page renders
- **THEN** that entry SHALL NOT appear in the CSS, and the others SHALL
