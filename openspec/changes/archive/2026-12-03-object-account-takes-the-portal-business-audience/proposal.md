# Proposal: object-account-takes-the-portal-business-audience

## Why

The account a clerk creates for a register object (`account-for-a-register-object`) got the
audience the caller named, else `supplier`. On a portal for companies that is the wrong page set:
the `supplier` audience reads procurement pages (tenders, contracts, invoices), while a company on
a portal reads the overview, its cases and its messages under the `business` audience. A portal
already says which audience its business contacts get: `authentication.registration.businessAudience`
(`business-audience-group`). The clerk's account acts for a company, so it should take that same
audience, and the app that draws the clerk's button should not have to know the portal.

## What changes

- `ObjectAccountService::provision()`: when the ask names no `audience`, the account takes the
  target portal's `authentication.registration.businessAudience`; when the portal names none, the
  default stays `supplier`. An audience in the ask still wins.
- Example site `mijn-kvk` names `authentication.registration.businessAudience: "business"`, so a
  business that signs in with the account the clerk made lands on the company overview.

## Impact

- Generic: any portal that names a business audience; nothing here knows KVK.
- Default unchanged: a portal without `registration.businessAudience` still gets `supplier`, and
  a caller that names an audience gets it. Zuiddrecht and La Frankendesk name no object-account
  portal, so they see nothing new.
