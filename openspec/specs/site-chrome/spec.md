# site-chrome Specification

## Purpose
Each portal site has a designed header, footer and sign-in page, drawn from the portal's theme. This spec covers that chrome: the search box and the one way to the own area in the header, the brand motif under the header and over the footer, the light logo and brand column in the footer, and a sign-in page that offers each way in as a card for the role it serves.

## Requirements

### Requirement: The header must carry the search box and one way to the own area

A portal that declares `headerSearch.enabled` or `accountLabel` MUST get the designed header: a
search box with the portal's hint as its visible text and accessible name, submitting to the
portal's search page (`headerSearch.route`, `/zoeken` unless an in-site path is named); while
signed out one button with `accountLabel` that opens `/mijn`; while signed in a chip with the
person's initials, name and organisation linking to the own area, and a sign-out control. On a
phone one menu button MUST open the menu bar and the search box and say whether it is open. A
portal that declares neither MUST keep its header markup unchanged.

#### Scenario: Signed out
- GIVEN a portal with `headerSearch.enabled` and `accountLabel` "Mijn academie"
- WHEN a visitor opens any page signed out
- THEN the header shows a search box named "Zoek een cursus" and one button "Mijn academie"
- @e2e exclude covered by tests/site-chrome.spec.mjs 'the header search is off until a portal switches it on, and opens an in-site page' (node)

#### Scenario: Signed in
- GIVEN the same portal and a session for Linda Jansen of Jansen Installatietechniek
- WHEN the header renders
- THEN it shows "LJ", "Linda Jansen", "Jansen Installatietechniek" and a sign-out control, and no account button
- @e2e exclude covered by tests/site-chrome.spec.mjs 'the person chip shows the name, its initials and the organisation, never a reference' (node)

#### Scenario: Nothing declared
@e2e exclude Markup compared in node: tests/site-shell-blocks.spec.mjs (baseline header)
- GIVEN a portal without `headerSearch` and `accountLabel`
- WHEN the header renders
- THEN its markup equals the header before this change

#### Scenario: The content API serves the header keys
@e2e exclude PHPUnit tests/Unit/Service/Cms/PortalShellTest.php
- GIVEN a portal record with `headerSearch` and `accountLabel`
- WHEN `/api/content/site` is read
- THEN `headerSearch` has `enabled` true only for a boolean true, and a route that is not an in-site path reads `/zoeken`

### Requirement: The motif must run under the header and over the footer

When the theme hands the site a brand stripe (`--cn-brand-stripe-height`), the site MUST draw it
under the header's menu bar and along the top of the footer. Under the header it MUST draw the
motif image, else one line in the first stripe colour; over the footer the inverse image, else the
image, else the three bands in their ratio. Without a stripe height nothing MUST be drawn. The
current menu item MUST be bold with a bar in `--thematiq-accent-color`.

