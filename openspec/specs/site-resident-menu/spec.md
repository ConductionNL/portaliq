# site-resident-menu Specification

## Purpose
The website's pages and the resident's own items live in two menus. The blue bar carries the website's pages. The resident's own area has its own menu beside the content, grouped as the contributing apps declare, with the name, the way to the own area and sign-out in the header, and the menu folds behind a button on a phone.

## Requirements

### Requirement: A contributed page may name the menu group it belongs to (REQ-SRM-005)

The site's resident menu MUST put every contributed page that declares a `group` under one heading with that name, whichever app contributes it, in the order the groups first appear. A page without a `group` MUST sit under its app's display name, else its app id. When two items in the menu read the same, an app's item MUST carry its app's name.

#### Scenario: Two apps share one heading
- GIVEN dossiq's "Mijn afspraken" and pipelinq's "Mijn verzoeken" both declare `group: "Mijn zaken en verzoeken"`
- AND dossiq's "Mijn uren" declares no group
- WHEN a signed-in resident opens a `/mijn` page
- THEN the menu shows "Mijn zaken en verzoeken" with both items, then "Dossiq" with "Mijn uren"
- @e2e exclude covered by tests/site-resident-menu.spec.mjs 'pages with the same group share one heading across apps, in the order they first appear' (node)

#### Scenario: Two items of one name are told apart
- GIVEN dossiq contributes "Mijn afspraken" in the group "Mijn zaken en verzoeken"
- AND the portal has its own "Mijn afspraken" under "Uw gegevens"
- WHEN the menu renders
- THEN dossiq's item reads "Mijn afspraken (Dossiq)" and the portal's keeps its name
- @e2e exclude covered by tests/site-resident-menu.spec.mjs 'two items of one name in a shared group are told apart by their app' (node)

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
- @e2e exclude covered by tests/site-resident-menu.spec.mjs 'the blue bar holds the website menus only, never the resident items' and 'the menu shows signed in on a /mijn page only; a public page and a signed-out visitor get none' (node)

### Requirement: The resident's own items must sit in a menu beside the content (REQ-SRM-002)

On every `/mijn` page, while a resident is signed in and their navigation is
not empty, the site SHALL show a `nav` landmark beside the content, named by
the name the portal gives its own area ("Mijn Zuiddrecht"; "Mijn omgeving"
without one). It SHALL group the items: overview and messages under the area's
name, themes, the groups contributions name ("Mijn zaken en verzoeken",
"Vragen en contact"), one group per contributing app for a page without a group,
named by the app's label (else its id), then "Uw gegevens"; an empty group SHALL
be left out. Each group's list
SHALL be named by its label. The item of the page on screen SHALL carry
`aria-current="page"` and a visible mark that is not colour alone. No two
items SHALL read the same: where an app's item has the name of another item,
it SHALL carry its app's name too. The inbox item SHALL show the unread
count, read out in words.

#### Scenario: A resident opens their own area

- **GIVEN** a signed-in resident with dossiq and opencatalogi contributing pages
- **WHEN** they open `/mijn/dossiq/verzoeken`
- **THEN** the menu beside the content shows the groups in that order
- **AND** "Mijn verzoeken" is marked as the current page
- **AND** dossiq's "Mijn afspraken" reads "Mijn afspraken (Dossiq)" beside the portal's own "Mijn afspraken"
- @e2e exclude covered by tests/site-resident-menu.spec.mjs 'the resident items go into groups: the own area, cases and requests, one per app, then details', 'the menu is a named landmark with labelled groups and marks the current item' and 'two items of one name in a shared group are told apart by their app' (node)

#### Scenario: A visitor who is not signed in

- **GIVEN** a visitor who is not signed in
- **WHEN** they open `/mijn`
- **THEN** the page shows the ways to sign in and no resident menu

### Requirement: The header must hold the name, the way to the own area and sign-out (REQ-SRM-003)

