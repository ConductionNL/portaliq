## MODIFIED Requirements

### Requirement: The blue bar must carry the website's pages only (REQ-SRM-001)

The site's header menus SHALL be the portal's CMS header menus (position 0),
signed in or not. The signed-in navigation SHALL NOT be added to them. The one
exception is a portal that draws the resident menu in the bar (see "A portal
may draw the resident menu in the header bar"); its bar then holds the resident
menu instead of the website's pages, never both.

#### Scenario: A signed-in resident on a public page

- **GIVEN** a resident who is signed in, on a portal without `residentMenu.inHeader`
- **WHEN** they open a public page of the site
- **THEN** the blue bar shows the website's pages and none of the resident's items
- **AND** the page shows no resident menu and keeps its full width

## ADDED Requirements

### Requirement: A portal may draw the resident menu in the header bar

A portal MAY set `residentMenu.inHeader` to `true`. While a resident is signed in and the
resident menu has items, the header bar MUST then hold that menu in place of the website's header
menus: each group one entry named by its title. A group of one item MUST lead to that item and show
its count (the unread messages beside the inbox); a group of more MUST lead to its first item and
open its items as a dropdown. The menu beside the content on the `/mijn` pages MUST then be left
out, so every link is on the page once. Signed out, or without the key, the site MUST behave as
before.

#### Scenario: MijnOverheid (voorbeeld) after board rijkshuisstijl/PtHeader
@e2e exclude Unit test in node: tests/resident-menu-in-header.spec.mjs; the live bar checked on MijnOverheid (voorbeeld)
- GIVEN the portal `mijnoverheid-voorbeeld` with `residentMenu.inHeader: true` and the groups Overzicht, Berichtenbox, Lopende zaken, Uw gegevens, Instellingen
- WHEN Esther van Dam signs in and opens her overview
- THEN the bar in the primary colour lists those five groups, Berichtenbox with her unread count
- AND the overview has no menu column beside it

#### Scenario: Signed out
@e2e exclude Unit test in node: tests/resident-menu-in-header.spec.mjs
- GIVEN the same portal
- WHEN a visitor who is not signed in opens the start page
- THEN the header shows no resident items

#### Scenario: Nothing declared
@e2e exclude PHPUnit PortalResidentMenuTest::testTheMenuInTheHeaderBarIsProjectedOnlyWhenTrue
- GIVEN a portal without `residentMenu.inHeader`
- WHEN a signed-in resident opens `/mijn`
- THEN the bar shows the website's pages and the resident menu stands beside the content
