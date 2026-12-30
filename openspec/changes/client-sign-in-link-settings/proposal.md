# Client sign-in link settings

## Why

The client's team page reads how its organisation signs in (REQ-COU-006) from the operator
organisation's presentation override under `clientSignIn.<client organisation>`, but nothing writes it,
so the link can only be set by editing that override by hand (portaliq#5772, follow-up of #5720).

## What changes

- `GET` and `PUT /api/portals/{slug}/client-signin`: list every client organisation's link of the
  portal's operator organisation, and set one (provider, e-mail domain, since) or remove it (empty
  provider). Only an operator administrator (an instance administrator or a member of the portal's
  `adminGroups`, PortalAdminScope) may call them; anyone else gets the unknown-portal 404 and nothing is
  read or written. Invalid fields are refused with 422 and nothing is written.
- `ClientSignInSettings` writes the entry into the override and keeps the rest of the override.
- A "Client sign-in links" section on the portal's Settings tab, beside Sign in: the links in a table with a Remove button each, and a form to set one (`PortalClientSignin`).

## Not in this change

Picking the client organisation from a list: it is typed as the key the client accounts carry (`clientOrganisation`).