Signed in, the header's right side SHALL show the account pill, which names who
is signed in and links to `/mijn` under the name of the own area, and the
sign-out button. Signed out it SHALL show
the portal's sign-in links as before.

#### Scenario: The resident goes to their own area

- **GIVEN** a signed-in resident on a public page
- **WHEN** they choose the account pill in the header
- **THEN** the site opens their own area with the resident menu

### Requirement: The menu must fold behind a button on a phone (REQ-SRM-004)

Below 768 px wide the resident menu SHALL stand above the content, its list
hidden behind one button that carries `aria-expanded` and `aria-controls`.
Choosing an item SHALL fold the list. Neither the menu nor the area SHALL make
the page scroll sideways at 390 px.

#### Scenario: A resident on a phone

- **GIVEN** a signed-in resident on a 390 px wide screen
- **WHEN** they open a `/mijn` page
- **THEN** the content shows with one button above it to open the menu
- **AND** the page does not scroll sideways

### Requirement: A portal's layout may place a per-record page with all its rows

A page that declares `perRecord` MUST be named `<app>:<page>` in the resident menu, for each of its rows. When a portal's `residentMenu.groups` names it, every row of that page MUST be placed in that group, in the rows' order, with its name, subline and link, and MUST NOT be listed a second time elsewhere.

#### Scenario: Mijn kinderen comes second, as the board draws it
- GIVEN learniq's page `child` with `perRecord: parentChildren` and the rows Vera ("Groep 7 · Meester Daan") and Sami ("Groep 4")
- AND the portal's layout Mijn Wilgenboom (`overview`, `inbox`), Mijn kinderen (`learniq:child`), Regelen (`learniq:conferences`), Van school (`news`)
- WHEN the guardian opens her own area
- THEN the menu reads Mijn Wilgenboom, Mijn kinderen with Vera and Sami and their sublines, then Regelen with "Oudergesprekken" and its count
- @e2e exclude covered by tests/resident-menu-badges.spec.mjs 'a portal layout places a per-record page with all its rows, in the board order (wilgenboom/MijnMenu)' (node)

### Requirement: A portal may leave items out of the resident menu

A portal MAY declare `residentMenu.leaveOut`, a list of at most 60 item names (the normaliser keeps
the first 60, each once). The site MUST leave those
items out of the resident menu and drop a group that is then empty. `overview` MUST always stay.
Without the key the menu MUST be built as before.

#### Scenario: A school portal without "Mijn zaken en verzoeken"
- @e2e exclude covered by tests/site-look/resident-menu-leave-out.spec.mjs 'leaving its items out removes the group and nothing else' (node --test, run by check:site-look)
- GIVEN a portal with `residentMenu.leaveOut` `["cases", "tasks", "access"]`
- WHEN a signed-in guardian opens the own area
- THEN the menu has no "Mijn zaken en verzoeken" group, and every other group is as before

#### Scenario: Mijn Zuidwaard keeps the board's menu
- GIVEN mijn-zuidwaard's layout Overzicht, Mijn project, Afspraken, Facturen, Berichten, Mijn gegevens and a `leaveOut` of 28 names, among them shillinq's quotes, orders, contracts and payment pages and pipelinq's customer card and bookings
- WHEN Wilma Brands opens her own area
- THEN the menu holds those six groups only, in that order, as board zuidwaard/PtHeader draws it

#### Scenario: Mijn Conduction shows no app under its own name
- GIVEN mijn-conduction's layout Overzicht, Tickets, Documenten, Berichten, Omgeving, Team and a `leaveOut` of 42 names, among them stackiq's service checks, availability, back-ups and changes and incidents
- AND stackiq contributing six client pages, two of which the layout places under Omgeving
- WHEN Fatima opens her own area
- THEN the menu holds those six groups only, and no item named "Stackiq"
- @e2e exclude covered by tests/mijn-conduction-menu-stackiq.spec.mjs 'mijn-conduction places or leaves out every stackiq client page: no raw app tab' (node)

