# Site-wide search

## Why

On the zuiddrecht demo the header search box ("Zoeken op de website") and the menu item "Woo-publicaties" both open `/zoeken`, and that page is the Woo search. A resident who looks for the waste calendar only finds Woo publications. Story: ConductionNL/portaliq#6045.

## What changes

- A site search block (`nlSiteSearch`) reads the portal's own public reads side by side for one term: the content search (pages, news, and pages under a product route), the subject read and the publication read. It lists the matches with their kind, title, a short text and a link, with a kind filter that keeps the count per kind visible.
- The header search leads to the site search page; the Woo search gets its own route, and an old Woo search address with filters moves there.
- A Woo publication in the site search opens its publication page, which links to the Woo search with the same term.

## Impact

- Amends `site-search` and `portal-public-search`; the Woo page stays under `portal-federated-search`.
- No new server route: every result comes from a read that already decides what an anonymous visitor may see.
