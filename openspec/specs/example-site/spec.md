# example-site Specification

## Purpose
The Zuiddrecht example site: its organisation and fictitious contact details, and the public pages it ships, such as the software catalogue, the service status and the organisation registration form.

## Requirements

### Requirement: The Zuiddrecht example site names its organisation and fictitious contact details
The shipped Zuiddrecht site MUST declare `organisation: zuiddrecht`, the slug of the OpenRegister organisation the Zuiddrecht example set creates and the organisation of the portal accounts it writes. Its texts MUST NOT hold the placeholders `[telefoonnummer]`, `[e-mailadres]` or `[adres]`; contact details MUST be fictitious (an e-mail address on `zuiddrecht.example`, a phone number marked as an example in the footer), except that a text about direct danger MUST name 112.

#### Scenario: The shipped site
- GIVEN `lib/Settings/sites/zuiddrecht.json`
- WHEN it is read
- THEN its portal names organisation `zuiddrecht` and no text holds a bracketed placeholder
- @e2e exclude covered by tests/example-site.spec.mjs 'the Zuiddrecht site names its organisation and no placeholder text' (node)

### Requirement: The example site shows stackiq's software catalogue to anyone

The Zuiddrecht example site SHALL have a page `/softwarecatalogus` that places the public records block on stackiq's `softwareCatalogue` list with a search label, and the page SHALL require the app `stackiq`, so it is left out where stackiq is not installed.

#### Scenario: A visitor searches the software catalogue without signing in
@e2e exclude The page is configuration over the public records block, which portaliq's own e2e covers; tests/site-software-catalogue.spec.mjs asserts the placement and tests/example-site.spec.mjs the props.

- **GIVEN** an instance with stackiq installed and published applications
- **WHEN** a visitor opens /softwarecatalogus on the Zuiddrecht site
- **THEN** the page lists the published applications with supplier and licence
- **AND** choosing one opens its record with its reference components

#### Scenario: Without stackiq the page is not installed

- **GIVEN** an instance without stackiq
- **WHEN** the example site is installed
- **THEN** it has no /softwarecatalogus page
- @e2e exclude covered by ExampleSiteCatalogueTest::testWithoutStackiqTheSoftwareCatalogueIsNotInstalled (phpunit)

### Requirement: The example site shows the status of the services

The Zuiddrecht example site SHALL have a published `/status` page, needing
opencatalogi, whose public table reads opencatalogi's `serviceStatus` kind with
the columns Dienst, Toelichting and Status, and the footer menu "Over deze
website" SHALL link to it.

#### Scenario: A visitor checks whether the Woo request form works

- **GIVEN** opencatalogi reports "Woo-verzoek indienen" as Verstoring
- **WHEN** a visitor opens /status
- **THEN** the table lists "Woo-verzoek indienen" with its explanation and "Verstoring"
- @e2e exclude covered by tests/site-service-status.spec.mjs 'a visitor reads the service, its explanation and its state under the column names Dienst, Toelichting and Status' (node --test, run by check:specs)

### Requirement: An example site can ship a form with the page that shows it

An example site declaration MAY list `forms`, each a `form` object keyed by its `externalReference`. The installer SHALL create the forms for the site's portal before its pages, keep a form whose key is already installed, and write into each page's `form` block that names a `formKey` the installed form's id as `formId`. A form that requires an app SHALL be left out where that app is not installed.

#### Scenario: The registration form arrives with the catalogue page
@e2e exclude An install-time mapping; tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php asserts the form is created first and the page block carries its id.

- **GIVEN** the Zuiddrecht example site declaring the form with externalReference `organisation-registration` and a page whose form block names `formKey: organisation-registration`
- **WHEN** an administrator installs the example site
- **THEN** the form exists for the Zuiddrecht portal and the page's form block carries its id as `formId`

### Requirement: The example site lets an organisation register from the software catalogue

The Zuiddrecht site's `/softwarecatalogus` page SHALL show a registration form whose destination is stackiq's organisation schema with `registrationStatus` `pending` fixed, asking the organisation's name, type, OIN, website and the contact's name and e-mail address. Page, form and link SHALL require stackiq.

#### Scenario: A supplier registers without an account
@e2e exclude Writes into another app's register on the shared instance; tests/site-software-catalogue.spec.mjs asserts the placement and the destination, stackiq's AnonymousRegistrationListenerTest the stored status.

- **GIVEN** a visitor on /softwarecatalogus who is not signed in
- **WHEN** they fill in "Open Kaart BV", choose Leverancier and send the form
- **THEN** stackiq stores the organisation with `registrationStatus` `pending`