#### Scenario: Nothing declared
- @e2e exclude covered by tests/site-look/resident-menu-leave-out.spec.mjs 'without leaveOut the site builds its "Mijn zaken en verzoeken" group' (node --test, run by check:site-look)
- GIVEN a portal without `residentMenu.leaveOut`
- WHEN the menu is built
- THEN it holds the "Mijn zaken en verzoeken" group as before

### Requirement: A per-record page in a group lists each row with its subtitle

When a contributed page declares `perRecord` and `group`, the resident menu MUST list each row of
that collection as one item of the group, named by the row's title fields, linking to the page with
that row chosen, with the row's `records.subtitleFields` joined by " · " as a second line. Without
`group` it MUST keep one group per row.

#### Scenario: The children of a guardian
- GIVEN a page "Mijn kind" in group "Mijn kinderen", per record of the children, subtitle fields cohort and teacher
- WHEN the menu renders for Vera (Groep 7, Meester Daan) and Sami (Groep 4)
- THEN "Mijn kinderen" holds "Vera" with "Groep 7 · Meester Daan" and "Sami" with "Groep 4"
- @e2e exclude covered by tests/resident-menu-badges.spec.mjs 'a per-record page in a group lists each row as an item with its subtitle' (node)

### Requirement: A menu entry may show the count of a collection

When a page declares `badge.collection`, one of its contribution's collections, the menu MUST
load that collection's rows for the resident and show their number beside the entry when it is
more than 0, with `badge.label` (`{count}` replaced) as its text for screen readers. The phone
button MUST show the total of all counts.

#### Scenario: Conferences to plan
- GIVEN a page "Oudergesprekken" with a badge on a collection holding one row
- WHEN the menu renders
- THEN the entry shows "1" and reads "1 te plannen"
- @e2e exclude covered by tests/resident-menu-badges.spec.mjs 'a page counts the rows of the collection its badge names, once they are known' (node)

#### Scenario: Rows not known yet
- GIVEN the badge collection has not loaded
- WHEN the menu renders
- THEN the entry shows no count
- @e2e exclude covered by tests/resident-menu-badges.spec.mjs 'a page counts the rows of the collection its badge names, once they are known' (node)

### Requirement: The menu may open with whom the resident acts for

When the portal declares `residentMenu.cardLabel` and the session acts for an organisation
(`organisationName`), the menu MUST open with a card showing the label and the organisation's
name. Otherwise it MUST show no card.

#### Scenario: An employer
- GIVEN a portal with card label "U regelt het voor" and a session for Jansen Installatietechniek BV
- WHEN the menu renders
- THEN it opens with "U regelt het voor" and "Jansen Installatietechniek BV"
- @e2e exclude covered by tests/resident-menu-badges.spec.mjs 'the menu renders sublines, the organisation card and the total on the phone button' (node)

### Requirement: A portal may lay out the resident menu and its cases page
A portal MAY declare `residentMenu.groups`: an ordered list of groups, each a `title` and its
`items` by name, where a name is a section of the own area (`overview`, `cases`, `tasks`,
`inbox`, `messages`, `news`, `access`, `details`, `account`) or a contributed page as
`app:page`. The menu MUST then show those groups in that order, `overview` as an item that opens
`/mijn` itself, without icons, and MUST append every item the layout does not name in the groups
the site builds itself, so nothing becomes unreachable. A portal MAY declare
`myCases.display: rows`: the page that lists every case then draws one row per case with its
number, title, tag and the day it is due by. Without either key the menu and the page MUST be as
they were.

