## ADDED Requirements

### Requirement: The site reads subjects and counts from its own origin
The public site SHALL read its featured subjects and its open-information counts through portaliq routes on the site's own origin, so a portal on its own domain loads them without a widened Content-Security-Policy.

#### Scenario: The home page shows its topics and counts on the portal's own domain
- **GIVEN** the public site on its own domain and the workplace on another host
- **WHEN** the home page loads
- **THEN** "Uitgelichte onderwerpen" shows its topic cards and "Openbare informatie" shows its counts
- @e2e covered by tests/subjects-reads.spec.mjs 'the featured read: the request, every status and a failure' (node) and tests/subjects-reads.spec.mjs 'the count read: the request, every status and a failure' (node)

#### Scenario: No request is blocked by the Content-Security-Policy
- **GIVEN** the browser's Content-Security-Policy
- **WHEN** the page fetches the catalogue data
- **THEN** every request goes to the site's own origin and none is blocked
- @e2e covered by tests/subjects-reads.spec.mjs 'the featured read: the request, every status and a failure' (node)