### Requirement: An administrator must be able to install an example site with one command

`occ portaliq:example-site:install <site>` MUST write the portal, menus, pages and news items of
the named declaration (`lib/Settings/sites/<site>.json`) into the portaliq register. It MUST write
only what is missing: a portal found by its slug, a menu found by position and title, a page found
by its route and a news item found by its title are left exactly as they are. It MUST record the
id of every object it creates. An unknown site MUST end with exit code 1 and the list of sites
that exist.

#### Scenario: A fresh instance
@e2e exclude Needs a Nextcloud with OpenRegister; covered by PHPUnit tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php and the coordinator's live check
- GIVEN an instance without a portal `zuiddrecht`
- WHEN an administrator runs `occ portaliq:example-site:install zuiddrecht`
- THEN the portal, 3 menus, 33 pages and 4 news items exist, and the command exits 0

#### Scenario: A second run
@e2e exclude covered by tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php::testASecondRunChangesNothing (phpunit)
- GIVEN the site was installed and an editor changed the home page
- WHEN the command runs again
- THEN nothing is written and the changed home page is as the editor left it
- @e2e exclude covered by ExampleSiteInstallerTest::testASecondRunChangesNothing (phpunit)

#### Scenario: An unknown site
@e2e exclude PHPUnit tests/Unit/Command/ExampleSiteCommandsTest.php
- GIVEN no declaration named `nergens`
- WHEN the command runs with `nergens`
- THEN it exits 1 and names `zuiddrecht`

### Requirement: The install must prove what arrived

After writing, the install MUST read the instance back and compare it with the declaration: per
type the number of declared objects found, and per object every declared key, at any depth, that
the stored object does not hold with the declared value. A missing object or a lost key MUST be
named in the output and MUST end the command with exit code 2. The answer of the write itself MUST
NOT be used as proof.

#### Scenario: The register drops a key
@e2e exclude covered by tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php::testAKeyTheRegisterDropsIsNamed (phpunit)
- GIVEN a register whose portal schema does not know `headerSearch`
- WHEN the site is installed
- THEN the report names `portal zuiddrecht: headerSearch.label` among the lost keys and the command exits 2
- @e2e exclude covered by ExampleSiteInstallerTest::testAKeyTheRegisterDropsIsNamed (phpunit)

#### Scenario: A page does not arrive
@e2e exclude covered by tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php::testAPageThatDoesNotArriveIsNamed (phpunit)
- GIVEN a store that refuses one page
- WHEN the site is installed
- THEN the report counts 32 of 33 pages and names the route that is missing
- @e2e exclude covered by ExampleSiteInstallerTest::testAPageThatDoesNotArriveIsNamed (phpunit)

### Requirement: An administrator must be able to remove an example site

`occ portaliq:example-site:remove <site>` MUST delete the objects the install recorded and no
others. The portal MUST stay when the install did not create it, or when it still holds a menu or
a page after the recorded ones are gone. The record MUST be cleared afterwards, so a new install
starts clean.

#### Scenario: Remove after install
- GIVEN the site was installed on a fresh instance
- WHEN the administrator runs the remove command
- THEN the portal, its menus, pages and news items are gone
- @e2e exclude covered by ExampleSiteInstallerTest::testRemoveDeletesWhatTheInstallCreated (phpunit)

#### Scenario: Content of the organisation's own
- GIVEN an editor added a page to the installed portal
- WHEN the administrator runs the remove command
- THEN that page and the portal stay, and the output says why the portal was kept
- @e2e exclude covered by ExampleSiteInstallerTest::testRemoveKeepsContentThatIsNotFromTheSite (phpunit)

### Requirement: A shipped declaration must fit the schemas and the blocks it names

Every shipped declaration MUST hold only keys the `portal`, `menu`, `page` and `newsItem` schemas
of `lib/Settings/portaliq_register.json` declare, with every required key and only allowed enum
values. Every widget on a page MUST be one the public site renders, with only props that widget
takes. Every link to a page of the site, in a menu, a block or the portal record, MUST lead to a
declared page or to the resident's own area. No text MUST hold an em-dash.

#### Scenario: The Zuiddrecht declaration
@e2e exclude Checked in node: tests/example-site.spec.mjs, in check:specs
- GIVEN `lib/Settings/sites/zuiddrecht.json`
- WHEN the check runs
- THEN no unknown key, unknown widget, unknown prop or dead link is found

### Requirement: The current menu item may sit in the line under the menu