#### Scenario: The Zuiddrecht menu
@e2e exclude Static: tests/zuiddrecht-resident-boards.spec.mjs builds the groups from a nav
- GIVEN the Zuiddrecht portal's groups (Mijn Zuiddrecht: overview, inbox; Mijn zaken en verzoeken: cases, tasks; Vragen en contact: portaliq:meldingen; Uw gegevens: details, account)
- AND a nav that also holds access
- WHEN the groups are built
- THEN the five declared groups MUST come first, in order, Overzicht linking to /mijn
- AND Toegang tot zaken MUST follow in the site's own Mijn zaken en verzoeken group

#### Scenario: Mijn zaken as rows
- GIVEN a portal with `myCases.display: rows` and a contribution whose cases collection names a due field
- WHEN Mijn zaken renders
- THEN each case MUST be a row with "Uiterlijk klaar op" and the day in words
- @e2e exclude covered by tests/zuiddrecht-resident-boards.spec.mjs 'Mijn zaken as rows when the portal says so, folder cards otherwise' (node)

### Requirement: A group title may name itself in each language of the site
A group in `residentMenu.groups` MAY declare `titles`: its heading in another language of the
site, by language code (`en`, `en-GB`). The projection MUST keep only codes of two letters with an
optional region and non-empty text. The menu MUST show the title in the page language when the
group declares one for it (else for that language without its region), and `title` otherwise.
Without `titles` the group MUST read as before.

#### Scenario: Esther's menu in English
- GIVEN the MijnOverheid (voorbeeld) groups, each with an English title (Overview, Message box, Open cases, Your details, Settings)
- WHEN Esther opens her own area with English chosen
- THEN the menu's group headings MUST read in English
- AND with Dutch chosen they MUST read Overzicht, Berichtenbox, Lopende zaken, Uw gegevens and Instellingen
- @e2e exclude covered by tests/resident-menu-badges.spec.mjs 'the MijnOverheid (voorbeeld) menu groups read in English with English chosen and in Dutch with Dutch chosen' (node --test, run by check:resident-menu-badges; mutation-checked)

### Requirement: A portal may draw the resident menu in the header bar

A portal MAY set `residentMenu.inHeader` to `true`. While a resident is signed in and the
resident menu has items, the header bar MUST then hold that menu in place of the website's header
menus: each group one entry named by its title. A group of one item MUST lead to that item and show
its count (the unread messages beside the inbox); a group of more MUST lead to its first item and
open its items as a dropdown. The menu beside the content on the `/mijn` pages MUST then be left
out, so every link is on the page once. Signed out, or without the key, the site MUST behave as
before.

#### Scenario: MijnOverheid (voorbeeld) after board rijkshuisstijl/PtHeader
- GIVEN the portal `mijnoverheid-voorbeeld` with `residentMenu.inHeader: true` and the groups Overzicht, Berichtenbox, Lopende zaken, Uw gegevens, Instellingen
- WHEN Esther van Dam signs in and opens her overview
- THEN the bar in the primary colour lists those five groups, Berichtenbox with her unread count
- AND the overview has no menu column beside it

#### Scenario: Signed out
@e2e exclude Unit test in node: tests/resident-menu-in-header.spec.mjs
- GIVEN the same portal
- WHEN a visitor who is not signed in opens the start page
- THEN the header shows no resident items

#### Scenario: Nothing declared keeps the resident menu beside the content
- GIVEN a portal without `residentMenu.inHeader`
- WHEN a signed-in resident opens `/mijn`
- THEN the bar shows the website's pages and the resident menu stands beside the content

### Requirement: A portal may name a contributed page its own way

A portal's `residentMenu` MAY declare `labels`: per item name of a contributed page (`app:page`), a name per language code. The server MUST keep at most 40 such pages, each with only language codes and non-empty names, and MUST drop a name that is no `app:page` name. The site MUST read the name for the page language, else for that language's base (`en` for `en-GB`), as the page's label in the menu, its heading and its breadcrumb; a page or a language without one MUST keep the app's own label.

