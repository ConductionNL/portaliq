# site-navigation Specification

## Purpose
Links on a portal site: links to a record or a search result keep the portal and the route, and menu links to a site page carry the site's own address.

## Requirements

### Requirement: A link to a record or a search result keeps the portal and the route (REQ-RSL-001)
A link the site writes to one record on its list page (`record`), to a search result and to an intake form MUST be built in the addressing of the host (`addressOfRoute`): the `portal` and `lang` of the current address MUST stay, and a record link MUST keep the route of the page it is listed on.

#### Scenario: A council meeting from the list on a shared host
@e2e exclude Node: tests/record-and-search-links.spec.mjs
- GIVEN the Zuiddrecht site is served as `?portal=zuiddrecht&route=/bestuur/vergaderingen`
- WHEN a visitor opens a meeting from the list
- THEN the link carries `portal=zuiddrecht`, `route=/bestuur/vergaderingen` and `record=<id>`

#### Scenario: A search result on a host that serves the site at its root
@e2e exclude Node: tests/record-and-search-links.spec.mjs
- GIVEN the site is served at the root of its host
- WHEN a visitor opens a search result
- THEN the link is the short address of the result's page

### Requirement: A menu link to a site page carries the site's own address

A link in the header menu, the menu block or the footer that names a page of the site (a path starting with one `/`) MUST carry the address that opens that page in the site's addressing: the short address on a host that serves the site at its root, the long address with the portal and the route anywhere else. A click MUST still move to the route in place. A link to another site, a `mailto:` or a `tel:` address MUST stay as authored.

#### Scenario: The site under the app path
- GIVEN the site is served at `/index.php/apps/portaliq/site?portal=zuiddrecht`
- WHEN the header menu shows "Woo-publicaties" for `/zoeken`
- THEN its link is `/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fzoeken`
- @e2e exclude covered by tests/site-address.spec.mjs 'links are long addresses anywhere else, exactly as before' (node)

#### Scenario: The site on its own domain
- GIVEN the host serves the site at its root
- WHEN the header menu shows `/zoeken`
- THEN its link is `/zoeken` on that host
- @e2e exclude covered by tests/site-address.spec.mjs 'links are short addresses on a host that serves the site at its root' (node)

#### Scenario: The footer
- GIVEN the site is served under the app path
- WHEN the footer shows a column link, a legal link, its button or a contact link to a site page
- THEN each carries the long address, and a link to another site stays as authored

### Requirement: A menu link may switch the page to another language