When the theme sets `--nldesign-website-nav-current-in-line` to 1, the bar of the current menu
item MUST be drawn in the line under the menu bar, as high as that line, in
`--nldesign-website-nav-current-color`. Without these tokens the bar MUST stay where and as it
was.

#### Scenario: Zuiddrecht
@e2e exclude CSS contract in tests/example-site.spec.mjs; live screenshot by the coordinator
- GIVEN a portal on a set with a 5px red line and the two tokens (blue, in the line)
- WHEN the page for "Afval" is open
- THEN a blue piece of 5px sits in the red line under "Afval", and the item has no bar above the line

### Requirement: A link in a link list or a button link must open the page wherever the site is served

`nlLinkList` and `nlButtonLink` MUST turn an authored path inside the site into the site's own
address for that route, and a plain click on it MUST stay in the site. Web, mail and phone
addresses MUST pass unchanged; anything else MUST NOT become a link.

#### Scenario: A portal served through Nextcloud
@e2e exclude Rendered in node: tests/example-site.spec.mjs
- GIVEN the site at `/apps/portaliq/site?portal=zuiddrecht`
- WHEN a link list holds `/afval`
- THEN the link's address keeps `portal=zuiddrecht` and names the route `/afval`

### Requirement: The own area must carry the name the portal gives it

A portal that sets `accountLabel` MUST show that name wherever the site names the resident's own
area: the breadcrumb, the resident menu, the link in the header and the tab title. A portal
without one MUST keep "Mijn omgeving".

#### Scenario: Mijn Zuiddrecht
- GIVEN a portal with `accountLabel` "Mijn Zuiddrecht"
- WHEN a visitor opens `/mijn`
- THEN the breadcrumb reads "Home", "Mijn Zuiddrecht"
- @e2e exclude covered by tests/example-site.spec.mjs 'the own area carries the name the portal gives it' (node --test, run by check:specs)

### Requirement: The Zuiddrecht site must offer its two ways in as the design shows

The Zuiddrecht declaration MUST hold a sign-in card for each way in it names besides `public`:
DigiD for a resident, eHerkenning for a company, each with the title, text and button of the
Inloggen board, and the page's heading, introduction and notice.

#### Scenario: The sign-in page
- GIVEN the installed site
- WHEN a visitor opens `/mijn` signed out
- THEN the page reads "Inloggen op Mijn Zuiddrecht" with the cards "Als inwoner" and "Namens een bedrijf"
- @e2e exclude covered by tests/example-site.spec.mjs 'the Zuiddrecht site offers its three ways in as the Inloggen board shows' (node)

### Requirement: Portaliq ships a citizen portal example site for the ministry example (REQ-EXS-MO-001)

Portaliq SHALL ship the example site `mijnoverheid-voorbeeld`: a published portal
`mijnoverheid-voorbeeld` of organisation `voorbeeldzaken` with theme `rijkshuisstijl`, open to
visitors (`public`) and offering the `digid` way in, and a start page `/` with the start board's
copy (the notice, "MijnOverheid (voorbeeld)", two promises, a DigiD sign-in card with a demo note,
the columns Berichtenbox, Lopende zaken and Uw gegevens, the connected organisations and contact).
Every page SHALL say or link to the statement that the site is an example and no website of the
Rijksoverheid, and every name, number and organisation in it SHALL be fictional.

#### Scenario: Installing the site
- **WHEN** an administrator runs `occ portaliq:example-site:install mijnoverheid-voorbeeld`
- **THEN** the portal `mijnoverheid-voorbeeld`, its start page and its six linked pages exist, and the list of installable sites names `mijnoverheid-voorbeeld`
- @e2e exclude covered by ExampleSiteInstallerTest::testInstallingMijnoverheidVoorbeeldCreatesItsPortalStartPageAndLinkedPages (phpunit)

#### Scenario: A visitor opens the start page
- **GIVEN** the site is installed
- **WHEN** a visitor opens `/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld`
- **THEN** the page shows "MijnOverheid (voorbeeld)", the button "Inloggen met DigiD" with the note that no real DigiD is used, and the footer's example statement
- @e2e tests/e2e/mijnoverheid-start-page.spec.ts

### Requirement: Portaliq ships a customer portal example site for the business example (REQ-EXS-MZ-001)