#### Scenario: Mijn Zuidwaard calls the invoices page Facturen
- GIVEN mijn-zuidwaard's `residentMenu.labels` names `shillinq:salesInvoices` `{nl: Facturen, en: Invoices}`, and shillinq calls the page "Mijn rekeningen"
- WHEN Wilma Brands opens her invoices
- THEN the menu item, the page heading and the breadcrumb read "Facturen" (English: "Invoices"), as on board zuidwaard/PtInvoices
- @e2e exclude covered in part by tests/Unit/Service/Cms/PortalResidentMenuTest.php::testAPortalNamesAContributedPageItsOwnWay (phpunit: the portal's label for `shillinq:salesInvoices` reaches the site as Facturen and Invoices, and a malformed one is dropped); no test reads the menu item, the page heading and the breadcrumb on the rendered page

### Requirement: A portal may name a page that keeps out of the menu

A contributed page that declares `menu: false` MUST stay out of the resident menu, except on a portal whose `residentMenu.groups` names it as `app:page`: there it MUST stand in the group that names it, like any other named item. Every other portal MUST keep it out, so an app can offer a page that only the portals designed with it show.

#### Scenario: Mijn Lindenmark shows dossiq's documents page
- GIVEN dossiq contributes `mijnDocumenten` with `menu: false`, and mijn-lindenmark's `residentMenu.groups` has a group "Documenten" naming `dossiq:mijnDocumenten`
- WHEN Noor Lindqvist is signed in on Mijn Lindenmark
- THEN the menu has "Documenten", as board frankendesk/PtHeader draws it
- AND on a portal whose groups do not name it, no "Documenten" item appears
- @e2e exclude covered by tests/site-resident-menu.spec.mjs 'a page that keeps out of the menu joins it only where the portal names it' (node)

### Requirement: A portal's layout may place a plain link
A group in `residentMenu.groups` MAY hold, beside section and page names, a plain link
`{name, names?, link}`: `link` an in-site route that starts with one slash, `name` its text in the
site's language and `names` its text per other language. The menu SHALL place it where the layout
declares it, and in the header bar a group holding only that link SHALL be one entry leading to the
route. A link to another site, a protocol-relative link or a link without a name SHALL be left out.

#### Scenario: the KVK header bar holds the change form
- GIVEN the portal `mijn-kvk` with the group "Wijziging doorgeven" holding `{name: "Wijziging doorgeven", link: "/verhuizing-doorgeven"}` and `residentMenu.inHeader: true`
- WHEN Fenna is signed in
- THEN the header bar shows "Wijziging doorgeven" after "Mijn gegevens", leading to `/verhuizing-doorgeven`
- @e2e exclude covered by tests/resident-menu-link-items.spec.mjs 'the layout places a link item where it is declared, and the bar draws it as an entry' and 'the KVK portal draws its menu in the header bar as board kvk/PtHeader names it' (node)

#### Scenario: a link elsewhere is left out
- GIVEN a group holding `{name: "Elders", link: "https://example.com/"}`
- WHEN the portal record is projected for the site
- THEN the group holds no item for it
- @e2e exclude covered by PortalResidentMenuTest::testAGroupMayHoldAPlainLink (phpunit)

#### Scenario: a link reads its name in the page language
- GIVEN `{name: "Wijziging doorgeven", names: {en: "Report a change"}, link: "/verhuizing-doorgeven"}`
- WHEN the page language is `en-GB`
- THEN the item is named "Report a change"
- @e2e exclude covered by tests/resident-menu-link-items.spec.mjs 'a link item reads its name in the page language' (node)

### Requirement: The resident menu in the header marks the list a record was opened from
When a portal draws the resident menu in the header bar, the bar SHALL mark the same item the side menu would: on a
case opened from "Mijn zaken" that is the "Mijn zaken" item. A portal without `inHeader` SHALL be unchanged.

#### Scenario: Fenna's case page marks Mijn zaken
- GIVEN mijn-kvk with `residentMenu.inHeader: true` and a "Mijn zaken" group holding `cases`
- WHEN Fenna opens a case from Mijn zaken (route `/mijn/dossiq/mijnZaken/<id>`)
- THEN the "Mijn zaken" tab carries `aria-current="page"`
- @e2e exclude covered by tests/site-resident-menu.spec.mjs 'on a case opened from "Mijn zaken" the menu marks "Mijn zaken"; a route of its own item stays its own' (node)

### Requirement: A portal may make its declared groups the whole resident menu
A portal's `residentMenu` MAY set `onlyDeclared: true`. The resident menu SHALL then hold only the groups
the portal declares, and a contributed page those groups do not place SHALL be left out of the menu. Without
the key, or with any other value, the pages the groups do not place SHALL follow them as before.

#### Scenario: an app the layout does not place gets no tab
- **GIVEN** mijn-conduction with `residentMenu.onlyDeclared: true` and an app that contributes a page its groups do not name
- **WHEN** a signed-in client opens the own area
- **THEN** no menu group reads the app's own name
- @e2e exclude covered by tests/mijn-conduction-menu-stackiq.spec.mjs 'onlyDeclared leaves an unplaced app out of the menu' (node: with onlyDeclared no group reads the unplaced app's name)

#### Scenario: other portals keep the rest of the pages
- **GIVEN** a portal without `onlyDeclared`
- **WHEN** an app contributes a page its groups do not name
- **THEN** that page follows the declared groups in a group of its own
- @e2e exclude covered by tests/mijn-conduction-menu-stackiq.spec.mjs 'onlyDeclared leaves an unplaced app out of the menu' (node: without onlyDeclared the unplaced app's page stands in a group of its own)

### Requirement: A dropdown of the resident menu may close with a counted line
A portal's `residentMenu` MAY declare `summaries`, keyed by the name (`app:page`) of an item that has a count under `residentMenu.badges`, each with `texts` (a text per language code) and optional `counts` (named counts, each a `where` over the item's counted rows). The portal SHALL keep only keys that name an item, at most 10 of them, texts under language codes, and at most 5 named counts; the name `count` is reserved for the item's own counted rows. While the menu stands in the header bar, a dropdown SHALL end with the line of its first summarised item that has counted rows, in the page language, with `{count}` and each named count filled from the rows the badge counts. A dropdown with no summarised item with counted rows SHALL draw no line.

#### Scenario: the Tickets flyout closes with its count
- **GIVEN** mijn-conduction summarising `pipelinq:organisationRequests` as "{count} open, {waiting} wachten op jou", with waiting the rows in status `awaiting_customer`
- **WHEN** a signed-in client reading Dutch with three open tickets, one awaiting the customer, opens the Tickets dropdown in the header bar
- **THEN** the dropdown ends with the line "3 open, 1 wachten op jou"
- @e2e exclude covered by tests/resident-menu-in-header.spec.mjs 'a dropdown carries the portal summary line of its counted item (PtChrome)' and 'the dropdown draws the summary line and mijn-conduction declares it' (node, check:site-resident-menu)

#### Scenario: nothing counted, no line
- **GIVEN** the same summary
- **WHEN** the client has no counted tickets
- **THEN** the Tickets dropdown draws no counted line
- @e2e exclude covered by tests/resident-menu-in-header.spec.mjs 'a dropdown carries the portal summary line of its counted item (PtChrome)' (node: no counted rows, another language or no summaries give no line)

#### Scenario: a summary of something that is not an item is dropped
- **GIVEN** `summaries` with a key that is not an `app:page` name, or a named count called `count`
- **WHEN** the portal projects its resident menu
- **THEN** that key or that named count is not in the projected summaries
- @e2e exclude covered by tests/Unit/Service/Cms/PortalResidentMenuTest.php testAPortalSummarisesADropdown (PHPUnit: a key that names no item and a named count called count are left out)

### Requirement: A portal's layout may name a placed item in the menu only

A group item of `residentMenu.groups` MAY be an object `{item, name, names}`. The site MUST place the section or contributed page that `item` names exactly as it places a plain name: in the same group and position, with the same key, link, count and description, and left out when the plain name would be left out. In the menu the item MUST read `names` in the page language, else `name`, else its own name. The page heading and the breadcrumb MUST keep the names they have without the entry. Any other object, or an `item` that is not a non-empty text, MUST NOT be read as such an entry.

#### Scenario: mijn-conduction's Tickets dropdown
- **GIVEN** mijn-conduction places `{item: "pipelinq:organisationRequests", name: "Mijn tickets", names: {en: "My tickets"}}` first in its Tickets group, as board conduction/PtChrome draws it
- **WHEN** a signed-in client whose portal has pipelinq's client requests page opens the Tickets dropdown in Dutch and in English
- **THEN** the first item reads "Mijn tickets" and "My tickets" and leads to the client requests page, and that page's heading and breadcrumb still read "Tickets"
- @e2e exclude covered by tests/resident-menu-renamed-items.spec.mjs 'mijn-conduction lists its tickets as Mijn tickets first under Tickets, in Dutch and English' and 'the page heading and breadcrumb name stay Tickets' (node)

#### Scenario: The page is not there
- **GIVEN** the same layout on a portal without pipelinq
- **WHEN** the menu is built
- **THEN** the Tickets group holds no entry for it and starts with Ticket aanmaken
- @e2e exclude covered by tests/resident-menu-renamed-items.spec.mjs 'without pipelinq the renamed item is left out, as the contributed page is' (node)

#### Scenario: Not such an entry
- **GIVEN** a group item that is text, a plain link `{name, link}`, an empty object or `{item: ""}`
- **WHEN** the menu is built
- **THEN** it is not read as a renamed item
- @e2e exclude covered by tests/resident-menu-renamed-items.spec.mjs 'anything else is no renamed item' (node) and tests/Unit/Service/Cms/RenamedMenuItemTest.php::testAnythingElseIsNoRenamedItem (phpunit)

### Requirement: A dropdown summary may stand under its own item

A `residentMenu.summaries` entry MAY declare `placement`, `foot` or `item`; without it the placement MUST be `foot`. With `foot` the counted line MUST stand at the foot of the dropdown, as before. With `item` the line MUST stand under the summarised item in place of that item's description, and the dropdown MUST NOT draw it at its foot. When nothing is counted there MUST be no line, and the item MUST keep its own description.

#### Scenario: mijn-conduction counts its tickets under Mijn tickets
- **GIVEN** mijn-conduction's ticket summary says `placement: "item"`, as board conduction/PtChrome draws it
- **WHEN** a signed-in client with 2 open tickets and 1 waiting on them opens the Tickets dropdown
- **THEN** the line "3 open, 1 wachten op jou" stands under the ticket item in place of its description, and the dropdown has no line at its foot
- @e2e exclude covered by tests/resident-menu-in-header.spec.mjs 'a summary with placement item stands under its own item, not at the foot (PtChrome)' (node)

#### Scenario: Nothing counted
- **GIVEN** the same summary and no counted rows
- **WHEN** the dropdown is opened
- **THEN** the item shows its own description and there is no counted line
- @e2e exclude covered by tests/resident-menu-in-header.spec.mjs 'a summary with placement item stands under its own item, not at the foot (PtChrome)' (node: no counted rows keep the item's own description)

#### Scenario: A summary without placement
- **GIVEN** a summary with no `placement`
- **WHEN** its dropdown has counted rows
- **THEN** the line stands at the foot of the dropdown, as before
- @e2e exclude covered by tests/resident-menu-in-header.spec.mjs 'a dropdown carries the portal summary line of its counted item (PtChrome)' (node: a summary without placement closes the dropdown)
