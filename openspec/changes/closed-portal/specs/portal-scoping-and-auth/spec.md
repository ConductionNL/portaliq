## ADDED Requirements

### Requirement: A portal may be closed to signed-out visitors
A portal record MAY set `closed: true`. For a caller without a portal session the content API SHALL
then refuse every page with 401 `authentication_required` and the portal's sign-in modes, except the
accessibility statement route `/toegankelijkheid` and the in-site routes that the portal's footer
menus (every menu whose position is not 0) link to. The page list SHALL name only those routes, the
menus SHALL be only the footer menus, and the glossary, news, search, lookup, catalogue and
contribution reads SHALL answer the same 401. The site SHALL open the own area at `/`, so a
signed-out visitor sees the portal's sign-in page, and SHALL show that sign-in on any other refused
route. A caller with a session SHALL read the portal as on an open portal. Without the key, or with
any other value, the portal SHALL stay open as before. The check SHALL be made by the server, not
only by the site.

#### Scenario: a signed-out visitor opens a closed portal's start
- **GIVEN** the portal `mijn-commonground` with `closed: true`
- **WHEN** a visitor who is not signed in opens `https://mijn.commonground.nu/`
- **THEN** the address reads `/mijn` and the page is the portal's sign-in page, without the header menu "Wat je krijgt / De apps / Pakketten / Hoe het werkt / Vertrouwen"

#### Scenario: the content API refuses a non-public page
- **GIVEN** the same portal
- **WHEN** a caller without a session reads `GET /api/content/page?route=/&portal=mijn-commonground`
- **THEN** the answer is 401 with `error: authentication_required` and the portal's modes

#### Scenario: the legal pages stay public
- **GIVEN** the same portal, whose footer menu links to `/toegankelijkheid`
- **WHEN** a caller without a session reads that page
- **THEN** the page is served

#### Scenario: a signed-in client reads the portal as before
- **GIVEN** the same portal and a caller with a portal session
- **WHEN** they read the menus and the page at `/`
- **THEN** every menu and the page are served as on an open portal
