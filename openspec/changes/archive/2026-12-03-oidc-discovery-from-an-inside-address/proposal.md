# A broker's discovery document can be fetched from an inside address

## Why

Portaliq fetches a broker's discovery document from `<issuer>/.well-known/openid-configuration`
and checks the ID token's `iss` against that same `issuer`. When the broker runs beside
Nextcloud in a container network (a demo or test identity provider), the browser reaches it on
one address (`http://localhost:8180/realms/demo`) and Nextcloud on another
(`http://keycloak:8080/realms/demo`). The `iss` the broker writes is the browser address, which
Nextcloud cannot reach, so discovery fails and no login starts.

## What changes

- A provider's OIDC configuration MAY carry `discoveryUrl`: the absolute `http(s)` address of
  the discovery document. When set, portaliq fetches the document there; `issuer` stays the value
  the ID token's `iss` must equal. Without it nothing changes.
- The authorization endpoint the browser is sent to, and the token and JWKS endpoints Nextcloud
  calls, are whatever that document announces (a broker such as Keycloak with a fixed frontend
  hostname and a dynamic back channel announces the browser address for the first and the inside
  address for the others).
- A `discoveryUrl` that is not an absolute `http` or `https` address is ignored, so a typo falls
  back to the issuer's own document instead of fetching something else.

## Impact

`OidcClaimMapperService::applyPreset()` carries the field, `OidcClientService::discover()` takes
it, and both discovery callers in `SessionController` pass it. No schema, route or UI change.
