## MODIFIED Requirements

### Requirement: A closed portal's sign-in fills the page
On a closed portal (`closed: true`) the site SHALL show its sign-in page to a signed-out visitor as
the whole page: without the header region, the hero region and the footer region, so no site
header, menu, breadcrumb or footer stands around it, and the sign-in fills the viewport edge to
edge. The portal's languages and its legal links (the accessibility statement and the links of the
footer's legal strip, plus the footer column that links the statement, since that column is not shown) SHALL stay reachable from a short row inside the page. Signed in, on a legal
page, and on an open portal the site SHALL keep its header and footer as before. A sign-in page
that says `chrome: true` SHALL keep the header and footer regions around the sign-in too, as board
commonground/PtSignIn draws it; any other value of `chrome` SHALL change nothing.

#### Scenario: the sign-in of a closed portal has no site chrome
- **GIVEN** the portal `mijn-conduction` with `closed: true` and a split sign-in page
- **WHEN** a visitor who is not signed in opens `https://mijn.conduction.nl/`
- **THEN** the page holds no site header and no site footer, the brand panel and the form together span the full width and at least the full height of the viewport
- **AND** a row in the page links the other language and the accessibility statement
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'a closed portal signed out on its sign-in is the whole page', 'the header, hero and footer regions stay out of a full-page sign-in', 'the split fills the viewport and lets go of the reading width' and 'the languages and legal links stay reachable inside the page' (node)

#### Scenario: a sign-in page that keeps the site chrome
- **GIVEN** the portal `mijn-commonground` with `closed: true` and a split sign-in page with `chrome: true`
- **WHEN** a visitor who is not signed in opens `/apps/portaliq/site/mijn?portal=mijn-commonground`
- **THEN** the site header stands above the sign-in and the footer band below it, as board commonground/PtSignIn draws them
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'an open portal, a session or a public page keep the chrome' and tests/Unit/Service/Cms/PortalSignInTextTest.php testChromeTrueReachesThePageAndOtherValuesDoNot (node, PHPUnit); rendered and measured with compdiff on a live stack in the PR
