# Design: short paths for pages and records

## D1. The public host comes from Nextcloud's trusted-proxy handling, not from a portaliq header

Behind the `mijn-portals` Worker, the instance is reached as cloud.zuiddrecht.nl. `PortalResolver::requestHost()` reads `IRequest::getServerHost()`. That method returns `overwritehost` when it is set. When the request comes from an address in `trusted_proxies`, it returns the forwarded host, and otherwise the `Host` header. So the public host is already decided by the instance's own proxy configuration, which only the administrator controls.

Decision: portaliq reads no forwarded header of its own and adds no host setting. A deployment behind a proxy lists the proxy in `trusted_proxies` and lets it send `X-Forwarded-Host`. A forged header from anyone else is ignored by Nextcloud before portaliq sees it. This keeps the rule of `PortalResolver::requestHost()` (a client-forged `Host` cannot select a site) and needs no code change for the host. The deployment step is noted on ConductionNL/hydra#1005.

Rejected: a portaliq setting that trusts a header from a configured address. It would duplicate `trusted_proxies`, and the two lists could drift apart.

## D2. The record segment is configuration

A detail page's config names `pathProperty`. When it is missing, or a record has no value for it, the segment is the record's id. A record read by segment first matches `pathProperty`, then the id, so an id link keeps working after a slug is added.

## D3. The redirect is server-side and permanent

`PortalPageController` builds the short path with `SiteAddressing` and answers 301 only on a host whose verified domain declares `servedAtRoot`. Only `lang` is kept from the query. Elsewhere the long address is served as today.

The redirect lives in `SiteAddressing::shortAddress()` and is answered by `site()` only. `sitePath()` never redirects: the proxy in front of a root host rewrites a short path to `/site/<path>`, and a redirect there would loop. For the same reason the proxy must rewrite a short path to the path form, never to `?route=`. A record moves as its id, because the server does not read the record; the site finds a record by id as well as by `pathProperty`.
