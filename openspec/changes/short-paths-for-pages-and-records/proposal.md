# Short paths for pages and records

Tracking: ConductionNL/portaliq#6046 (epic ConductionNL/.github#1298).

## Why

On the live demo, zuiddrecht.nl writes addresses such as `/?route=%2Fbestuur%2Fbesluiten&record=<uuid>`. A shared or bookmarked link should say where it leads and keep working. portaliq can already serve a site at the root of its host (`site-at-the-root-of-a-portal-host`), but two things keep zuiddrecht on the long addresses:

1. The zuiddrecht site file declares no domains (`"domains": []`), so no request is ever recognised as a host that serves the site at its root.
2. A record still travels as `&record=<uuid>`, even on a short page address.

## What changes

- A detail page writes `/<page route>/<segment>` for a record. The segment is the value of the property the page's detail configuration names (`pathProperty`, for example `slug`), or the record's id when it has none. Opening that path directly finds the same record.
- On a host that serves the site at its root, `PortalPageController` answers an old `?route=` or `&record=` address with a permanent redirect to the short path, keeping `lang`. This works without JavaScript.
- `lib/Settings/sites/zuiddrecht.json` declares zuiddrecht.nl, www.zuiddrecht.nl and mijn.zuiddrecht.nl as domains served at the root, and names `slug` on its detail pages.
- The canonical address and the sitemap use the short paths.
- A portal without a root host keeps the long address, unchanged.

## Out of scope

The Worker that sends page paths of the portal host to `/index.php/apps/portaliq/site/{path}` (ConductionNL/hydra#1005).
