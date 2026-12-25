# Closed portal

## Why
A client portal such as mijn.conduction.nl or mijn.commonground.nu has nothing to show a visitor who
is not signed in. Ruben (20 Dec 2026): "both land in a sort of startup page but they should land at
their designed login pages (there is no need for a landing page for these environments) and being a
closed off environment is a valid scenario for portaliq so it should support it"
(env-portal-match-1220, part E). `startsInOwnArea` only moves `/`; every other route, the header's
marketing menu and the content API stay open.

## What changes
- A portal record MAY set `closed: true`. For a caller without a portal session:
  - the content API refuses every page with the gate's 401 `authentication_required` (and its
    modes), except the accessibility statement (`/toegankelijkheid`) and the in-site pages the
    portal's footer menus link to (its legal pages);
  - the page list names only those public pages, the menus are only the footer menus (no header
    menu), and the glossary, news, search, lookup, catalogue and contributions answer 401;
  - the site's start (`/`) opens the own area, so the visitor sees the designed sign-in board, and
    any other refused route shows that sign-in in place.
- The reset path ("Vergeten?") lives in the own area and on the identity API, so it stays open.
- A signed-in caller reads the portal as before; after sign-in the client lands on the overview.
- mijn-conduction and mijn-commonground set `closed: true`.

## Not in this change
- The staff sign-in and the identity API are unchanged.
- The Cloudflare Worker's interim redirect of `/` is removed by the laptop once this ships.