Portaliq SHALL ship the example site `mijn-zuidwaard`: a published portal `mijn-zuidwaard` of
organisation `zuidwaard` with theme `zuidwaard`, open to visitors (`public`), with the main menu,
footer and start page of the boards zuidwaard/PtHeader, PtFooter and PtStart, and every page the
menus and the start page link to. Every page SHALL say or link to the statement that the company
is fictional, and every name, number and address in it SHALL be fictional.

#### Scenario: Installing the customer portal site
- **WHEN** an administrator runs `occ portaliq:example-site:install mijn-zuidwaard`
- **THEN** the portal `mijn-zuidwaard`, its three menus and its 18 pages exist in Dutch and in English, and the list of installable sites names `mijn-zuidwaard`
- @e2e exclude covered by ShippedPortalSitesTest::testTheCustomerPortalHasItsMenusAndPagesInDutchAndEnglish (phpunit), which reads the declaration the install command installs

#### Scenario: A visitor opens the customer portal start page
- **GIVEN** the site is installed
- **WHEN** a visitor opens `/index.php/apps/portaliq/site?portal=mijn-zuidwaard`
- **THEN** the page shows "Mijn Zuidwaard", the sign-in card with the note that it is a demo and sends no real sign-in link, and the footer's example statement
- @e2e tests/e2e/mijn-zuidwaard-start-page.spec.ts

### Requirement: The business example's client signs in with one click (REQ-EXS-MZ-002)

Portaliq's fragment of the zuidwaard example set SHALL give the cast's client Wilma Brands a portal
account on `mijn-zuidwaard`, an example-resident card, and the `nextcloud` way in on that portal.

#### Scenario: The demo signs Wilma in
- **GIVEN** the site and then the zuidwaard example set are installed, and `example_resident_demo_login` is `yes`
- **WHEN** a visitor opens the sign-in page of `mijn-zuidwaard`
- **THEN** it offers the card "Wilma Brands", and choosing it opens her signed-in overview
- @e2e tests/e2e/sign-in-card-lists-the-ways-in.spec.ts ("without a session: the e-mail form, \"of\", then the demo card" and "signed in: the card shows one button to her own area"); also `ExampleResidentSignInTest::testTheUserIsTheInstalledResidentOfTheNamedPortal` in tests/Unit/Service/ExampleResident/ExampleResidentSignInTest.php (phpunit)

### Requirement: An example site may ship a page route in more than one locale

The installer SHALL tell a page apart by its route and, when the page names a locale that is not
the first of its portal's `locales`, by that locale as well. A page without a locale or in the
first locale SHALL be keyed by its route alone, so an example site installed before matches on a
rerun and on remove.

#### Scenario: The same route in Dutch and English
- **GIVEN** a site whose portal names locales `nl`, `en` and pages `/contact` in `nl` and `/contact` in `en`
- **WHEN** the administrator installs it
- **THEN** both pages are created
- **AND** a rerun creates neither again
- @e2e exclude covered by ExampleSiteRowsTest::testAPageInAnotherLocaleIsToldApartByIt and ExampleSiteInstallerTest::testASecondRunChangesNothing (phpunit)

#### Scenario: A site installed before
- **GIVEN** an installed site whose pages all carry the portal's first locale
- **WHEN** the administrator reruns the install
- **THEN** every page is kept and none is created
- @e2e exclude covered by ExampleSiteInstallerTest::testASecondRunChangesNothing (phpunit)

### Requirement: An example portal may bind the instance's default organisation (REQ-EXS-BIND-001)

An example site's portal declaration MAY say `bindsDefaultOrganisation: true`. The install SHALL then
write the slug of the instance's default organisation as the new portal's `organisation`, and SHALL keep
the declared `organisation` when no default organisation resolves. The key itself SHALL NOT be written.

#### Scenario: The portal takes the default organisation
- **GIVEN** an instance whose only organisation is `default-organisation`
- **WHEN** an administrator installs `mijn-kvk`
- **THEN** the portal `mijn-kvk` has organisation `default-organisation`, and a clerk's account for an organisation is made (no 503)
- @e2e exclude covered by ExampleSitePortalBindingTest::testTheDefaultOrganisationReplacesTheDeclaredOne and ::testTheShippedKvkSiteDeclaresBoth (phpunit)

#### Scenario: Without a default organisation the declaration stays
- **GIVEN** OpenRegister cannot name a default organisation
- **WHEN** the site is installed
- **THEN** the portal keeps the declared organisation and a warning names why
- @e2e exclude covered by ExampleSitePortalBindingTest::testAnUnresolvedDefaultKeepsTheDeclaredOrganisation (phpunit)

### Requirement: An example portal may name a logo the app ships (REQ-EXS-BIND-002)

