---
title: A sign-in broker on an inside address
sidebar_label: Broker on an inside address
description: How to connect an OIDC broker that the browser and Nextcloud reach on different addresses, such as a test identity provider in a container network
---

# A sign-in broker on an inside address

Sometimes the browser and Nextcloud reach your sign-in broker on different addresses. A test identity provider in a container network is the usual case: the browser opens `http://localhost:8180`, Nextcloud calls `http://keycloak:8080`. The broker writes the browser address in its tokens, and Nextcloud cannot reach that address.

Give the provider a `discoveryUrl` next to its `issuer`:

```json
{
	"oidc": {
		"digid": {
			"issuer": "http://localhost:8180/realms/demo",
			"discoveryUrl": "http://keycloak:8080/realms/demo/.well-known/openid-configuration",
			"clientId": "portal",
			"loaMap": { "http://eidas.europa.eu/LoA/substantial": "substantial" }
		}
	}
}
```

- The portal fetches the broker's discovery document from `discoveryUrl`.
- The ID token's `iss` must still equal `issuer`.
- The browser goes to the authorization endpoint the document names. Nextcloud calls the token and key endpoints it names.

So the broker must announce the browser address for the authorization endpoint and the inside address for the token and key endpoints. Keycloak does this with a fixed frontend hostname and a dynamic back channel (`KC_HOSTNAME=http://localhost:8180` and `KC_HOSTNAME_BACKCHANNEL_DYNAMIC=true`).

Without `discoveryUrl` the portal fetches `<issuer>/.well-known/openid-configuration`, as before. A value that is not an absolute `http` or `https` address is ignored.

## Where the setting lives

Provider settings belong to the organisation the portal serves. They are kept in the app setting `org_presentation_<organisation uuid>`, under `oidc.<provider>`. The client secret is a separate, sensitive setting, `oidc_secret_<organisation uuid>_<provider>`:

```bash
occ config:app:set portaliq oidc_secret_<organisation uuid>_digid --value=<secret> --sensitive
```

`org_presentation_<uuid>` also holds the organisation's other portal settings. Read it first and change only the `oidc` part.

## Trust level

The portal reads the level of assurance from the claim `acr` (change it with `loaClaim`). It maps the value through `loaMap` onto `low`, `substantial` or `high`. A value that is not in the map gives `low`, so a broker without a `loaMap` never grants more than `low`.