A menu or footer link authored as only `?lang=<tag>` (for example the footer's "English" on a board) MUST open the page on screen in that language: its address is the current address with `lang` set to the tag and no fragment, so the portal (`?portal=`) and the page (`route` or path) stay. Followed as authored, the browser would replace the whole query and lose both. Any other link keeps the addressing of the requirement above.

#### Scenario: The footer's English link on the app path
- GIVEN the ministry portal is served at `/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld&route=%2Fcontact`
- WHEN the footer shows "English" authored as `?lang=en`
- THEN its link is the same address with `lang=en`, so the contact page opens in English on the same portal
- @e2e exclude covered by tests/menu-language-link.spec.mjs 'a language link keeps the portal and the page on the address' (node)

#### Scenario: Not a language link
- GIVEN a link `/contact`, `https://example.com/?lang=en` or `?lang=en&x=1`
- THEN it is not a language link and keeps its own addressing
- @e2e exclude covered by tests/menu-language-link.spec.mjs 'any other link is not a language link' (node)

### Requirement: A block link to a site page carries the site's own address

A link a page block draws to a page of the site (a path starting with one `/`) MUST carry the address that opens that page in the site's addressing, as the menus and the footer do: the hero's popular links and actions, the portal counts, the featured subjects, and the public detail's documents and secondary link. A query on the link MUST stay on the address beside the route. A click MUST still move to the route in place. A link to another site, a `mailto:` or a `tel:` address MUST stay as authored.

#### Scenario: Veel gezocht under the app path
- GIVEN the site is served at `/index.php/apps/portaliq/site?portal=zuiddrecht`
- WHEN the home page's hero shows "Grof afval" for `/afval`
- THEN its link is `/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fafval`
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'a block link to a site route takes the site address; another link stays as authored' and 'the hero writes its popular links and actions in the site address' (node)

#### Scenario: A count links to a filtered search
- GIVEN a portal count links to `/zoeken?f.wooCategory=c1`
- WHEN the site is served under the app path
- THEN the link carries `route=/zoeken` and `f.wooCategory=c1`
- @e2e exclude covered by tests/portal-counts.spec.mjs 'each count links to a filtered search' (node)

### Requirement: A record page's back link keeps the portal and the route (REQ-RR3-003)

The link back to the list on a public record (a meeting, a decision, a council member) SHALL be the page's own address in its addressing, with the portal (`?portal=`) and the language (`?lang=`) kept and `?record=` removed.

#### Scenario: Back to all meetings
@e2e exclude covered by tests/public-records.spec.mjs 'the back link keeps the portal, the route and the language, and drops the record (REQ-RR3-003)' (node)


- **GIVEN** a visitor on `/index.php/apps/portaliq/site?portal=zuiddrecht&route=/bestuur/vergaderingen&record=p1`
- **WHEN** they follow "Alle vergaderingen"
- **THEN** they land on `?portal=zuiddrecht&route=/bestuur/vergaderingen`

### Requirement: A publication ends the breadcrumb with its own title (REQ-RR3-004)

The publication detail block SHALL tell the page the publication's title once it is read, so the breadcrumb ends with that title; when the publication is not found it SHALL tell nothing and the trail keeps the page's words.

#### Scenario: A publication's trail
@e2e exclude covered by tests/publication-subject-title.spec.mjs (node test): the block tells the page the publication's title once it is read, and nothing when it is not found


- **GIVEN** the publication "Inspectierapport openbare verlichting wijk Lindelaan 2026" at `/publicatie/<id>`
- **WHEN** a visitor opens it
- **THEN** the breadcrumb reads "Home › Publicatie › Inspectierapport openbare verlichting wijk Lindelaan 2026"

### Requirement: A portal may show its own area without a breadcrumb
A portal record MAY set `ownAreaBreadcrumb: false`. The site SHALL then draw no breadcrumb on any page
of the own area, signed in or on its sign-in step. Without the key, or with any other value, the site
SHALL draw the trail as before.

#### Scenario: Mijn KVK has no trail
- **GIVEN** the portal `mijn-kvk` with `ownAreaBreadcrumb: false`
- **WHEN** Fenna opens the overview at `/mijn` signed in
- **THEN** the page shows no breadcrumb and the greeting follows the header
- @e2e exclude covered by tests/not-found-without-breadcrumb.spec.mjs 'a portal with ownAreaBreadcrumb false draws no trail on its signed-in own area' (node --test, run by check:node-specs-rest; mutation-checked)

#### Scenario: other portals keep their trail
- **GIVEN** a portal record without `ownAreaBreadcrumb`
- **WHEN** a resident opens `/mijn` signed in
- **THEN** the breadcrumb reads "Home > Mijn omgeving > Overzicht" as before
- @e2e exclude covered by tests/not-found-without-breadcrumb.spec.mjs 'a portal without ownAreaBreadcrumb keeps the trail: Home, Mijn omgeving, the page' (node --test, run by check:node-specs-rest; mutation-checked)

### Requirement: A portal may start in its own area
A portal record MAY set `startsInOwnArea: true`. The site SHALL then open the own area (`/mijn`) when a
visitor opens the portal's start (`/`), and put `/mijn` in the address: a visitor who is signed out
sees the portal's sign-in page, a signed-in client sees the overview. Without the key, or with any
other value, `/` SHALL open the portal's start page as before.

#### Scenario: Mijn Conduction opens on its sign-in page
- **GIVEN** the portal `mijn-conduction` with `startsInOwnArea: true` and a split `signInPage`
- **WHEN** a visitor who is not signed in opens `https://mijn.conduction.nl/`
- **THEN** the address reads `/mijn` and the page is the split sign-in page: the cobalt panel at the left, the "Inloggen" card at the right (board conduction/PtSignIn)

#### Scenario: a signed-in client lands on the overview
- **GIVEN** the same portal and a signed-in client
- **WHEN** they open `/` or follow the logo
- **THEN** the overview at `/mijn` opens (board conduction/PtHome)
- @e2e exclude covered by tests/client-portal-chrome.spec.mjs 'mijn-conduction starts in its own area' (node)

#### Scenario: other portals keep their start page
- **GIVEN** a portal record without `startsInOwnArea`
- **WHEN** a visitor opens `/`
- **THEN** the portal's start page opens as before
- @e2e exclude covered by tests/client-portal-chrome.spec.mjs 'mijn-conduction starts in its own area' (node) and PortalShellTest::testTheOwnAreaKeepsItsTrailUnlessThePortalSaysFalse (phpunit)