An example site's portal declaration MAY name `logoAsset`, a path under this app's `img/`. When the
portal declares no `logo`, the install SHALL write that image's address on this instance as `logo`. A
path with `..` or an image the app does not ship SHALL write no logo.

#### Scenario: The KVK portal carries the KVK logo
- **WHEN** `mijn-kvk` is installed
- **THEN** its `logo` is the address of `img/example-sites/kvk-logo.svg`
- @e2e exclude covered by ExampleSitePortalBindingTest::testALogoAssetBecomesTheLogoAddress and ExampleSitePortalBindingTest::testTheShippedKvkSiteDeclaresBoth (phpunit)

### Requirement: Portaliq ships a business portal example site (REQ-EXS-KVK-001)

Portaliq SHALL ship the example site `mijn-kvk`: a published portal `mijn-kvk` of organisation
`kvk` with theme `kvk`, open to visitors (`public`) and offering only the `nextcloud` way in, and a start page `/` with the start
board's copy (heading "Inloggen bij Mijn KVK", the intro, three points, a sign-in card, six tasks
under "Wil je iets regelen zonder in te loggen?" and "Hulp nodig?"). Every name and number in it
SHALL be fictional.

#### Scenario: Installing the business portal site
- **WHEN** an administrator runs `occ portaliq:example-site:install mijn-kvk`
- **THEN** the portal `mijn-kvk` and its start page exist, and the list of installable sites names `mijn-kvk`
- @e2e exclude covered by ShippedPortalSitesTest::testTheBusinessPortalHasItsPortalAndStartPage (phpunit), which reads the declaration the install command installs

#### Scenario: A business signs in
- **GIVEN** the site is installed and a clerk made an account for Bakkerij De Gouden Korst
- **WHEN** Fenna chooses "Inloggen met je account" and signs in with that account
- **THEN** she lands on her overview of Mijn KVK

#### Scenario: The overview names the organisation
@e2e exclude covered in part by tests/Unit/Settings/MijnKvkOverviewNamesOrganisationTest.php::testTheResidentMenuOpensWithTheOrganisationsName (phpunit): the shipped mijn-kvk portal opens its resident menu with "Je bent ingelogd voor" and its greeting and company card read the organisation's name; the rendered menu itself is not exercised here
- **GIVEN** Fenna signed in with the account made for Bakkerij De Gouden Korst
- **WHEN** her overview opens
- **THEN** the resident menu opens with "Je bent ingelogd voor" and "Bakkerij De Gouden Korst"

### Requirement: PortalIQ ships a citizen portal example site for La Frankendesk (REQ-EXS-ML-001)

PortalIQ MUST ship an example site `mijn-lindenmark` whose portal is Mijn Lindenmark in the
`frankendesk` set, open to visitors, with a start page after board frankendesk/PtStart and the
pages its footer and start page link to, in nl and en. Every page MUST say or link to the
statement that the Republic of Lindenmark and its ministry are fictional.

#### Scenario: an administrator installs the site

- GIVEN portaliq is enabled
- WHEN the administrator runs `occ portaliq:example-site:install mijn-lindenmark`
- THEN the portal `mijn-lindenmark` exists with its menus and pages
- AND a visitor of `/` sees "Wat heeft u nodig?", the sign-in card and six service cards
- @e2e exclude covered by MijnLindenmarkSiteTest::testThePortalIsLaFrankendesksCitizenPortal, ::testEveryPageShipsInEveryLanguage and ::testTheStartPageFollowsTheBoard (phpunit over the shipped site); the install itself by ExampleSiteCommandsTest::testInstallReportsWhatArrived

#### Scenario: a signed-in resident's overview follows board PtOverview

- GIVEN the site and the frankendesk example set are installed and the example resident signs in
- WHEN she opens Mijn Lindenmark's overview
- THEN it greets her with a 'Nieuwe aanvraag' action to the services
- AND lists, in this order, 'Vraagt uw actie', 'Mijn zaken' (each case with its number and the day it was submitted) and 'Nieuwe berichten' (each message with its team, case number and day)
- AND its side column says for whom she also acts, with 'Machtigingen beheren', and how to reach a person
- AND it shows neither the start tiles nor the list of recent changes

- @e2e exclude covered by MijnLindenmarkSiteTest::testTheOverviewFollowsTheBoard (phpunit over the shipped site)
#### Scenario: a resident's case page follows board PtCase

