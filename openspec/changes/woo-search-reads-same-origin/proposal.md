# The Woo search reads publications from the site's own origin

## Why
On zuiddrecht.nl the Woo page calls `/index.php/apps/opencatalogi/api/federation/publications` on the site's own host. The Worker in front of the site only forwards portaliq, thematiq and theming paths, so that call is redirected to the workplace host and the Content-Security-Policy blocks it. The page lists nothing.

## What changes
- `GET /portal/api/site/publications` also passes the search term and its switches, the order, the facet request and a filter on a plain field name (a period as `[gte]` and `[lte]`, several ticked values as `[0]`, `[1]`).
- A new `GET /portal/api/site/publications/{id}` reads one publication by a plain id or slug, and keeps a 410 with its withdrawal notice.
- The search block, the publication page and the suggestion and document helpers default to these routes, and the zuiddrecht site and the demo-portal repair stop naming the opencatalogi endpoint.

## Impact
The routes are public reads and answer what the anonymous opencatalogi endpoint already answers. Other routes and verbs are not reachable. The CSP and the Worker stay as they are.