#### Scenario: A school motif
- GIVEN a portal on `wilgenboom`
- WHEN a page renders
- THEN the twigs run under the menu bar and the light twigs over the footer
- @e2e exclude covered in part by tests/site-chrome.spec.mjs 'the motif reads the bridge tokens, draws nothing without them, and the chrome names no colour' (node: the band under the menu bar and over the footer draws from the set's stripe tokens); the wilgenboom twigs themselves are the token set's images in thematiq and are not asserted here

#### Scenario: Zuiddrecht
- GIVEN a portal on `zuiddrecht`
- WHEN a page renders
- THEN a red line runs under the menu bar and red, blue, red bands 6 : 3 : 1 over the footer
- @e2e exclude covered in part by tests/site-chrome.spec.mjs 'the motif reads the bridge tokens, draws nothing without them, and the chrome names no colour' (node: the line and the bands draw from the set's stripe colours and image); the red, blue, red 6 : 3 : 1 values are the zuiddrecht token set's in thematiq and are not asserted here

### Requirement: The footer must carry the motif, the light logo and the brand column first

A footer that declares `cta` or `contact` MUST read brand column, contact column, menu columns.
The brand column MUST show the set's light logo when the set ships one, the footer text and the
button. A contact line with a followable `href` MUST be a link, any other line plain text. The
bottom band MUST take `--thematiq-footer-legal-background-color` when the theme names it. Any
other footer MUST keep its order.

#### Scenario: A designed footer
- GIVEN a portal whose footer has a button and a contact column
- WHEN the footer renders
- THEN the brand column comes first, the contact column second, the menus after them

#### Scenario: An existing footer
- GIVEN a footer without a button or contact column
- WHEN it renders
- THEN the menus come first and the brand column last, as before

### Requirement: A portal may stand its footer on a light ground with only its menu columns

A portal's `footer.ground` MAY be `light` (default `brand`) and its `footer.brandColumn` MAY be `false` (default shown). On a light ground the footer's link band MUST stand on a light tint of the set's primary colour under a rule in that colour, with headings in the text colour and links as underlined links without list bullets, and the bottom band MUST take the primary colour; the motif is not drawn over it. With `brandColumn: false` the link band MUST hold only the menu (and contact) columns, without the logo, name and footer text. Both are the same in every language of the site. The content API MUST serve `ground` only when it is `light` and `brandColumn` only when it is `false`, so a footer that sets neither keeps its shape. Board rijkshuisstijl/PtFooter (design-system #1320) draws this footer.

#### Scenario: The ministry portal's footer
- GIVEN MijnOverheid (voorbeeld) sets `footer.ground: light` and `footer.brandColumn: false`
- WHEN a visitor opens any page, in Dutch or in English
- THEN the footer shows its four menu columns on a light ground under a rule in the primary colour, without bullets and without a brand column, and the statement on a band in the primary colour
- @e2e exclude covered by tests/footer-look.spec.mjs 'the ministry portal draws board PtFooter: light ground, no brand column', 'a light footer without its brand column keeps its look in every language' and 'the footer block leaves the brand column out and marks the light ground' (node)

#### Scenario: Any other footer
- GIVEN a portal that sets neither key
- THEN its footer keeps the brand ground and the brand column, and the content API serves the footer without `ground` and `brandColumn`
- @e2e exclude covered by PortalShellTest::testAFooterServesItsLightGroundAndAHiddenBrandColumn (phpunit)

### Requirement: A portal may hang its logo on a band in the primary colour

A portal's `headerVariant` MAY be `emblem`. Its masthead MUST then hang the portal's logo from the top of the page on a band in the set's primary colour: 54px wide and 100px tall in the middle of the masthead for a visitor, linking home, with the portal's name for screen readers; 76px tall at the start beside the portal's name for a signed-in resident, linking to the own area. At the end it MUST offer each language the page is not in as a link, and for a signed-in resident their initials, their name and a sign-out. The menu bar MUST show only for a signed-in resident, in the primary colour with the current item on the link colour. The `brandHeader` block's `utilityLabel` (text or per language) MAY name a bold first word of the utility line; on this shape the utility line reads as a note above the masthead, without the tools. With a `subtitle` (text or per language) the signed-in masthead MUST set its name over the subtitle on two lines, the name the block's `mastheadName` (text or per language) when given, else the portal's name. Board rijkshuisstijl/PtHeader (design-system #1320).

#### Scenario: A visitor on the ministry portal
- GIVEN MijnOverheid (voorbeeld) with `headerVariant: emblem`, its crown as `logoAsset` and the note "Voorbeeld"
- WHEN a visitor opens a Dutch page
- THEN the crown hangs in the middle on the primary band, "English" stands at the end, the note "Voorbeeld ..." stands above, and no menu bar is drawn
- @e2e exclude covered by tests/header-emblem.spec.mjs 'a visitor sees the emblem in the middle, the other language, the note, and no menu bar' (node, check:site-chrome)

#### Scenario: Esther van Dam signed in
- WHEN the example resident signs in and opens her overview
- THEN the crown stands at the start beside "MijnOverheid" over "voorbeeld", "ED Esther van Dam" and "Uitloggen" at the end, and the menu bar in the primary colour
- @e2e exclude covered by tests/header-emblem.spec.mjs 'a signed-in resident sees the emblem beside the name, their initials, the sign-out and the menu bar' (node, check:site-chrome)

#### Scenario: The wordmark on two lines
- GIVEN MijnOverheid (voorbeeld)'s `brandHeader` block with `mastheadName` "MijnOverheid" and `subtitle` {nl: "voorbeeld", en: "example"}
- WHEN the example resident opens an English page signed in
- THEN the masthead reads "MijnOverheid" in bold over "example", and a portal without a subtitle keeps its name on one line
- @e2e exclude covered by tests/header-emblem.spec.mjs 'a subtitle sets the masthead name over it on two lines' (node)

### Requirement: The sign-in page must offer each way in as a card for its role

A portal that writes `authentication.modeLabels` or `authentication.signInPage` MUST get a
sign-in page with one card per declared way in, in the order of `modes`: the card's title and
text, one button (the first primary, the others secondary), and its hint; then the notice and the
line for staff; and the side panel when it holds a point. A portal that writes neither MUST keep
the plain list of buttons.

#### Scenario: Two roles
- GIVEN a portal with modes `nextcloud` and `digid`, each with a card
- WHEN a visitor opens `/mijn` signed out
- THEN two cards show, "Ik ben leerling" first with the primary button
- @e2e exclude covered by tests/site-chrome.spec.mjs 'a sign-in route carries the card the portal wrote, and its button text' (node)

#### Scenario: Only modes
@e2e exclude Source contract in tests/site-chrome.spec.mjs; tests/site-auth.spec.mjs keeps the plain routes
- GIVEN a portal with only `modes`
- WHEN a visitor opens `/mijn` signed out
- THEN the page shows "Welkom" and one button per way in, as before

#### Scenario: An eyebrow over the heading
- GIVEN a portal whose `signInPage` writes `eyebrow` "platform.commonground.nu"
- WHEN a visitor opens `/mijn` signed out
- THEN the label shows over the heading, inside the sign-in card, in the set's eyebrow face and colour
- AND a portal that writes no eyebrow shows no label
- @e2e exclude covered in part by tests/Unit/Service/Cms/PortalSignInTextTest.php::testSignInPageEyebrow (phpunit: the written eyebrow reaches the sign-in page, a blank one is left out, and SignInPage.vue draws it only when present); the set's eyebrow face and colour are not asserted

#### Scenario: The content API drops what cannot be offered
- GIVEN cards for `public` and for a mode with no text
- WHEN `/api/content/site` is read
- THEN neither card is served
- @e2e exclude covered by PortalSignInTextTest::testACardForPublicOrWithoutTextIsNotServed (phpunit)

### Requirement: The sign-in page may speak each language of the site

A portal MAY write `authentication.translations`, by language code (`en`, `en-GB`), each holding
`modeLabels` and `signInPage` in their own shape. The content API MUST serve each language as the
site's own text with that language's parts written over it, projected like the site's own text: a
part the translation leaves out keeps the site's own, a staff line without a link keeps the site's
link, and a key that is not a language code is dropped. A page in that language (or in its base
language for a regional tag) MUST show those cards and that page text; any other language keeps the
site's own.

#### Scenario: An English page
- GIVEN MijnOverheid (voorbeeld) with an `en` translation of its DigiD card and page text
- WHEN a visitor opens `/mijn` signed out with the page in English
- THEN the page reads "Log in to MijnOverheid (example)" and the button "Log in with DigiD"
- @e2e exclude covered by tests/sign-in-page-languages.spec.mjs 'an English page reads the English cards and page text' and 'the DigiD route takes the English button' (node)

#### Scenario: A part left out
- GIVEN a translation with only a card title and a staff-line label
- WHEN `/api/content/site` is read
- THEN that language keeps the site's own intro, card button and staff link
- @e2e exclude covered by PortalSignInTextTest::testATranslationThatLeavesPartsOutKeepsTheSitesOwn (phpunit)

### Requirement: The portal may show a status page after a sign-in link is asked for

A portal MAY write `authentication.signInPage.linkSent` (and per language under
`translations.<lang>.signInPage.linkSent`): a heading, an intro, numbered steps, help when no mail
comes, a card (title, a sent line that may name `{time}`, the resend labels, the way to another
address, a note), tiles with one link each and a line for staff. The content API MUST serve it only
when it has a heading and a card title, as plain text, with a link only when it can be followed and at
most six steps or tiles. After the e-mail link form was answered, the site MUST show this page in
place of the page, under the trail Home › Log in, with the address the visitor typed and the time it
was asked for. It MUST be the same page for a known and an unknown address (REQ-IWI-007). Sending
again MUST stay disabled for a minute after each request, its label counting down the wait. "Another
e-mail address" and any navigation MUST leave the page. A portal that writes no `linkSent` keeps the
one sentence under the form.

#### Scenario: Mijn Zuidwaard after "Stuur mij een inloglink"
@e2e exclude Node tests/email-link-sent.spec.mjs; board zuidwaard/PtSignIn
- GIVEN Mijn Zuidwaard with the e-mail link switched on
- WHEN a visitor types w.brands@voorbeeld.nl on the start page and asks for a link at 09:41
- THEN the page reads "Kijk in je mail" with three steps and "Geen mail?", the card "Inloglink gestuurd"
  shows w.brands@voorbeeld.nl and "verstuurd vandaag om 09:41 · de link werkt 15 minuten en één keer"
- AND the button reads "Opnieuw sturen kan over 0:48" twelve seconds later, disabled, and "Opnieuw
  sturen" after a minute

#### Scenario: A portal without the page
- GIVEN a portal whose `linkSent` has no heading or no card title
- WHEN `/api/content/site` is read
- THEN it carries no `linkSent`, and the form keeps its one sentence
- @e2e exclude covered by PortalLinkSentTextTest::testWithoutAHeadingOrACardTitleThereIsNoPage (phpunit)

### Requirement: The footer may speak each language of the site

A portal MAY write `footer.translations`, by language code, each holding the footer's parts
(`description`, `colophon`, `cta`, `contact`, link lists) in their own shape. The content API MUST
serve each language as the site's own footer with that language's parts written over it, projected
like the site's own: a part the translation leaves out keeps the site's own, a button without an
address keeps the site's address, and a key that is not a language code is dropped. A page in that
language (or its base language) MUST show that footer; any other language keeps the site's own.

#### Scenario: An English page footer
- GIVEN MijnOverheid (voorbeeld) with an `en` footer description and colophon
- WHEN a visitor opens the site with the page in English
- THEN the footer reads "MijnOverheid (example): mail, cases and details from the government in one place."
- @e2e exclude covered by tests/footer-languages.spec.mjs 'an English page reads the English footer' (node)

#### Scenario: A button label translated
- GIVEN a footer button `Contact` to `/contact` and an `en` button label only
- WHEN `/api/content/site` is read
- THEN the English footer's button reads "Contact us" and leads to `/contact`
- @e2e exclude covered by PortalShellTest::testATranslatedFooterButtonKeepsTheSitesAddress (phpunit)

### Requirement: A portal may word the site's own strings

A portal MAY write `texts`, by language code and then by a string's English source text, giving
that string its own words on this portal, for example the Dutch of a portal that addresses its
visitors with "je" where the site says "u". The content API MUST serve only text: a key that is not
a language code, a string or value that is not non-empty text, or one longer than 1000 characters, is
dropped, and at most 200 strings per language are served. The site's translator MUST show the
portal's words for the page language (the full code, else its base language), filling the same
`{placeholders}`, and the site's own words for every other string.

#### Scenario: A je-portal asks for an e-mail address
- GIVEN Mijn Zuidwaard, which says "je", with its own Dutch for the add-an-e-mail prompt
- WHEN Wilma signs in without an e-mail address on her account
- THEN the prompt reads "Voeg een e-mailadres toe. Dan laten we je weten als er iets verandert."
- AND on Zuiddrecht, which writes no `texts`, it still reads "Dan laten we u weten als er iets verandert." (board MyOverview)
- @e2e exclude covered by tests/portal-texts.spec.mjs 'a je-portal words the e-mail prompt with je, a u-portal keeps u' (node)

#### Scenario: Only text is served
- GIVEN `texts` with a key `dutch`, a number as a value and an empty value
- WHEN `/api/content/site` is read
- THEN none of them is served
- @e2e exclude covered by PortalTextsTest::testOnlyTextUnderALanguageCodeIsServed (phpunit)

### Requirement: Browser translation leaves names and personal data alone (REQ-PDU-001)

The site SHALL mark with `translate="no"` the resident's name, the represented party's name, addresses, e-mail addresses, phone numbers, licence plates and reference numbers wherever it shows them, and SHALL NOT mark the labels and sentences around them. A contribution field marked `personal: true`, or typed as e-mail, telephone or URI, SHALL be marked the same way.

#### Scenario: The greeting
- **WHEN** Sanne Visser opens Mijn Zuiddrecht
- **THEN** "Sanne Visser" sits in an element with `translate="no"` and the greeting word does not
- @e2e exclude covered by tests/no-translate.spec.mjs 'the greeting marks the name and not the greeting word' (node, check:no-translate)

#### Scenario: Her address on Mijn gegevens
- **WHEN** she opens Mijn gegevens
- **THEN** "Lindelaan 12" is marked `translate="no"` and the label "Uw adres" is not
- @e2e exclude covered by tests/no-translate.spec.mjs 'an address list marks each value and not its label' (node)

#### Scenario: A personal field of a contribution
- **WHEN** a contribution marks the field `kenteken` as `personal: true`
- **THEN** the case page shows its value marked `translate="no"`
- @e2e exclude covered by tests/no-translate.spec.mjs 'the case page marks a field the contribution marked personal, and not the others' (node)

### Requirement: The not-found page offers a way on (REQ-SCN-004)

A route that does not exist or is not published SHALL render "Pagina niet gevonden" with "Foutcode 404", the site search box when the portal has search, and links to the homepage, to the resident area when the portal has one, and to the portal's contact route when that route exists. It SHALL ask the visitor to report a broken link through Contact. The answer SHALL stay identical for an unpublished page and a route that never existed.

#### Scenario: A mistyped address
- **WHEN** a visitor opens `/parkeren-vergunning`, which does not exist
- **THEN** the page shows the search box and links to De homepage, Mijn Zuiddrecht and Contact

#### Scenario: A portal without a contact page
- **WHEN** the portal has no `/contact` route
- **THEN** the not-found page shows no Contact link and no report sentence
- @e2e exclude covered by tests/not-found-page.spec.mjs 'a portal without a contact page shows no contact link and no report sentence' (node)

#### Scenario: Draft and missing look the same
- **WHEN** a visitor opens an unpublished page and a route that never existed
- **THEN** both answers are identical
- @e2e exclude covered by tests/not-found-page.spec.mjs 'draft and missing look the same: the page takes no word that says which' (node)

### Requirement: A portal's own words reach what an app writes on its pages (REQ-PTX-002)

The site MUST also apply the portal's `texts` for the page language (the full code, else its base
language) to the words an app writes on the blocks of its contributed pages: a block's `label`,
`groupHeading` and `groupLead`, keyed by the text exactly as the app sent it in that language. Text
the portal does not name, and every block of a portal without `texts`, MUST keep the app's words.
The contribution itself MUST NOT be changed.

#### Scenario: A je-portal shows the case app's overview
- GIVEN Mijn KVK, which says "je", with `texts.nl` giving "Wat u nog moet doen" as "Wat je nog moet doen" and "Lopende zaken van uw bedrijf" as "Lopende zaken van je bedrijf"
- AND the case app's overview page whose blocks are labelled "Wat u nog moet doen" and "Lopende zaken van uw bedrijf"
- WHEN Fenna reads her overview in Dutch
- THEN the headings read "Wat je nog moet doen" and "Lopende zaken van je bedrijf"
- AND in English, where the portal names no such text, the app's own words stay
- @e2e exclude covered by tests/portal-texts.spec.mjs 'the own area's strings follow the portal's words too, and a je-portal writes no u' (node)

### Requirement: a language a site module does not carry reads English (REQ-SFG-001)

A site module that carries its own words for some languages MUST show the page's language when
it carries it, and English otherwise. It MUST NOT show Dutch on a page that is not Dutch. Dates
and numbers the module formats MUST follow the same language as its words.

#### Scenario: a French page and a module with nl and en only

- GIVEN a portal that offers nl, en and fr
- AND a module that carries Dutch and English words
- WHEN a visitor reads a page in French
- THEN the module shows its English words and an English date, not Dutch ones
- @e2e exclude covered by tests/reading-language.spec.mjs 'a language the module does not carry reads English' and 'a French page gets a French date and French words, not Dutch' (node)

#### Scenario: the form layer and the skip link on a French page

- GIVEN a portal that offers fr
- WHEN a visitor opens a form page or any page with `?lang=fr`
- THEN the form layer's own words (step line, required-fields line) read English, not Dutch
- AND the skip link reads in the page's language, English for a language it does not carry
- @e2e exclude covered in part by tests/skip-link-language.spec.mjs 'a French page reads French; a language it does not carry reads English, never Dutch' and tests/reading-language.spec.mjs 'no site module picks Dutch for every language but English' (node); no test reads the form layer's step and required-fields lines on a French page

### Requirement: the site's own words may read French and German (REQ-SFG-002)

The site's shared catalogue MUST carry French and German for every key it carries in Dutch.
A Dutch or English page MUST NOT download them.

#### Scenario: a German page

- GIVEN a portal that offers de
- WHEN a visitor opens a page with `?lang=de`
- THEN the site's own words read German
- AND a visitor of the Dutch page downloads no German catalogue
- @e2e exclude covered by tests/site-i18n-bundles.spec.mjs 'fr.json and de.json translate the same keys as en.json (REQ-SFG-002)' and 'French and German are fetched on demand, never in the entry (REQ-SFG-002)' (node)

### Requirement: the signed-out chrome speaks French and German (REQ-SFG-003)

The brand header, footer, hero search, sign-in card, link lists and language switch MUST read
French on a French page and German on a German page.

#### Scenario: the start page of a site in French

- GIVEN a portal that offers fr
- WHEN a visitor opens `/` with `?lang=fr`
- THEN the search, the sign-in card (its "or" between the ways in included) and the footer headings read French
- @e2e exclude covered in part by tests/site-i18n-bundles.spec.mjs 'fr.json and de.json translate the same keys as en.json (REQ-SFG-002)' (node: every site word, the search, the sign-in card and the footer headings included, has a French value); no test renders the start page in French

### Requirement: Mijn Lindenmark offers French and German (REQ-SFG-004)

The example site `mijn-lindenmark` MUST declare nl, en, fr and de, so the language switch shows
NL, EN, FR and DE as board frankendesk/PtHeader draws it, and MUST carry `/`, its footer menus
and its footer's information pages in French and German.

A portal MAY set `languageSwitch` to `codes`: the header's switch then shows each language's
code (NL, EN, FR, DE) and keeps the language's own name in the link's accessible name; the
footer keeps the names. Empty or unknown means `names`, the switch as it was. Mijn Lindenmark
sets `codes`.

#### Scenario: a visitor switches to German

- GIVEN the site is installed
- WHEN a visitor chooses DE in the header
- THEN the start page reads German
- @e2e exclude covered by tests/Unit/Settings/MijnLindenmarkSiteTest.php::testThePortalIsLaFrankendesksCitizenPortal and ::testEveryPageShipsInEveryLanguage (phpunit: the portal offers nl, en, fr and de, and `/`, its footer menus and their pages ship in German)

#### Scenario: the header switch by code

- GIVEN a portal with `languageSwitch: codes` and locales nl, en, fr and de
- WHEN a visitor opens `/` at desktop width
- THEN the header's switch reads NL EN FR DE, each link named in full for a screen reader
- AND the footer lists Nederlands, English, Français and Deutsch
- @e2e exclude covered by tests/header-language-codes.spec.mjs 'with codes the header switch reads NL EN FR DE and keeps each name' and 'a code link names its language in full for a screen reader' (node), tests/Unit/Settings/MijnLindenmarkSiteTest.php::testThePortalIsLaFrankendesksCitizenPortal and tests/Unit/Service/Cms/PortalShellTest.php::testAnUnknownOrMissingLanguageSwitchShowsTheNames (phpunit); the footer keeps the names because it reads the plain language entries

### Requirement: The footer's brand column and text may take the set's measures
The footer MUST read `--nldesign-website-footer-name-size` for the portal name under its logo (0 keeps it for screen readers only) `--nldesign-website-footer-legal-gutter` for the bottom band's room and `--nldesign-website-footer-cta-min-height`, `-cta-padding-block` and `-cta-font-weight` for the brand column's button, each falling back to today's value. The description, contact lines, links and bottom line MUST take the `--nldesign-website-footer-*` font tokens only when the set sets `--nldesign-website-footer-text: on`.

#### Scenario: The kvk set
- GIVEN the kvk token set with name size 0, text on, description weight 300, contact 15px 300, links 15px, legal weight 300 and legal gutter 48px
- WHEN a visitor opens Mijn KVK
- THEN the footer shows no "Mijn KVK" under the logo
- AND the line "Vraag over je inschrijving ..." starts in the row of "Telefoon: 088 000 0000 (voorbeeldnummer)"
- AND the bottom line starts at x 138 on a 1440px screen
- AND "Contact en openingstijden" is 48px high in weight 500
- @e2e exclude covered in part by tests/site-look/footer-set-measures.spec.mjs (node: the name size, the legal gutter, the button's height and weight and the opt-in font tokens are read from the set); the kvk values and the measured positions are the token set's in thematiq and need a render

#### Scenario: A set without the tokens
- GIVEN the zuiddrecht set
- WHEN a resident opens the portal
- THEN the footer renders as before
- @e2e exclude covered by tests/site-look/footer-set-measures.spec.mjs 'the font tokens apply only inside the opt-in query, each falling back to the old value' and the three tests before it (node: every token falls back to the footer's earlier value)

### Requirement: A portal may draw its footer as one light row

A portal whose `footer.layout` is `bar` MUST render its footer as one light row: the logo, the
links of every footer menu in order followed by each legal link whose address no menu carries, and
the colophon (or the portal's title when it has none). Each link appears once. The layout MUST be
the same in every language. Any other value, or none, MUST keep the column footer.

#### Scenario: Mijn Conduction draws board conduction/PtFooter

- GIVEN the portal mijn-conduction with `footer.layout` `bar` and a footer menu Support, Documentatie, Privacy, Voorwaarden
- WHEN a visitor opens any page in Dutch or English
- THEN the footer is one row with the logo, those four links in a line and the colophon "Conduction B.V. · KVK 76741850 · Amsterdam"
- @e2e exclude covered by tests/footer-look.spec.mjs 'the client portal of Conduction draws board conduction/PtFooter as one row' (node)

#### Scenario: An unknown layout keeps the columns

- GIVEN a portal with `footer.layout` `stack`
- WHEN the content API serves the footer
- THEN it carries no `layout`, and the site draws the column footer
- @e2e exclude covered by PortalShellTest::testAFooterServesItsBarLayout (phpunit)

### Requirement: A designed header names the signed-in organisation

A portal whose `headerTools.organisation` is a route MUST draw, while a session that names an
organisation is signed in, a chip left of the languages with a building, the organisation's name
and a chevron (board commonground/PtHeader). The chip MUST open that route, and its accessible name
MUST start with the visible name. Without a route, without a session or without an organisation
name, the header MUST draw no chip.

#### Scenario: A client of Mijn commonground.nu sees its organisation

- GIVEN the portal mijn-commonground with `headerTools.organisation` `/mijn/details`
- AND a session whose organisation name is "Gemeente Voorbeeld"
- WHEN the client opens any signed-in page
- THEN the header shows "Gemeente Voorbeeld" with a building left of NL/EN
- AND the chip opens /mijn/details
- @e2e exclude covered by tests/header-tools-actions.spec.mjs 'a signed-in organisation becomes a chip on the declared route', 'mijn-commonground opens its details from the organisation chip' and 'the chip sits left of the languages in both designed header rows' (node, check:header-tools-actions)

#### Scenario: Signed out, there is no chip

- GIVEN the same portal
- WHEN a visitor opens the sign-in page
- THEN the header shows no organisation chip
- @e2e exclude covered by tests/header-tools-actions.spec.mjs 'no route, no session or no organisation name draws no chip' (node, check:header-tools-actions)

### Requirement: A portal may list its languages in the account menu

A portal whose `headerTools.languagesInMenu` is true and whose `headerTools.accountMenu` is on MUST,
for a signed-in person, leave the language switch out of the header and list each language the
page is not in as a link in the account menu, named in its own language and marked with its
`lang`. A signed-out visitor MUST keep the switch in the header. Board conduction/PtHeader draws
no language switch beside the bell and the person.

#### Scenario: Mijn Conduction keeps English in the person's menu

- GIVEN the portal mijn-conduction in Dutch and English with languagesInMenu and the account menu
- WHEN Fatima, signed in, opens a page in Dutch
- THEN the header draws no language switch
- AND the account menu lists "English" before signing out
- AND the sign-in page still draws the switch in the header
- @e2e exclude needs a signed-in portal session; measured by compdiff (workspace-demo conduction-PtTickets), pinned by tests/header-tools-actions.spec.mjs and PortalShellTest

### Requirement: A portal may put the own area first in the account menu

A portal whose `headerTools.accountEntryFirst` is true and whose `headerTools.accountMenu` is on
MUST list the own-area entry (`accountLabel`) first in the account menu, before the portal's own
`menuItems`; signing out stays last. Without it, or without the account menu, the order stays as
before. Board conduction/PtChrome orders the menu Account, Team, Uitloggen.

#### Scenario: Mijn Conduction lists Account before Team

- GIVEN the portal mijn-conduction with the account menu, accountLabel "Account", menuItems Team and accountEntryFirst
- WHEN Fatima, signed in, opens the account menu
- THEN the menu reads Account, Team, Uitloggen in that order
- @e2e exclude needs a signed-in portal session; pinned by tests/header-tools-actions.spec.mjs and PortalShellTest

### Requirement: A portal may offer its languages as one button beside the bell

A portal whose `headerTools.languageMenu` is true and that lists two or more languages MUST draw
them in the header as one button with a globe and the current language's code (NL, EN), beside
the bell while signed in and before the way in while signed out. The button MUST carry an
accessible name with the current language in full and open a list (`role="menu"`) of the portal's
languages, each a link (`menuitemradio`, `hreflang`, `lang`) to the same page in that language,
the current one checked. Escape closes the list. With the button on, the header draws no row of
language links. Without it the header keeps its language links as before. Board
conduction/PtChrome moves the language choice out of the user menu next to the bell.

#### Scenario: Mijn Conduction names its language beside the bell

- GIVEN the portal mijn-conduction with locales nl and en and headerTools.languageMenu true
- WHEN Fatima, signed in on a Dutch page, looks at the header
- THEN a button with a globe and "NL" stands beside the bell, named "Taal: Nederlands"
- AND the header draws no NL | EN links
- AND opening it lists Nederlands (checked) and English, English linking to the page in English
- @e2e exclude needs a signed-in portal session; pinned by tests/header-tools-actions.spec.mjs and PortalShellTest

### Requirement: A person at several clients switches the organisation from the account menu

A portal whose `headerTools.organisationSwitch` is true and whose `headerTools.accountMenu` is on
MUST, for a signed-in person who is a contact at two or more clients, list those organisations at
the top of the account menu as a group (`role="group"`, named "Organisatie") of `menuitemradio`
entries with the organisation's initials and name, the active one checked, followed by a
separator. The site MUST read the organisations from `GET /portal/api/organisations` and send a
choice to `PUT /portal/api/organisations/active`; the server checks the choice
(client-organisation-switch REQ-CSW-002). After the server takes it the page MUST load again, so
every read follows the chosen organisation. Choosing the active one changes nothing. With one
organisation, an unreadable list, or the setting off, no switch is drawn.

#### Scenario: Fatima reads for Noorderwaard instead of Conduction

- GIVEN the portal mijn-conduction with organisationSwitch, and Fatima a contact at Conduction (active) and Noorderwaard
- WHEN she opens the account menu
- THEN the menu starts with Conduction (checked) and Noorderwaard, then a separator, Account, Team, Uitloggen
- WHEN she chooses Noorderwaard
- THEN the site sends PUT /portal/api/organisations/active with Noorderwaard's client id and loads the page again
- @e2e exclude needs a signed-in portal session at two clients; pinned by tests/header-tools-actions.spec.mjs and PortalShellTest

#### Scenario: One organisation draws no switch

- GIVEN a person who is a contact at one client
- WHEN they open the account menu
- THEN it holds no organisation entries and no separator
- @e2e exclude needs a signed-in portal session; pinned by tests/header-tools-actions.spec.mjs

### Requirement: A portal may add its own entries to the account menu

A portal whose `headerTools.menuItems` lists entries `{route, label}` (label as text or per
language) MUST show each entry with a route and a word in the account menu, before the own area and
signing out, in the page's language. An entry without a route or a word MUST be left out. A section
the menu carries this way MAY be left out of the resident menu with `residentMenu.leaveOut`; its
route stays.

#### Scenario: Mijn commonground.nu keeps "Je gegevens" in the person's menu

- GIVEN the portal mijn-commonground with menu entries Je gegevens (/mijn/details) and Je account (/mijn/account), and details and account left out of the resident menu
- WHEN a client opens the account menu
- THEN it lists "Je gegevens" and "Je account" before signing out
- AND the tab row carries no "Je gegevens" tab
- @e2e exclude covered by tests/header-tools-actions.spec.mjs 'mijn-commonground moves its details from the tabs into the account menu' (node)

### Requirement: The header may set a label over the portal's name

The header block MAY name an `eyebrow`, a small label over the portal's name, as one text or per
language. With `lockupWithoutRule` a lockup MUST set the name beside the logo without its rule. A
header that names no label MUST render as before.

#### Scenario: Mijn Conduction's lockup
@e2e exclude rendered by the node spec tests/header-utility-bar.spec.mjs; a live check is task 3
- GIVEN the header block of mijn-conduction with `lockup`, `lockupWithoutRule` and the label "Conduction"
- WHEN the header renders
- THEN "Conduction" stands small over "Mijn Conduction" beside the logo, with no rule

### Requirement: The sign-in page may be split into a brand panel and a card

With `authentication.signInPage.layout: "split"` and a panel holding at least one point, the
sign-in page MUST show the panel as the brand half of the page, before the ways in, and the ways in
on a card. The panel MAY carry a label, a lead, marks at its foot and a powered-by line, and
`tone: "accent"` MUST colour it with the set's accent. The ways in and how they sign in MUST NOT
change.

#### Scenario: Mijn Conduction's sign-in page
@e2e exclude rendered by the node spec tests/site-chrome.spec.mjs; a live check is task 3
- GIVEN mijn-conduction's sign-in page with `layout: "split"` and its panel
- WHEN a visitor opens the sign-in page
- THEN the panel with "Je omgeving, je tickets en je afspraken op één plek." fills one half and the e-mail form stands on a card in the other

#### Scenario: Without a panel the layout stays
@e2e exclude rendered by the node spec tests/site-chrome.spec.mjs
- GIVEN a sign-in page with `layout: "split"` and no panel
- WHEN it renders
- THEN it is the column of cards as before

### Requirement: A portal may hold the account menu in its phone menu

A portal whose `headerTools.phoneMenuHoldsAccount` is true MUST, on a screen narrower than 768px, show one menu when the menu button is opened. The menu MUST hold, in this order: every nav menu with its items listed under its title; the signed-in person's initials, name and email address; the person's organisations, when there is more than one, with the active one checked; then the account menu's entries and sign-out. The separate account button MUST NOT show at that width. Every line MUST come from the nav configuration, the session or the account menu's entries, and a line whose data is missing (no email address, one organisation) MUST be left out rather than filled in. A portal without the flag, or with any value other than true, MUST keep the menu button and the account button as before. Wider screens MUST be unchanged.

#### Scenario: mijn-conduction on a phone
- **GIVEN** mijn-conduction sets `headerTools.phoneMenuHoldsAccount` to true, as board conduction/PtChromePhone draws its menu
- **WHEN** a signed-in client opens the menu at 390px wide
- **THEN** it shows Overzicht, Tickets with Mijn tickets, Ticket aanmaken and App of omgeving aanvragen under it, Documenten, Berichten and Omgeving, then the person with their email address, then Account, Team and Uitloggen, and nothing overflows the screen
- @e2e exclude rendered by the node spec tests/header-tools-actions.spec.mjs (the flag, the listed items and the account part in source); the 390px render was checked by hand on the sandbox, a live check belongs with the site-chrome Playwright suite

#### Scenario: A person in two organisations
- **GIVEN** a signed-in client who reads for two organisations
- **WHEN** they open the phone menu of a portal with the flag
- **THEN** both organisations are listed under "Organisatie" between the person and Account, the active one checked, and choosing the other switches to it
- @e2e exclude rendered by the node spec tests/header-tools-actions.spec.mjs (the labelled organisation list in the account part); the sandbox client has one organisation, so no live render

#### Scenario: A session without an email address
- **GIVEN** a signed-in session that carries no email address
- **WHEN** the phone menu is opened
- **THEN** the person line shows initials and name only
- @e2e exclude covered by tests/Unit/Controller/SessionControllerTest.php::testIndexServesThePersonsEmail (phpunit) and the `v-if="person.email"` line the node spec tests/header-tools-actions.spec.mjs checks

#### Scenario: A portal without the flag
- **GIVEN** a portal whose `headerTools` has no `phoneMenuHoldsAccount`, or a value other than true
- **WHEN** it is opened at 390px wide
- **THEN** the menu button opens the nav only and the account button opens the account menu, as before
- @e2e exclude covered by the node spec tests/header-tools-actions.spec.mjs (mijn-commonground projects no flag) and tests/Unit/Service/Cms/PortalShellTest.php::testThePhoneMenuHoldsTheAccountOnlyWithTheAccountMenu (phpunit)

#### Scenario: The flag passes only as true
- **GIVEN** a portal's `headerTools.phoneMenuHoldsAccount` is "yes"
- **WHEN** the site shell projects the portal for the page
- **THEN** the projected header tools carry no `phoneMenuHoldsAccount`
- @e2e exclude covered by tests/Unit/Service/Cms/PortalShellTest.php::testThePhoneMenuHoldsTheAccountOnlyWithTheAccountMenu (phpunit)