- GIVEN the example resident opens one of her cases
- THEN its head shows the status, 'Zaaknummer <number> · ingediend op <day>' and a 'Bericht sturen' button
- AND its side column says what she may expect from the ministry and which team handles the case

- @e2e exclude covered by MijnLindenmarkSiteTest::testTheCasePageAndSideColumnFollowTheBoards (phpunit over the shipped site)
### Requirement: a link in a link list may carry facts (REQ-EXS-ML-002)

A link in `nlLinkList` MAY carry `facts`, a list of short lines (at most four) shown under its
description. Empty lines and values that are no text MUST be left out.

#### Scenario: a service card shows cost, time and turnaround

- GIVEN a card link with facts `Gratis`, `5 minuten`, `Verwerkt in 1 werkdag`
- WHEN the start page renders
- THEN the card shows the three facts under its description
- @e2e exclude covered by tests/link-list-facts.spec.mjs 'the link list renders the facts as a list under the description' and 'the Lindenmark start page gives each service card its three facts' (node --test, run by check:specs)

### Requirement: the sign-in card may stand beside the hero, and a portal may set the theme layer's knobs (REQ-EXS-ML-003)

A hero's `aside` MAY be `nlSignIn`, and it MUST then list the portal's ways in as the same card
does on the page. A portal's `tokens` MAY set the `--thematiq-*` family; other families than
the listed ones stay dropped.

#### Scenario: the start page of Mijn Lindenmark

- GIVEN the site is installed
- WHEN a visitor opens `/`
- THEN the sign-in card with the European digital identity and the account stands beside the search
- AND the hero band is white, as board frankendesk/PtStart draws it
- @e2e exclude covered by MijnLindenmarkSiteTest::testTheStartPageFollowsTheBoard and ::testTheHeroBandIsWhiteAsPtStartDrawsIt (phpunit over the shipped site)

### Requirement: An install that creates nothing must say why (REQ-EXS-REFUSAL-001)

When OpenRegister refuses a read or a write during `occ portaliq:example-site:install`, the
command SHALL print the first refusal, naming the call, the schema and OpenRegister's reason,
and SHALL exit non-zero. It SHALL NOT report an incomplete site with counts alone.

#### Scenario: A schema missing from the register is named
- **GIVEN** the portaliq register on the instance lacks the `menu` schema
- **WHEN** an administrator installs `mijn-conduction`
- **THEN** the output holds `OpenRegister refused: read menu: the schema is not in the portaliq register here`
- **AND** the command exits 2
- @e2e exclude covered by ExampleSiteStoreTest::testTheFirstRefusalIsKeptWithItsReason and ExampleSiteCommandsTest::testInstallExitsTwoWhenSomethingDidNotArrive (phpunit)

#### Scenario: A refused write keeps OpenRegister's reason
- **GIVEN** OpenRegister refuses to save the portal with a validation error
- **WHEN** an administrator installs the site
- **THEN** the output names `create portal` and the validation error
- @e2e exclude covered by ExampleSiteStoreTest::testTheFirstRefusalIsKeptWithItsReason (phpunit)

#### Scenario: Every shipped site installs whole on a fresh register
- **GIVEN** a fresh instance with an empty portaliq register
- **WHEN** an administrator installs any shipped site
- **THEN** every declared object is created and found afterwards, and no refusal is reported
- @e2e exclude covered by ExampleSiteInstallerTest::testEveryShippedSiteInstallsWholeOnAFreshInstance (phpunit)

### Requirement: A reinstall completes the portal the site installed (REQ-EXS-REINSTALL-001)

When the instance already holds the portal an example site installed, a reinstall SHALL add every
declared portal key the stored portal does not hold, such as a `logoAsset` logo added later. It
SHALL NOT change a key the stored portal holds. A portal that was there before the site's first
install SHALL NOT be changed.

#### Scenario: A reinstall brings a logo added later
- **GIVEN** `mijn-conduction` was installed before its declaration named `logoAsset`
- **WHEN** an administrator installs `mijn-conduction` again
- **THEN** its portal's `logo` is the address of `img/example-sites/conduction-emblem.svg`
- **AND** a portal title the administrator changed stays as they set it
- @e2e exclude covered in part by tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php::testAReinstallAddsAPortalKeyTheInstalledPortalLacks (phpunit: a reinstall writes a declared portal `logo` the installed portal lacks and keeps the title an administrator changed, and reports the portal as kept and updated); the resolution of `logoAsset` to the address of `img/example-sites/conduction-emblem.svg` is not asserted by that test (ExampleSitePortalBindingTest checks the bound `logoAsset` and that its file exists)

