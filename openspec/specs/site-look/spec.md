# site-look Specification

## Purpose
How the public site looks once a portal has a design: the type faces, the hero, the content blocks and the page layout follow the portal's theme and the design boards, using theme tokens only.

## Requirements

### Requirement: A designed portal reads its body and heading faces everywhere

On a portal with the designed header, `body` MUST read the set's document font, and every heading
MUST read the set's heading font unless a rule names that heading's own family.

#### Scenario: Vaartveld
@e2e exclude CSS checks in node: tests/site-look/designed-site-type.spec.mjs; measured on :8092 (proof run 2 instance)
- GIVEN the vaartveld set, with Red Hat Text for text and Red Hat Display for headings
- WHEN the home page renders
- THEN `body` computes Red Hat Text and the hero heading Red Hat Display

### Requirement: A melding must be a card with the tint of its kind

A melding (`nlAlert`) MUST have padding inside, a gap between its heading and text, and a
background in the tint of its kind: info the set's primary light, ok, warning and error the set's
status badge background for that kind. Each MUST read the Utrecht alert token first. Two meldingen
side by side in the grid MUST be one height.

#### Scenario: Two cards side by side
- GIVEN the meldingen "Online melden" and "Liever bellen?" in one grid row
- WHEN the page renders
- THEN both show as tinted cards of the same height with room around the text

### Requirement: A link list must be a named landmark with targets of at least 24px

A link list with a heading MUST be a `nav` named by its heading through an id unique on the page. A
link list without a heading MUST NOT be a landmark. Each link MUST be at least 24px high.

#### Scenario: Three link lists on one page
- GIVEN a home page with the link lists "Over onze school", "Praktisch" and "Meedoen"
- WHEN axe checks the page
- THEN it reports no `landmark-unique` and no `target-size` finding

### Requirement: A hero must show its heading, lead and search box together

A hero block MUST show its heading and lead whether or not it holds a search box, unless the author
sets `headingVisible: false`. The search box MUST have an accessible name: the author's
`searchLabel`, shown above the box; else, when the heading is hidden, the heading, shown above the
box; else the submit button's word, for screen readers only. The plain hero's lead MUST be 20px on
a line of at most 40rem unless the set names another size.

#### Scenario: A school hero with a search box
@e2e exclude Rendered in node: tests/site-look/hero-heading.spec.mjs; live screenshot on :8092 in the PR
- GIVEN the Esdoornveen home hero "Een vak leer je door het te doen" with a search box labelled "Zoek een opleiding"
- WHEN the page renders
- THEN the heading, the lead and the labelled search box all show

#### Scenario: No label of its own
- GIVEN a hero "Wat wilt u regelen?" with a search box and no `searchLabel`
- WHEN it renders
- THEN the heading shows and the box is named "Zoeken" for screen readers, not by the heading again

#### Scenario: The author hides the heading
- GIVEN a hero with a search box and `headingVisible: false`
- WHEN it renders
- THEN the heading is for screen readers only and its text labels the box, visibly
- @e2e exclude covered by tests/site-look/hero-heading.spec.mjs 'an author who hides the heading gets the old band: the heading names the box' (node)

### Requirement: A page must have one title heading

The renderer MUST NOT print its own page title when the page's hero or main region holds a `hero`,
a `publicationDetail` or an `nlHeading` at level 1.

#### Scenario: A content page that opens with its own heading
- GIVEN the wilgenboom page "Uw kind afwezig melden" whose first block is an `nlHeading` at level 1
- WHEN it renders
- THEN "Uw kind afwezig melden" shows once, as the page's only h1
- @e2e exclude covered by tests/site-look/page-layout.spec.mjs 'a page that opens with a level 1 heading block gets no second title' (node)

#### Scenario: A section heading
- GIVEN a page whose first block is an `nlHeading` at level 2
- WHEN it renders
- THEN the renderer prints the page title as the h1 above it

### Requirement: The menu must mark the section of the page on screen

A top-level menu item whose link is the route MUST carry `aria-current="page"`. An item whose link
is a section the route sits in (the route starts with the link and a slash, and the link is not
`/`) MUST carry `aria-current="true"` and the same visible mark as the current page.

