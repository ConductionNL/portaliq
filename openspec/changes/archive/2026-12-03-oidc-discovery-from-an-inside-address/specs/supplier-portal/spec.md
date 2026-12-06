# Delta for supplier-portal

## ADDED Requirements

### Requirement: A broker's discovery document can be fetched from a separate address

A provider's OIDC configuration MAY carry `discoveryUrl`, the absolute `http` or `https` address
of the broker's discovery document. When it is set, portaliq MUST fetch the discovery document
from that address instead of `<issuer>/.well-known/openid-configuration`, and MUST still require
the ID token's `iss` to equal the configured `issuer`. A `discoveryUrl` that is not an absolute
`http` or `https` address MUST be ignored.

#### Scenario: A broker reached on another address inside the container network

- **GIVEN** a `digid` provider with `issuer` `http://localhost:8180/realms/demo` and `discoveryUrl` `http://keycloak:8080/realms/demo/.well-known/openid-configuration`
- **WHEN** a login starts
- **THEN** portaliq fetches the discovery document from the `keycloak:8080` address, sends the browser to the authorization endpoint that document announces, and accepts only an ID token whose `iss` is `http://localhost:8180/realms/demo`

#### Scenario: A malformed discovery address is ignored

- **GIVEN** a provider whose `discoveryUrl` is `file:///etc/passwd`
- **WHEN** a login starts
- **THEN** portaliq fetches `<issuer>/.well-known/openid-configuration` as if no `discoveryUrl` were set