#### Scenario: A portal that was there before is left alone
- **GIVEN** a portal `zuiddrecht` that the site did not install
- **WHEN** an administrator installs `zuiddrecht`
- **THEN** that portal is not changed
- @e2e exclude covered by ExampleSiteInstallerTest::testAPortalThatWasThereBeforeIsKept (phpunit)

### Requirement: An administrator reloads a shipped site without losing edits

An administrator SHALL be able to load a portal's shipped site definition again over HTTP, through
the same installer as `occ portaliq:example-site:install`. An object that still holds what the
install last wrote SHALL take its new declaration. An object staff changed since SHALL be kept and
named in the answer. An object installed before the install kept fingerprints SHALL be kept and
named, unless the administrator confirms that such objects may be replaced.

#### Scenario: An untouched page takes the new definition
- **GIVEN** a portal installed from its shipped definition
- **AND** a newer definition changes the title of a page nobody edited
- **WHEN** an administrator posts `/api/sites/{portal}/reload`
- **THEN** the page has the new title
- **AND** the answer lists the page under `replaced`
- @e2e exclude covered by ExampleSiteInstallerTest::testAReloadReplacesUntouchedObjectsAndKeepsEditedOnes (phpunit)

#### Scenario: An edited page is kept
- **GIVEN** a page staff retitled in the editor after the install
- **WHEN** an administrator reloads the site
- **THEN** the page keeps the title staff gave it
- **AND** the answer lists the page under `edited`
- @e2e exclude covered by ExampleSiteInstallerTest::testAReloadReplacesUntouchedObjectsAndKeepsEditedOnes (phpunit)

#### Scenario: A site installed before fingerprints asks for confirmation
- **GIVEN** a portal installed before the install kept fingerprints
- **WHEN** an administrator reloads the site
- **THEN** no existing object changes and the answer lists them under `unrecorded`
- **WHEN** the administrator reloads with `unrecorded=replace`
- **THEN** every declared object takes its new declaration
- @e2e exclude covered by ExampleSiteInstallerTest::testAnUnrecordedSiteIsReplacedOnlyWhenConfirmed (phpunit)

### Requirement: A reload names and, on request, applies the portal's own settings

A reload of a shipped site SHALL bring the shipped portal settings to a portal object that still
holds what the install last wrote. A portal object staff edited, or one with no fingerprint, SHALL
be kept whole, and the answer SHALL name under `portal.differs` every declared setting, as a dotted
path, whose stored value differs from the shipped one before the reload, under `portal.applied` the
settings that took the shipped value, and under `portal.kept` the settings that still differ. The
settings an administrator names in `apply` SHALL take the shipped value. A field the shipped file
does not declare SHALL never be written. An object keyed by free text (tokens, page heads, the
words of one language) SHALL be one setting. The portal's own words (`texts`) SHALL merge per
language: the shipped words win and words only the stored portal has stay.

#### Scenario: An untouched portal takes the shipped settings
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal installed from its shipped definition and not changed since
- **AND** a newer definition sets `closed` to true
- **WHEN** an administrator reloads the site
- **THEN** the portal is closed
- **AND** the answer lists the portal under `replaced` and names `closed` under `portal.applied`

#### Scenario: An edited portal is kept and its differences are named
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal whose title staff changed after the install
- **WHEN** an administrator reloads a definition that also changes `headerSearch.label`
- **THEN** the portal keeps its title and its old search label
- **AND** the answer lists the portal under `edited` and names `title` and `headerSearch.label` under `portal.differs`

#### Scenario: The administrator takes named settings
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** an edited portal whose `closed` and `title` differ from the shipped file
- **WHEN** an administrator reloads with `{"apply": ["closed"]}`
- **THEN** `closed` takes the shipped value and the title stays
- **AND** the answer names `closed` under `portal.applied` and `title` under `portal.kept`

#### Scenario: An undeclared setting is never written
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **WHEN** an administrator reloads with `apply` naming a field the shipped file does not declare
- **THEN** that field keeps its stored value
- **AND** the answer names it under `portal.skipped`

#### Scenario: The portal's own words merge per language
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal whose Dutch words hold a text the shipped file does not have
- **WHEN** an administrator reloads with `{"apply": ["texts"]}`
- **THEN** every shipped Dutch text takes the shipped words
- **AND** the text only the portal had stays

### Requirement: A reload never writes the portal's instance wiring

