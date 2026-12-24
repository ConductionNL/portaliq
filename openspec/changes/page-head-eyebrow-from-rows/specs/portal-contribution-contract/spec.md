## ADDED Requirements

### Requirement: A page head may fill its eyebrow from the visitor's own rows

A page head MAY carry `filledEyebrow`, a template with `{field}` placeholders or a
list of up to three tried in order, filled from the first own row of each
collection under its `rows` exactly as `filledTitle` and `filledLede` are. The
site SHALL draw the filled eyebrow above the title, and SHALL keep the plain
`eyebrow` when no sentence of the template fills.

#### Scenario: The environment's host above the title
- **GIVEN** mijn-conduction's environment head fills its eyebrow with `Omgeving · {host}` from stackiq `clientEnvironments`
- **AND** the client's first environment has host `zuiddrecht.conduction.cloud`
- **WHEN** the client opens the environment page
- **THEN** the eyebrow reads "Omgeving · zuiddrecht.conduction.cloud"

#### Scenario: An environment without a host
- **GIVEN** the same head with the plain eyebrow `Omgeving · {organisationName}`
- **AND** the client's environment has no host
- **WHEN** the client opens the environment page
- **THEN** the eyebrow reads "Omgeving · " followed by the client's organisation name

### Requirement: A page head button may open the host the visitor's own row holds

A page head button MAY name, instead of a call to action or a route, a
`hostField`: a field of the first own row of the head's `rows`. The site SHALL
open `https://` and the host that field holds in a new tab, and SHALL leave the
button out when the row holds no bare host there (no scheme, path or spaces).

#### Scenario: Open the environment
- **GIVEN** mijn-conduction's environment head has a button "Open de omgeving" with `hostField` `host`
- **AND** the client's first environment has host `zuiddrecht.conduction.cloud`
- **WHEN** the client presses the button
- **THEN** `https://zuiddrecht.conduction.cloud` opens in a new tab

#### Scenario: No valid host
- **GIVEN** the same head
- **AND** the environment's host is empty or holds a scheme such as `javascript:x`
- **WHEN** the client opens the environment page
- **THEN** the button is not drawn
