# Design: object-account-takes-the-portal-business-audience

## D1: the portal's business audience, not a new setting

The account for an organisation is a business contact's account made by a clerk instead of by
the registration app. The portal already names that audience for the registration path
(`NextcloudRegistrationDoor::businessAudience()`); reading the same key keeps one place to
configure it. No new app setting.

## D2: the ask still wins

A caller that names an audience (an app that knows its contribution, a script) keeps that
audience. Only an empty one falls back to the portal, then `supplier`.