#### Scenario: A page inside a section
- GIVEN the wilgenboom menu with "Praktisch" at `/praktisch`
- WHEN a visitor opens `/praktisch/afwezig-melden`
- THEN "Praktisch" is bold with the accent bar and carries `aria-current="true"`, and "Home" carries none

### Requirement: The designed footer must keep every column on one row on a desktop

Above 1024px the designed footer MUST show the brand column and then every contact and menu column
on one row, however many there are. At 1024px and below it MUST wrap into two columns, and into one
on a phone.

#### Scenario: Four columns after the brand
- GIVEN a footer with a contact block and three menus, the last "Over deze website"
- WHEN it renders at 1440px
- THEN "Over deze website" stands beside the other columns, not under the logo

### Requirement: A date inside page content must read in the content language

The site shell MUST provide the language of the page on screen (the page record's `locale`, else
the site's language) to its blocks and set it as the page's `lang`. The news list, the news
article, the event list and the catalogue MUST format their dates in that language. Without the
shell, the document's language MUST apply.

#### Scenario: A Dutch page in an English browser
@e2e exclude Rendered in node with an English document: tests/site-look/content-dates.spec.mjs
- GIVEN the wilgenboom home page (locale `nl`) on a portal that declares `nl` and `en`, opened by a browser that asks for English
- WHEN "Deze maand op school" and "Nieuws van school" render
- THEN the tiles read "7 okt" and the news rows "2 oktober 2026"

#### Scenario: A page outside the shell
@e2e exclude Rendered in node: tests/site-look/content-dates.spec.mjs
- GIVEN an event list rendered without the site shell in an English document
- WHEN it renders
- THEN its tiles read "Oct"

### Requirement: Only the address of a footer contact line is a link

A footer contact line with an address whose text starts with a label and a colon ("E-mail: ...")
MUST render the label as text and only the words after it as the link. A line with an address and no
such label MUST link as a whole; a line without an address MUST be text.

#### Scenario: De Wilgenboom's e-mail line
- GIVEN the contact line "E-mail: [e-mailadres]" with `href: "mailto:info@example.org"`
- WHEN the footer renders
- THEN "E-mail: " is text and only "[e-mailadres]" is a link

### Requirement: A hero action may be a text link or carry a chevron

A hero action with `style: "link"` MUST render as an underlined text link without a box; an action
with `chevron: true` MUST show a chevron after its label. Any other value keeps today's button.

#### Scenario: Vaartveld's hero
- GIVEN the actions "Kom kennismaken" with a chevron and "Lees wat er speelt op school" as a link
- WHEN the hero renders
- THEN the first is a button with a chevron and the second an underlined link beside it

### Requirement: The hero aside and date tiles follow the set

The month of a date tile MUST take the set's `--thematiq-date-month-text-transform`, and nothing
when the set names none. A framed event list inside the hero aside card MUST draw no frame of its
own.

#### Scenario: The academy's next course days
- GIVEN the academy home with its course list in the hero aside, on the warmtepompacademie set
- WHEN it renders
- THEN the list sits in one white card and the months read "OKT", "NOV"

### Requirement: A portal chooses the words of the last crumb

The portal record MAY carry `breadcrumb`, `menu` or `page`; anything else MUST read as `menu`. With
`menu` every crumb that the header menu links to MUST read the menu's words. With `page` the last
crumb MUST read the page's own title when it has one; the crumbs above it keep the menu's words.

#### Scenario: "Nieuws en documenten" on a school portal
- GIVEN a portal with `breadcrumb: "page"` and a menu item "Nieuws" linking to `/zoeken`, the page titled "Nieuws en documenten"
- WHEN a visitor opens `/zoeken`
- THEN the breadcrumb reads "Home › Nieuws en documenten"

#### Scenario: Zuiddrecht keeps the menu's words
- GIVEN a portal without `breadcrumb`
- WHEN a visitor opens a page the menu links to as "Afval"
- THEN the last crumb reads "Afval"
- @e2e exclude covered by tests/site-look/breadcrumb-words.spec.mjs 'every other portal keeps the menu words (Zuiddrecht, "Home › Afval")' (node)

### Requirement: The sign-in page is named sign-in in the breadcrumb

When the own area is shown to a visitor who is not signed in, the breadcrumb MUST read home and then
"Inloggen" ("Log in" in English).

#### Scenario: Signed out on Mijn Wilgenboom
@e2e exclude Unit check in node: tests/site-look/breadcrumb-words.spec.mjs; live screenshot on :8092 in the PR
- GIVEN a visitor who is not signed in
- WHEN they open `/mijn` on De Wilgenboom
- THEN the breadcrumb reads "Home › Inloggen"

### Requirement: A lone sign-in card reads as one row

On the designed site, when a portal offers one way in, its card MUST show the line under the title,
beside the mark, in the muted text colour; with two or more cards the line stays under the mark and
the title.

#### Scenario: De Wilgenboom's DigiD card
- GIVEN De Wilgenboom with DigiD as its only way in
- WHEN the sign-in page renders
- THEN "Met de DigiD-app of met een sms-code" stands under "Ouder of verzorger", beside the DigiD mark
- AND "Werkt u bij De Wilgenboom? Log in op de werkplek" reads as one line

### Requirement: A news article reads like the article board

A page whose main region holds an `nlNewsArticle` MUST NOT print its own title as an h1. Once the
article is read, the breadcrumb MUST end on the article's title. When the block declares
`sectionHref`, the breadcrumb MUST read home, then that section (its `sectionLabel`, else the menu's
words for it), then the title, and the header menu MUST mark the item that links to the section. A
list in the body whose every item opens with a bold label MUST render as a block of labels and
values on the muted surface, not as bullets.

#### Scenario: The Kinderboekenweek article on De Wilgenboom
@e2e exclude Unit and render checks in node: tests/site-look/article-page.spec.mjs; live screenshot on :8092 in the PR
- GIVEN the `/nieuws` page with an `nlNewsArticle` declaring `sectionHref: "/zoeken"` and `sectionLabel: "Nieuws en documenten"`, and a menu item "Nieuws" linking to `/zoeken`
- WHEN a visitor opens `/nieuws/<id>` of "De Kinderboekenweek is begonnen"
- THEN the only h1 is "De Kinderboekenweek is begonnen"
- AND the breadcrumb reads "Home › Nieuws en documenten › De Kinderboekenweek is begonnen"
- AND "Nieuws" in the menu carries `aria-current="true"`
- AND "Wanneer", "Waar", "Meenemen" and "Helpen" show as labels beside their values in one grey block

#### Scenario: An article that is not found
- GIVEN an id that is no public item of the portal
- WHEN the article block has read it
- THEN it tells no subject, and the breadcrumb keeps the route's own words

### Requirement: A melding may carry a button, bold words and a plain look

An `nlAlert` with `action: {label, href}` and a safe address MUST render a primary button link with
a chevron inside the melding, under the words when it has a heading and beside them when it has none.
`kind: plain` MUST render a white card with a hairline. Words between a pair of `**` MUST render bold,
as text. A `warning` and an `error` MUST show a mark before the words.

#### Scenario: "Online melden" on De Wilgenboom
@e2e exclude Render check in node: tests/site-look/callouts-steps-tables.spec.mjs; live screenshot on :8092 in the PR
- GIVEN an `nlAlert` with heading "Online melden" and `action: {"label": "Afwezig melden", "href": "/mijn"}`
- WHEN the content page renders
- THEN "Afwezig melden" is a button with a chevron inside the tinted card, under its text

#### Scenario: "Liever bellen?"
- GIVEN an `nlAlert` with `kind: "plain"` and text "Bel **[telefoonnummer]**"
- WHEN it renders
- THEN it is a white card with a line, and "[telefoonnummer]" is bold

### Requirement: Numbered steps may be compact, with the lead in bold

An `nlList` with `display: numbered` MUST render an ordered list whose numbers stand in filled
circles in the primary colour; of a plain line only the words up to the first comma, question mark,
colon or full stop MUST be bold; of a `{title, text}` line the title.

#### Scenario: Esdoornveen's "Zo werkt het"
- GIVEN the line "Weer beter? Meld je beter in Mijn Esdoornveen."
- WHEN the list renders with `display: numbered`
- THEN "1" stands in a purple circle and only "Weer beter?" is bold

### Requirement: A table may name each row

An `nlTable` with `rowHeaders` MUST render the first cell of each row as a bold row header
(`th scope="row"`); without it every body cell stays a data cell.

#### Scenario: "Wat meldt u hoe?"
- GIVEN the table with `rowHeaders: true`
- WHEN it renders
- THEN "Ziek", "Dokter of tandarts", "Te laat" are bold row headers

### Requirement: A hero may stand centred with a notice and the sign-in

A hero with `align: "center"` MUST stand its heading, lead and blocks in one centred column. A
hero `notice` (`lead`, `text`, `linkLabel`, `linkHref`) MUST render as a boxed note above the
heading when it has a lead or a text, with its link only when the link has a label and a
followable address. A hero's `blocks` MUST render under the lead in the authored order, only for
the keys `nlSignIn`, `nlParagraph`, `nlLinkList` and `nlButtonLink`, six at most, and each MUST get
the props the host gives the same block on a page (the sign-in its portal's ways in). The sign-in
with `display: "button"` MUST draw one button: the first way its `listWays` names, with a DEMO mark
for a demo way and the placement's `buttonLabel`, else the card's button. The emblem header
(board rijkshuisstijl/PtHeader) MUST put bulleted lists in the set's face, as a designed header
does.

#### Scenario: MijnOverheid (voorbeeld)'s start page
- GIVEN the ministry example site and the voorbeeldzaken set with example-resident sign-in on
- WHEN a visitor opens the start page
- THEN board rijkshuisstijl/PtStart's band shows: the notice "Nieuw: lopende zaken van de gemeente", "MijnOverheid", "voorbeeld", the lead, "DEMO Inloggen met DigiD", "Bekijk alle inlogmogelijkheden", "Ik ben nieuw" and the demo line
- AND the DigiD button signs Esther van Dam in and opens her overview

#### Scenario: A block a hero may not hold
- GIVEN a hero whose blocks name `hero` and `nlCases`
- WHEN it renders
- THEN neither renders inside it

### Requirement: Link columns may be ruled with a text, a list and a more-link

A link-columns band (`nlLinkColumns`) column MAY carry, beside its `title` and `links`, a `text`,
bulleted `items` and one `more` link (`label`, `href`); a column MUST show when it has any of
these, and a link without words or a followable address MUST be left out. With `look: "ruled"`
each column MUST stand between a rule above and below, and its more-link MUST be bold and
underlined with a chevron after it (board rijkshuisstijl/PtStart, "Wat kunt u met
MijnOverheid?"). Any other look MUST draw as before.

#### Scenario: MijnOverheid (voorbeeld)'s three columns
- GIVEN the ministry example site's start page
- WHEN a visitor opens it
- THEN "Berichtenbox", "Lopende zaken" and "Uw gegevens" stand side by side, each between two rules, with its text, three bullets and "Lees meer over ..." with a chevron

#### Scenario: A column with an unfollowable more-link
- GIVEN a column with only a title and `more.href` `javascript:alert(1)`
- WHEN the band renders
- THEN the column is left out

### Requirement: A link list may hold lines that are no links

A link list (`nlLinkList`) MAY carry `items`: lines of text between its intro and its links, each
marked by a small square in the primary colour (board rijkshuisstijl/PtStart, "Aangesloten
organisaties", on the `tinted` display). Lines without text MUST be left out.

#### Scenario: The connected organisations
- GIVEN the ministry example site's start page
- WHEN a visitor opens it
- THEN a tinted panel "Aangesloten organisaties" lists the three organisations as plain lines and "Alle aangesloten organisaties" as the one link

### Requirement: A description list may stand in columns with a note and a link

A description list (`nlDescriptionList`) with `display: "columns"` MUST stand its rows side by side,
the term bold. A row MAY carry a `note`, a smaller line under its description, and a `link`
(`label`, `href`) that stands where the description says `{link}`, else after it; a link without
words or a followable address MUST be left out together with its `{link}`. Any other display MUST
draw as before.

#### Scenario: Neem contact met ons op
- GIVEN the ministry example site's start page
- WHEN a visitor opens it
- THEN "Telefoon" and "Contactformulier" stand side by side, the phone number with "werkdagen van 8.00 tot 18.00 uur" under it, "contactformulier" a link inside its sentence, and an outlined "Veelgestelde vragen" button under them

### Requirement: A crumb above the page reads its page's title

A crumb for a route above the page on screen that no header menu names SHALL read the title of the page published at that route, in the visitor's language, and fall back to the route segment only when no page is published there. The site SHALL read the page titles only on a route that has such a crumb.

#### Scenario: A service page that no menu names
- GIVEN Mijn Lindenmark's page /verhuizing-doorgeven/aanvragen, under the service page "Verhuizing doorgeven" that no menu names
- WHEN a visitor opens it
- THEN the trail reads "Home › Verhuizing doorgeven › …", not "Verhuizing-doorgeven"

### Requirement: A set may give the signed-in pages a ground of their own

A set that opts in with `--nldesign-website-account-ground: on` and names `--nldesign-website-account-ground-color` SHALL see the main of every signed-in
page of the own area painted in that colour from the left to the right edge of the viewport and
down to the footer. The sign-in page of the own area MUST keep its own ground. A set that does not
opt in MUST see no change.

#### Scenario: Mijn KVK on grey
- **WHEN** the kvk set names `#efefef` and Fenna opens her Berichten
- **THEN** the page between the header and the footer is #efefef from edge to edge

#### Scenario: A set without the token
- **WHEN** the zuiddrecht set names no account ground and a resident opens the own area
- **THEN** the page keeps the ground it had

### Requirement: A set may draw the footer as one block that holds its bands

A set that opts in with `--nldesign-website-footer-one-ground: on` SHALL see the footer element
painted in the footer colour with the content band transparent, so the legal band is drawn inside
the footer block. The colours a reader sees MUST stay the same. A set that does not opt in MUST see
no change.

#### Scenario: Mijn KVK footer
- **WHEN** the kvk set opts in and Fenna opens Mijn KVK
- **THEN** the footer element carries the footer colour and the colophon bar sits inside it

#### Scenario: A set without the opt-in
- **WHEN** the zuiddrecht set does not opt in
- **THEN** the content band keeps the footer colour and the footer element stays transparent

### Requirement: A set may draw the header as one block that holds its bands

A set that opts in with `--nldesign-website-header-one-ground: on` SHALL see the header element
painted in the header colour with the lockup band transparent, so the header is drawn as one block
holding the utility bar, the lockup and the navigation. The colours a reader sees MUST stay the
same. A set that does not opt in MUST see no change.

#### Scenario: Mijn KVK header on the grey account ground
- **WHEN** the kvk set opts in and Fenna opens Mijn KVK
- **THEN** the header element carries the header colour and stands as one block on the grey ground

#### Scenario: A set without the header opt-in
- **WHEN** the zuiddrecht set does not opt in
- **THEN** the lockup band keeps the header colour and the header element stays transparent

### Requirement: A description list may stand as fact boxes

A description list (`nlDescriptionList`) with `display: "facts"` MUST draw each row as a small box on the set's primary-light tint, the term small and muted above the description, up to four boxes a row and one a row on a phone. Rows without a term MUST be left out, as in every display.

#### Scenario: Verhuizing doorgeven in short
- GIVEN Mijn Lindenmark's service page /verhuizing-doorgeven (board frankendesk/PtService)
- WHEN a visitor opens it
- THEN "Voor wie", "Kosten", "Invullen" and "Verwerking" stand as four boxes in one row under the lead, each with its value under it

### Requirement: A note may be a card with a list and a line for the signed-in visitor

A note (`nlNote`) with `tone: "card"` MUST draw as a card with a rule on the document ground, and with `tone: "tint"` as a card on the set's primary-light tint. A toned note MAY list lines under its text (`items`): a string is a line, `{label, href}` a link (a link without a followable address keeps its words), numbered with `ordered`, at most twelve. With `display: "action"` the buttons MUST stand first, the first one filled, and the text beside them. A note MAY carry `textSignedIn` and `buttonsSignedIn`: a visitor with a portal session MUST read those instead, `{name}` being their name; without a session, or when `{name}` is asked and the session carries no name, the note MUST read `text` and `buttons`. Whether a session is there and the name MUST come from the host after the authored props, so a page cannot claim either.

#### Scenario: Start de aanvraag
- GIVEN Mijn Lindenmark's service page /verhuizing-doorgeven and Noor Lindqvist signed in
- WHEN she opens it
- THEN the start card shows the filled button "Start de aanvraag" with "U bent ingelogd als Noor Lindqvist. U kunt tussendoor opslaan." beside it
- AND signed out it shows "Inloggen en de aanvraag starten" with "U logt eerst in. U kunt tussendoor opslaan."
- @e2e exclude covered by tests/service-page-cards.spec.mjs 'a signed-in visitor gets the note's own buttons when it has them' (node)

#### Scenario: Voordat u begint and Zo werkt het
- GIVEN the same page
- WHEN a visitor opens it
- THEN "Voordat u begint" is a card with three bulleted lines, "Zo werkt het" a card with four numbered steps, and the aside's "Veelgestelde vragen" a card of three links

### Requirement: A toned note may carry the page heading and a badge

A toned note (`nlNote` with a `tone`) MAY set `headingLevel: 1`: its heading MUST then be the page's h1; any other value MUST keep an h2. A toned note MAY carry a `badge`, a short mark drawn as a pill under the note. A plain note (no tone) MUST ignore both.

#### Scenario: Mijn commonground.nu signed out
- GIVEN mijn.commonground.nu's start page and no portal session
- WHEN a visitor opens it
- THEN the left of the band is a dark card whose h1 is "Mijn commonground.nu", with the intro, three lines and the badge "powered by Conduction"
- AND the sign-in card stands to its right

### Requirement: A toned note may carry the set's logo and mark its lines with the emblem

A toned note MAY set `logo: true`: it MUST then draw the set's logo above its heading, the light logo on the `inverse` ground and the logo on any other, as decoration hidden from assistive technology (the heading names the page). A toned note MAY set `itemMark: emblem`: each line of its unnumbered list MUST then carry the set's emblem in place of a bullet. Any other `itemMark` MUST keep the bullet. A plain note (no tone) MUST ignore both.

#### Scenario: Mijn commonground.nu signed out
- GIVEN mijn.commonground.nu's start page, the commonground set and no portal session
- WHEN a visitor opens it
- THEN the dark card shows the light commonground logo above "Mijn commonground.nu"
- AND each of its three lines starts with the CG mark

### Requirement: A page may name its own trail

A grid page MAY name the crumbs above itself in `body.trail`, each `{label, route}` with an in-site route ('/...'), at most five. The page's trail MUST then read those crumbs followed by the page's own title, in place of the trail derived from its route. A crumb without words or with an address outside the site MUST be left out; a page whose trail keeps no crumb, and a page with a subject on screen, MUST keep the trail derived from its route.

#### Scenario: Verhuizing doorgeven under Alle diensten
- GIVEN Mijn Lindenmark's service page /verhuizing-doorgeven, which names "Alle diensten" and "Wonen en verhuizen"
- WHEN a visitor opens it
- THEN the trail reads "Alle diensten › Wonen en verhuizen › Verhuizing doorgeven", both crumbs leading to /diensten

### Requirement: The house mark takes its shape from the set

The site's house marks (the heading eyebrow, a figure's state mark, the greeting eyebrow, the link rows mark, and the own-account, own-team and maintenance marks) MUST take their shape from the portal token `--nldesign-website-house-mark-clip-path`. Without the token a mark MUST be a plain block. No site component MAY draw a fixed hexagon: the hexagon is Conduction's mark and only a Conduction portal sets it.

#### Scenario: A commonground ticket's 'Hoort bij'
- GIVEN mijn.commonground.nu, whose tokens set the house mark to its diamond
- WHEN a signed-in visitor opens a ticket
- THEN the marks before 'Hoort bij' rows are diamonds, not hexagons
- @e2e exclude covered by tests/house-mark-tokens.spec.mjs 'Conduction sets the hexagon, commonground its diamond, no other portal a hexagon' and 'the house marks read the token, a plain block without it' (node); the seeded ticket has no linked app, so a browser run shows no 'Hoort bij' row

#### Scenario: Conduction keeps its hexagon
- GIVEN mijn.conduction.nl, whose tokens set the house mark to the pointy-top hexagon
- WHEN a signed-in visitor opens a ticket or the start page
- THEN the marks read as hexagons, as before
- @e2e exclude covered by tests/house-mark-tokens.spec.mjs 'Conduction sets the hexagon, commonground its diamond, no other portal a hexagon' (node); the signed-in render is recorded in the archived change's task 2.1