A reload SHALL never write the fields that tie a portal to its instance: `organisation`,
`bindsDefaultOrganisation`, `domains`, `clientLink`, and every part of `authentication` except its
presentation (`signInPage`, `modeLabels` and their `translations`). They SHALL not be named under
`portal.differs`, an `apply` that names one SHALL list it under `portal.skipped`, and a change the
instance made to them SHALL not count as an edit of the portal.

#### Scenario: An untouched portal keeps its domains and sign-in modes
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal installed from its shipped definition whose domains and sign-in modes the instance set for itself
- **AND** a newer definition with other domains, other modes and a new sign-in page title
- **WHEN** an administrator reloads the site
- **THEN** the portal takes the new sign-in page title
- **AND** it keeps its own domains, organisation and sign-in modes

#### Scenario: Applying wiring by name changes nothing
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **WHEN** an administrator reloads with `{"apply": ["domains", "authentication.modes", "authentication"]}`
- **THEN** the domains and modes keep their stored values and the sign-in presentation takes the shipped value
- **AND** the answer names `domains` and `authentication.modes` under `portal.skipped`

### Requirement: The administrator chooses per field which shipped settings to take

"Ontwerp opnieuw laden" on the portal's detail page SHALL, when a reload kept a portal whose
settings differ from the shipped file, list the differing fields with one checkbox each, none
ticked, and reload with `apply` set to the differing settings of the ticked fields only.

#### Scenario: The administrator ticks one field
@e2e exclude the dialog is pinned by tests/site-reload.spec.mjs; a live reload needs an installed shipped site, checked by hand on the instance (task 3.1)
- **GIVEN** a reload that names `closed`, `residentMenu.onlyDeclared` and `title` as kept
- **WHEN** the administrator ticks `residentMenu` and confirms
- **THEN** the page reloads with `{"apply": ["residentMenu.onlyDeclared"]}`
- **AND** `closed` and `title` keep their stored values

### Requirement: A reload updates the portal in place

A reload, in any mode, MUST write over the stored portal object in place: it MUST keep the stored object's id, uuid and slug, and it MUST NOT delete the portal or create it anew. Every portal account that resolved before the reload MUST still resolve after it. When the store does not take the write (for example a locked database), the reload MUST report it as an error (`portal.error`, `success: false`, HTTP 500), not as settings it kept.

#### Scenario: A replace keeps the portal's identity
- GIVEN a stored portal with id `p-1` and slug `demo`
- WHEN a reload replaces its settings with a declaration that names another slug
- THEN the portal is written to id `p-1` and keeps slug `demo`
- @e2e exclude service logic, covered by ExampleSitePortalReloaderTest::testAnAppliedSettingKeepsThePortalsIdentity (phpunit)

#### Scenario: A storage error is an error
- GIVEN the store refuses the portal write
- WHEN a reload runs
- THEN `portal.error` names the failure, nothing is reported as applied, and the reload answers `success: false`
- @e2e exclude service logic, covered by ExampleSitePortalReloaderTest::testAStorageErrorIsReportedAsAnError and SiteReloadControllerTest::testAPortalTheStoreDidNotTakeIsAnError (phpunit)


### Requirement: The example set installs the example site

When OpenRegister installs an example set whose portaliq fragment declares a seed with hook
`OCA\Portaliq\Service\ExampleSite\ExampleSiteSeedHook`, portaliq MUST install the shipped
example site named by the seed id, without changing content that already exists, and MUST
record what it created so that removing the set removes the site.

#### Scenario: The config line installs the Zuiddrecht site

- GIVEN an instance with the `zuiddrecht` example set configured in `openregister.example_sets`
- WHEN the trigger job runs the set's install
- THEN the portal `zuiddrecht` exists and `/apps/portaliq/site?portal=zuiddrecht` shows "Gemeente Zuiddrecht"

#### Scenario: A repeated run records nothing new

- GIVEN the example site is already installed
- WHEN the set runs again (daily refresh)
- THEN the hook creates nothing and records nothing
- @e2e exclude covered by `ExampleSiteSeedHookTest::testApplyRecordsNothingWhenEverythingWasAlreadyThere` in tests/Unit/Service/ExampleSite/ExampleSiteSeedHookTest.php (phpunit)

#### Scenario: An unknown site fails the hook, not the set

- GIVEN a seed id that names no shipped example site
- WHEN the hook applies
- THEN it fails with "No example site" and OpenRegister reports the seed as failed
- @e2e exclude covered by `ExampleSiteSeedHookTest::testApplyRefusesAnUnknownSite` in tests/Unit/Service/ExampleSite/ExampleSiteSeedHookTest.php (phpunit)
