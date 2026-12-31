# site-mijn-omgeving Specification

## Purpose
A signed-in resident's own area on the portal site ("mijn omgeving") shows cases, tasks, messages, documents and the people they act for. This spec covers the components that draw it: case cards, process steps, action rows with text badges, file items, a contact timeline, the grouped resident menu, and the loading and empty states. They use the Den Haag component CSS on portaliq's own Vue markup, load only when a page needs them, and open on what the resident still has to do.

## Requirements

### Requirement: Mijn omgeving components MUST use the Den Haag CSS on our own markup and load on demand (REQ-SMO-001)

The case card, process steps, action row, data badge, file item, contact timeline and side navigation MUST render the class structure of the matching `@gemeente-denhaag/*` package and import only that package's `dist/index.css`. The package versions MUST equal the versions thematiq's Den Haag token mapping pins. No site chunk MAY contain a JavaScript module of these packages or of `react`. Each component MUST load on demand, and `npm run build:site` MUST stay within the site budget. Portaliq MUST NOT declare any `--denhaag-*` or `--nl-data-badge-*` value.

#### Scenario: The entry does not grow
- GIVEN the site built with every mijn omgeving component
- WHEN the build reports its entrypoint
- THEN the entrypoint is within `maxEntrypointSize` of `webpack.site.js`
- AND no chunk contains a module under `node_modules/react`

#### Scenario: A Den Haag portal paints its case card
- GIVEN a portal on the `denhaag` set with thematiq's bridge linked
- WHEN a resident opens "Mijn zaken"
- THEN each case card's computed background and title colour come from the bridge, not the initial value

### Requirement: A case card MUST show what a resident needs to decide whether to open it (REQ-SMO-002)

A case card MUST be one link whose name is the case title. It MUST show the case type's name when known, the status in words, and the case reference. When the collection supplies them it MUST also show the step position ("Stap 2 van 4"), the answer date and whose turn it is. Colour MUST NOT be the only carrier of the status.

#### Scenario: A running Woo request
- GIVEN a case "Woo-verzoek bomenkap Lindelaan", status "In behandeling", reference "2026-0003", step 2 of 4, answer by 30 October, the resident's turn
- WHEN the card renders, as in `DossiqOverview.dc.html`
- THEN it reads "In behandeling", "Zaak 2026-0003", "Stap 2 van 4", "Antwoord uiterlijk 30 oktober" and "Wacht op u"
- @e2e exclude covered by tests/mijn-cases.spec.mjs 'a running Woo request reads its status, reference, step, answer date and whose turn' (node)

#### Scenario: A case without progress data
- GIVEN a `cases` collection without `steps`, `dueField` or `turnField`
- WHEN its cards render
- THEN each shows title, status and reference, and no empty progress bar

### Requirement: Process steps MUST say where a case stands, in order (REQ-SMO-003)

The steps block MUST render the steps provider's answer as an ordered list in the order given. The current step MUST carry `aria-current="step"`. A done step MUST be announced as done and MAY show its date. A step's description MUST show under its label.

#### Scenario: The case page of `DossiqCase.dc.html`
- GIVEN the provider answers Ontvangen (done, 2 October), In behandeling (current), Besluit (todo), Afgerond (todo)
- WHEN the steps block renders
- THEN "In behandeling" is the current step and "Ontvangen" is announced as done

### Requirement: Tasks and messages MUST render as action rows with text badges (REQ-SMO-004)

A task or message row MUST be a list item with one link that names the row. A deadline MUST show as a badge with a date in words ("Voor 12 oktober"), or as a count of days from seven days out ("Nog 7 dagen"). An unread message MUST carry the badge "Nieuw". Badges MUST be text and MUST be read as part of the link.

#### Scenario: An unread message
- GIVEN an unread message "Wij hebben een vraag over uw Woo-verzoek"
- WHEN the inbox block renders
- THEN the row carries "Nieuw" and a screen reader hears it with the link name

#### Scenario: The words on a French or German page
- GIVEN Mijn Lindenmark, which reads nl, en, fr and de, and Noor acting for two parties
- WHEN she opens her overview in French (or German)
- THEN the mijn components read French (German): the chooser says "Passer à" and "Tous ceux pour qui vous agissez" ("Wechseln zu", "Alle, für die Sie handeln"), and their dates and times are written in that language; a language the components do not carry reads English, never Dutch
- @e2e exclude covered by tests/mijn-components.spec.mjs 'the mijn words read French and German with the same keys' (node)

### Requirement: A case's documents and history MUST render as file items and a contact timeline (REQ-SMO-005)

The documents block MUST list each document as a link that downloads it, with its name, its type and size in words ("PDF, 84 kB"), and who added it and when. The timeline block MUST list events newest first, each with its date and time and one sentence. Both MUST read the collection's existing `documents` and `timeline` providers.

#### Scenario: The receipt on the case page
- GIVEN the documents provider returns "Ontvangstbevestiging", from the municipality, 2 October 2026, PDF, 84 kB
- WHEN the documents block renders
- THEN the row reads "Ontvangstbevestiging" and "Van de gemeente, 2 oktober 2026. PDF, 84 kB"
- @e2e exclude covered by tests/mijn-documents.spec.mjs 'the receipt reads who sent it, when, its type and its size' (node)

### Requirement: The resident menu MUST show icons and counts in groups (REQ-SMO-006)

The resident menu MUST render each page's declared `icon` before its label, decorative to assistive technology. It MUST keep its counts, read as text ("1 nieuw"). It MUST group pages by `group` and leave out pages that declare `menu: false`.

#### Scenario: The guardian's menu in `Main.dc.html`
- GIVEN pages Overzicht, Berichten and Agenda in group "top", and per-child pages for Vera
- WHEN the menu renders
- THEN "Berichten" shows its icon and the count 3
- AND Vera's pages sit under a heading "Vera"

### Requirement: Mijn MUST open on what the resident still has to do (REQ-SMO-007)

`/mijn` MUST render a home instead of redirecting to the first menu entry. It MUST start with a greeting and, when anything is open, "Wat u nog moet doen" (board MyOverview), listing open portal tasks and the rows of every `tasks` block on a home page, by deadline. It MUST then render every page a contribution marks `home: true`. Without any home page it MUST show the running cases and the newest messages. It MUST NOT be blank: with nothing to show it MUST show an empty state.

#### Scenario: Sanne's overview in `DossiqOverview.dc.html`
- GIVEN dossiq marks `overzicht` as `home: true` with a `tasks` block on `vragenAanU`
- AND one open question with deadline 12 October
- WHEN Sanne opens `/mijn`
- THEN the first section is "Wat u nog moet doen" with "Beantwoord onze vraag over uw Woo-verzoek" and "Voor 12 oktober"

#### Scenario: A portal with nothing to do
- GIVEN a resident with no tasks, cases or messages
- WHEN they open `/mijn`
- THEN the page shows the greeting and an empty state that says there is nothing to do
- @e2e exclude covered by tests/mijn-home.spec.mjs 'a portal with nothing to do shows the greeting and says so' (node)

### Requirement: The resident MUST see and switch for whom they act (REQ-SMO-008)

While a resident acts for someone else, "Mijn overzicht" and "Mijn zaken" MUST show one bar: "U regelt nu zaken voor {party}", with the selector "Wissel naar" inside it (board `huisstijl/NamensBalk`). There is no second selector. The options MUST be the resident themselves ("Uzelf" with their name), each party they act for, named by its label, and "Iedereen voor wie u zaken regelt". The current party MUST be selected. Choosing a party MUST show only that party's cases. For the resident themselves the bar MUST read "U regelt nu uw eigen zaken.", and for everyone "U ziet nu de zaken van iedereen voor wie u zaken regelt." The bar MUST hold the link "Toegang tot zaken regelen". A page with `records` MUST show a switcher over the collection's rows as a radio group, with initials, a title and a subtitle. The chosen row MUST be part of the route. Switching MUST move focus to the page heading.

#### Scenario: Linda acts for her father, `huisstijl/NamensBalk`
- GIVEN Linda Bakker holds an active mandate for H. Bakker and has chosen it
- WHEN she opens "Mijn overzicht" or "Mijn zaken"
- THEN the bar reads "U regelt nu zaken voor uw vader, H. Bakker"
- AND "Wissel naar" offers "Uzelf, Linda Bakker", "Uw vader, H. Bakker" and "Iedereen voor wie u zaken regelt"
- AND after "Uzelf" the bar reads "U regelt nu uw eigen zaken.", after "Iedereen" it reads "U ziet nu de zaken van iedereen voor wie u zaken regelt."
- AND "Mijn zaken" shows only his cases

#### Scenario: A guardian switches child, `Main.dc.html`
- GIVEN the guardian overview declares `records: parentChildren` and the guardian has Vera and Sami
- WHEN she picks "Sami"
- THEN the route names Sami's record and every block shows Sami's data

### Requirement: Loading and empty states MUST say what is happening (REQ-SMO-009)

While a block loads, it MUST show a skeleton of its own shape, hidden from assistive technology, and one status message "Bezig met laden". A block with no rows MUST show an empty state that names what is empty and, when the block has one, the action to take. A list's empty state MUST NOT be a bare dash or an empty table.

#### Scenario: No messages yet
- GIVEN an inbox block with no messages
- WHEN it renders
- THEN it reads "U heeft nog geen berichten." and shows no empty list

### Requirement: Opening a record MUST land on its record page with that record chosen (REQ-SMO-010)

When a link opens a record of a collection (a notice, a message, a task, a case card), the site MUST also match pages whose `record` or `records` names that collection, not only pages with a `collection`, `detail` or `citizenCase` block on it. A matched record page MUST open on the route of that record, so its blocks show that record. A page with a list block on the collection MUST keep precedence, as today.

#### Scenario: A message about a case opens the case page
- GIVEN dossiq's case page `mijnZaken` is a record page on `mijnZaken` with `menu: false`
- AND a message links to case 2026-0003
- WHEN the resident follows the link
- THEN the case page opens with case 2026-0003 chosen
- @e2e exclude covered by tests/mijn-wave6.spec.mjs 'a message about a case opens the case page with that case chosen' (node)

### Requirement: This month keeps this week's past days

A calendar block drawn as tiles with `range: month` MUST start at this week's Monday, so the past
days of the current week stay in view, and MUST mark today's tile with `aria-current="date"`.
Without that range the tiles MUST start at today.

#### Scenario: A Thursday visitor
@e2e exclude Rendered in node: tests/site-look/month-keeps-this-week.spec.mjs
- GIVEN items on Thursday 1, Monday 5, Wednesday 7, Thursday 8 and Friday 9 October, and today Thursday 8 October
- WHEN "Deze maand" renders with `range: month`
- THEN it shows 5, 7, 8 and 9 October, with 8 October marked as today

### Requirement: A documents block for each record shows one group per record

A documents block with `eachRecord: true` MUST load its collection and draw one group per row, in the collection's order. Each group MUST be headed by the row's `titleFields` joined by a space, else the block's `label`, with the row's `subtitleFields`, else the block's `subtitle`, beside the heading, and MUST carry a heading id of its own. A group that lists nothing MUST say the block's `emptyLabel` when it has one. A document of a collection that is not a case collection MUST read its day, then its type and size ("2 oktober 2026 · PDF, 84 kB"), without naming a sender.

#### Scenario: Vera and Sami
- GIVEN Fatima may read Vera (Groep 7) and Sami (Groep 4) in `parentChildren`
- WHEN she opens "Rapporten en documenten"
- THEN she sees a group "Vera" with "Groep 7" beside it and a group "Sami" with "Groep 4"
- AND Vera's report reads "12 februari 2026 · PDF"
- @e2e exclude covered by tests/site-documents-groups.spec.mjs 'a page that is no record page draws a group per child the guardian may read', 'each record heads its group with its own title and subtitle, else the block's' and 'a paper that is not a case's reads its day, type and size, without a sender' (node)

### Requirement: The steps may draw the step that matters now as a highlight

A `steps` block MAY declare `display: "highlight"` with `eyebrow`, `buttonLabel` and `page`. The
site MUST then draw one card: the current step, else the first step that is not done, with the
step's name and its day (and time), its description, and a button that opens the page when the page
belongs to the same contribution. When every step is done it MUST draw no card.

#### Scenario: The next assessment
@e2e exclude Rendered in node: tests/site-look/steps-highlight.spec.mjs; PHPUnit PortalBlockResolverTest
- GIVEN the current step "Tussenbeoordeling" on 13 October 2026 at 10:00 with a description
- WHEN the placement page renders the highlight
- THEN the card reads "Volgende stap", "Tussenbeoordeling op dinsdag 13 oktober, 10.00 uur", the description and a button "Zelfbeoordeling afmaken"

### Requirement: A list row opens its collection's record page

When a resident chooses a row of a collection list, and another page of the same app is that collection's record page (it declares `record` or `records` on the collection and carries no list block on it), the site MUST open that page on the row's route (`<record page>/<id>`), as REQ-SMO-010 opens a linked record. A page that shows the row itself MUST keep it: the collection's own record page, and a page with a `detail` or `citizenCase` block on the collection.

#### Scenario: The assessor opens a shared portfolio from the overview
- GIVEN learniq's assessor overview lists `eaSharedPortfolios`
- AND its page `eaShare` is the record page of `eaSharedPortfolios`, out of the menu
- WHEN the assessor chooses Sanne's row under "Met u gedeeld"
- THEN the site opens `eaShare` on Sanne's share, with the entries it opens to him
- @e2e exclude covered by tests/open-record.spec.mjs "a list row opens its collection's record page when that is another page of the app" (node)

#### Scenario: A quote's record page draws its facts with a detail block and still opens from the list
- GIVEN pipelinq's `quote` page is the record page of `myQuotes`, with a `detail` block on `myQuotes` and the quote's lines
- AND the page `quotes` lists `myQuotes`
- WHEN Ahmed Benali chooses OFF-2026-0141 in the list
- THEN `quote` opens on that quote's route, its name the page heading once, its facts, its lines and the accept form (board zuidwaard/PtQuoteAccept)

#### Scenario: A list with its detail on the same page stays put
- GIVEN a page lists a collection and shows the chosen row in a `detail` block
- WHEN the resident chooses a row
- THEN the row is marked on that page and the detail block shows it

### Requirement: My tasks lists what the apps ask of the resident

"My tasks" MUST list, beside the resident's open portal tasks, the rows of every collection a contribution shows in a `tasks` block, once per app and collection, titled and dated as the first such block says. Only rows that match the collection's `defaultFilters` are listed. Each such row MUST open the page that shows its collection, with the row picked; when no page shows that collection and a `tasks` block on a record page names the row's `recordField`, the row MUST open that record (dossiq's request opens its case). The page MUST say there are no open tasks only when neither the portal tasks nor any such collection has a row.

#### Scenario: A request for a missing document
- GIVEN dossiq shows `vragenAanU` in a `tasks` block on its overview
- AND Sanne has an open request "Stuur de bouwtekening van uw dakkapel"
- WHEN she opens "Mijn taken"
- THEN the request is listed with its deadline
- AND choosing it opens the case it belongs to, where the request shows
- @e2e exclude covered by tests/tasks-page.spec.mjs 'my tasks reads every collection an app shows in a tasks block, once' (node)

#### Scenario: An answered request is no task
- GIVEN `vragenAanU` declares `defaultFilters: {state: "open"}`
- AND a request has `state: "answered"`
- WHEN "Mijn taken" lists the tasks
- THEN that request is not listed
- @e2e exclude covered by tests/tasks-page.spec.mjs 'my tasks reads every collection an app shows in a tasks block, once' (node)

### Requirement: The steps may draw as a row of bars

A `steps` block MAY declare `display: "bars"`. The site MUST then draw each step as a bar with the
step's name and one line under it: the step's description, else its date when the step is done. The
current step with a date MUST show its date: its description is the next-step card's text.
The bar's colour MUST NOT be the only sign of a step's state: the current step MUST carry
`aria-current="step"` and each step its state in words for a screen reader. Without the key the
steps MUST stay the process-steps list.

#### Scenario: Milan's placement
- GIVEN the placement steps "Overeenkomst getekend" (done, 27 August, described "27 augustus 2026"), "Werkplan gemaakt" (done, 9 September), "Tussenbeoordeling" (current)
- WHEN the steps block with `display: "bars"` renders
- THEN three bars stand in a row, "27 augustus" appears once, "9 september" under the second, and the third is the current step

#### Scenario: The current step shows its day
- GIVEN the current step "Tussenbeoordeling" on 1 December with the visit's narrative as its description
- WHEN the steps block with `display: "bars"` renders
- THEN "1 december" stands under its bar and the narrative does not
- @e2e exclude covered by tests/site-look/steps-as-bars.spec.mjs 'as bars: the current step with a day shows the day, its story is the next-step card' (node)

### Requirement: The documents block groups rows and adds the school's own papers

The documents block MAY declare `groupBy` with a row field; it MUST then render one heading per distinct value, in the order the provider returned them, with that value's rows under it. It MAY declare `extraGroups`, each naming a heading and the register and schema of media whose OpenRegister object permissions are set per group; those MUST render as a group of their own and MUST contain only media OpenRegister's own permission check lets the signed-in person's Nextcloud account read. Portaliq MUST NOT filter the media by an audience rule of its own, and a session that is not a Nextcloud account MUST be shown none of them. A row with `isNew` MUST carry a "Nieuw" badge, and a row with `status` a pill in words.

#### Scenario: Fatima's two children and the school's papers
- **GIVEN** learniq returns Vera's reports with group "Groep 7" and Sami's with group "Groep 4", and the school's paper schema holds the school guide, readable for the parents' group
- **WHEN** Fatima opens Rapporten en documenten
- **THEN** she reads the headings "Groep 7", "Groep 4" and "Van school", the guide under "Van school"
- @e2e exclude covered by tests/site-documents-groups.spec.mjs 'rows group under a heading per value, in the provider order' and 'a media group renders its heading and media, and an empty one is left out' (node)

#### Scenario: A paper for another group
- **GIVEN** a letter in the school's paper schema whose object permissions admit the groep 5 parents' group only
- **WHEN** Fatima (groep 7 and groep 4) opens the page
- **THEN** the letter is not shown

### Requirement: The documents block may offer a note, a bundle download and an upload

The documents block MAY declare `note` (authored text, shown under the list), `bulkDownload` (a label, shown as one button above the list when the collection's `documents` declares a `bundle` method; portaliq streams the first entry that method answers) and `upload` (a create action of the contributing app with a file field). The bundle and the upload MUST go through the contributing app's declared endpoints and the signed-in person's own scope.

#### Scenario: All valid certificates
- **GIVEN** the employer's documents block declares a bundle download "Alle geldige certificaten downloaden"
- **WHEN** Linda presses it
- **THEN** one file is downloaded from learniq's bundle endpoint for her organisation
- @e2e exclude covered by tests/site-documents-groups.spec.mjs 'the bundle button shows its words and saves through the api' (node)

### Requirement: The overview shows running cases and the newest messages (REQ-RSP-014)

When no contribution marks its own home page, the resident's overview SHALL show, below what they still have to do, their running cases from every cases collection and their newest messages.

#### Scenario: A resident with cases and messages
- **GIVEN** a resident with one open task, two running cases and three messages
- **WHEN** they sign in
- **THEN** the overview shows the task first, then the two running cases, then the newest messages
@e2e tests/e2e/site-mijn-omgeving-live.spec.ts (node: tests/mijn-home.spec.mjs)

### Requirement: A case on Mijn zaken opens on its own address

A case card on Mijn zaken SHALL link to the case itself: the address is the case's own route on the page that shows it (`/mijn/<app>/<page>/<id>`), on a record page and on a page that lists the case's collection alike. Opening that address, by a click, a reload or a shared link, SHALL open that case on that page, not the list. A record link in a message or a task SHALL carry the record's route the same way.

#### Scenario: A resident reloads an open case
- GIVEN Sanne opened "Dakkapel Lindelaan 14" from Mijn zaken
- WHEN she reloads the page, or sends the address to herself and opens it after signing in
- THEN the address ends in the case's id and the case opens again, not the list of cases
- @e2e exclude covered by tests/case-opens-on-its-route.spec.mjs 'opened from its route, the page chooses that case in the list it shows' (node)

### Requirement: The header menu bar may run edge to edge
A portal with the designed header SHALL read the optional tokens `--nldesign-website-nav-padding-inline`,
`--nldesign-website-nav-bar-bleed` and `--nldesign-website-nav-bar-min-width`. A token that is not set
SHALL leave the menu as it was.

#### Scenario: Mijn KVK draws one menu bar the width of the screen
- GIVEN the kvk token set with item room 16px, bleed `max(0px, calc((100vw - 1212px) / 2))` and min width
  `calc(100% + 2 * bleed)`
- WHEN Fenna opens the overview at `/mijn` on a 1440 px screen
- THEN the menu bar runs from x 0 to x 1440, "Overzicht" starts at x 114 and the items stand 32 px apart

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the three tokens
- WHEN a resident opens a page of the portal
- THEN the menu is as wide as its items, with 14 px room on each side of an item, as before
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'a theme without the menu bar tokens keeps the menu as wide as its items, 14px room per item' (node)

### Requirement: A header menu item may take a fixed box, a gap and a shadow mark
A portal with the designed header SHALL read the optional tokens `--nldesign-website-nav-gap`,
`--nldesign-website-nav-item-height`, `--nldesign-website-nav-item-display`,
`--nldesign-website-nav-current-bar-size` and `--nldesign-website-nav-current-shadow`. A token that is not
set SHALL leave the menu as it was.

#### Scenario: Mijn KVK draws its menu items as the board does
- GIVEN the kvk token set with gap 4px, item height 52px, display flex, bar 0px and shadow
  `inset 0 -4px 0 #aa418c`
- WHEN Fenna opens the overview at `/mijn` on a 1440 px screen
- THEN each menu item is 52 px high with its label centred, the items stand 4 px apart and "Overzicht"
  is marked by a 4 px purple inset shadow and no separate bar

#### Scenario: A theme without the menu item tokens is unchanged
- GIVEN a theme that sets none of the five tokens
- WHEN a resident opens a page of the portal
- THEN the menu items keep their padding, gap and 4 px bar, and a set with the in-line bar keeps it
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'a theme without the menu item tokens keeps the items, their gap and the 4px bar' (node)

### Requirement: The overview's closing row may take the website's title sizes and spacing
The own area's closing row SHALL read the optional tokens
`--nldesign-website-account-check-title-font-size`, `--nldesign-website-account-check-title-line-height`,
`--nldesign-website-account-aside-title-font-size`, `--nldesign-website-account-aside-title-line-height`,
`--nldesign-website-account-aside-gap`, `--nldesign-website-account-check-intro-gap` and
`--nldesign-website-account-aside-tint-border-width`. A token that is not set SHALL leave the row as it was.

#### Scenario: Mijn KVK draws its closing row after the board
- GIVEN the kvk token set with check title 22px/26.4px, side titles 20px/24px, side gap 10px, intro gap
  16px and tint edge 1px
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN "Klopt je inschrijving nog?" is 22/26.4, "Je organisatie", "Zo herken je KVK" and "Hulp nodig?"
  are 20/24, and "Zo herken je KVK" has a 1px edge in its tint

#### Scenario: A theme without the closing row tokens is unchanged
- GIVEN a theme that sets none of the tokens
- WHEN a resident opens `/mijn`
- THEN the closing row's titles, spacing and tinted blocks are as before
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'a theme without the closing row tokens keeps its titles, spacing and tinted blocks' (node)

### Requirement: The own area may take the website's tile face, greeting line box and top spacing
The own area SHALL read the optional tokens `--nldesign-website-quick-tile-label-font-family`,
`--nldesign-website-account-greeting-line-height` and
`--nldesign-website-account-content-padding-block-start`. A token that is not set SHALL leave the own
area as it was.

#### Scenario: Mijn KVK draws its overview type after the board
- GIVEN the kvk token set with tile face Ciutadella, tile line height 24px, greeting line height 43.2px
  and content top padding 24px
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN each tile title is Ciutadella 20/24, "Goedemorgen" has a 43.2 px line box and the date line
  starts 48 px under the header

#### Scenario: A theme without the own area face tokens is unchanged
- GIVEN a theme that sets none of the three tokens
- WHEN a resident opens `/mijn`
- THEN the tiles, the greeting and the column's top edge are as before
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'a theme without the own area face tokens keeps the tiles, the greeting and the top edge' (node)

### Requirement: The own area may take the website's content inset and button measures
The own area SHALL read the optional tokens `--nldesign-website-account-content-inset`,
`--nldesign-website-account-button-color`, `--nldesign-website-account-button-radius`,
`--nldesign-website-account-button-min-height` and `--nldesign-website-account-button-padding-inline`.
A token that is not set SHALL leave the own area as it was.

#### Scenario: Mijn KVK draws its content and buttons after the board
- GIVEN the kvk token set with an inset of 24px, button colour #aa418c, radius 0, min height 48px
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN the greeting starts 24 px inside the header container, "Wijziging doorgeven" is a square
  #aa418c button 48 px high and "Uittreksel bestellen" is outlined in #aa418c

#### Scenario: A theme without the own area inset tokens is unchanged
- GIVEN a theme that sets none of the five tokens
- WHEN a resident opens `/mijn`
- THEN the content edge and the buttons are as before
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'a theme without the own area inset tokens keeps the content edge and the buttons' (node)

### Requirement: An own-area button link takes the own-area button measures
A Utrecht button link (`utrecht-button-link--primary-action` or `--secondary-action`) inside the
own area SHALL read the same optional tokens as an own-area button: `--nldesign-website-account-button-color`,
`-radius`, `-min-height`, `-padding-inline`, `-padding-block`, and under
`--nldesign-website-account-button-plain: on` its `-border-width` and `-font-weight`.
A token that is not set SHALL leave the button link as `@utrecht/button-link-css` draws it.

#### Scenario: "Naar de zaak" in Mijn KVK is drawn like the other own-area buttons
- GIVEN the kvk token set (button colour #aa418c, radius 0, min height 48px, inline padding 24px, plain face on)
- WHEN Fenna opens "Bevestiging van je inschrijving" in Berichten
- THEN "Naar de zaak" is outlined 2px in #aa418c, square, weight 500, 24px inline padding

#### Scenario: A theme without the own area button tokens is unchanged
- GIVEN a theme that sets none of the own-area button tokens
- WHEN a resident opens a message with "Ga naar je zaak"
- THEN the button link is drawn as before
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'a theme without the own area button tokens leaves a button link as before' (node)

### Requirement: On the account ground a one-block header stands on that ground
When the theme sets both `--nldesign-website-header-one-ground: on` and
`--nldesign-website-account-ground: on`, a signed-in page SHALL paint the account ground colour
on the site element, so the header is a block on the ground. The sign-in page and themes without
both opt-ins SHALL be unchanged.

#### Scenario: Mijn KVK's header is a white block on the grey page
- GIVEN the kvk set (both opt-ins on, ground #efefef)
- WHEN Fenna opens `/mijn` signed in
- THEN the site element is #efefef and the header a white block on it

#### Scenario: a set with only the account ground is unchanged
- GIVEN a set with `--nldesign-website-account-ground: on` only
- WHEN a resident opens `/mijn`
- THEN the site element keeps its background and only the main is grey
- @e2e exclude covered by tests/own-area-token-fallbacks.spec.mjs 'only both opt-ins paint the site element with the account ground' (node)

### Requirement: An own record may name its people, each with a role and one action

The `nlOwnPeople` widget SHALL draw the people a list field (`field`, `portalTeam` by default) of
the visitor's own record names, read through the shell's subject-scoped collection read: per
person the initials, the name, the role and one action, with an optional line under the list
(`note`) under a heading (`label`); the overview keeps widget props plain, so both are one text each,
and both go through the page translator, so the portal's own words (`texts`) give them another
language. While the record names nobody the widget SHALL keep its heading and line and show the
calm sentence `empty` in place of the list. An action SHALL
show only with its words and an address that is a portal path, an http(s) address or a mailto:
or tel: link. Board conduction/PtHome "Je team bij Conduction" places it in the overview aside
over pipelinq's `clientOrganisation.portalTeam`.

#### Scenario: the client reads its team at Conduction
- GIVEN a contact of Gemeente Zuiddrecht whose client record names Noor de Vries (Je consultant, "Plan een gesprek" to `/aanvragen`)
- WHEN they open `/mijn` on mijn-conduction
- THEN the aside shows "Je team bij Conduction" with NV, Noor de Vries, Je consultant and the link "Plan een gesprek"
- @e2e exclude covered by tests/own-people.spec.mjs 'mijn-conduction places the team in the overview aside' (node)

#### Scenario: an unsafe action address is dropped
- GIVEN a team entry whose `actionHref` is `javascript:alert(1)`
- WHEN the widget draws it
- THEN the person shows without an action
- @e2e exclude covered by tests/own-people.spec.mjs 'an action shows only with its words and a safe address' (node)

#### Scenario: a record that names nobody yet keeps its card
- GIVEN a signed-in contact whose client record has no `portalTeam` entries yet
- WHEN they open `/mijn` on mijn-conduction
- THEN the aside still shows the heading "Je team bij Conduction", the calm sentence the placement gives in `empty` and the `note` line, never a blank card
- @e2e exclude covered by tests/own-people.spec.mjs 'the card keeps its heading and line, with a calm sentence, while the record names nobody' (node)

#### Scenario: the team card reads in the page language
- GIVEN the portal's own words (`texts.en`) carry English for the heading, the line and the empty sentence
- WHEN the client reads `/mijn` in English
- THEN the card says "Your team at Conduction" and the English line
- @e2e exclude covered by tests/own-people.spec.mjs 'the heading, the line and the empty sentence go through the page translator' (node)

### Requirement: The people block may take the portal's own marks and sizes

The `nlOwnPeople` widget SHALL read the size, weight and letter spacing of its
heading, the block size of the initials mark, the colours of the first person's
mark, the sizes of name, role and action, and a rule and a small mark before
the line under the list from the portal's `--nldesign-website-own-people-*`
tokens. Without those tokens it SHALL look as it did: the theme's level-2
heading, a square or round mark in one colour for every person, and a plain
muted line. Board conduction/PtHome "Je team bij Conduction" sets them.

#### Scenario: the client sees their team as the board draws it

- **GIVEN** a contact of a Conduction client whose organisation names Noor de Vries, Fenna Smit and Conduction support in `portalTeam`
- **WHEN** they open `/mijn` on mijn-conduction
- **THEN** the aside card heads "Je team bij Conduction" at 16px bold, NV stands in a cobalt hexagon and FS and CS in light ones, and the service hours sit under a rule after a small green hexagon
- @e2e exclude covered by tests/own-people.spec.mjs 'mijn-conduction draws its team as board conduction/PtHome draws it' (node)

#### Scenario: another portal keeps the plain block

- **GIVEN** a portal that sets none of the new tokens
- **WHEN** a visitor opens its people block
- **THEN** the heading, the marks and the line look as before
- @e2e exclude covered by tests/own-people.spec.mjs 'without the portal tokens the people block keeps its plain look' (node)

### Requirement: The people block may draw its first person as one line

The `nlOwnPeople` widget MAY take `display: "line"`. It SHALL then draw only
the first person the list field names, as the sentence `sentence` with `{name}`
and `{role}` filled from that person, beside the person's initials, with the
`note` under it. The sentence SHALL go through the page translator, so the
portal's own words give it another language; without a sentence the line SHALL
be the name alone. The heading SHALL stay in the page for screen readers only.
The initials mark SHALL take its shape, size and colours from the portal's
`--nldesign-website-own-people-initials-*` tokens and stay round without them.
Board commonground/PtStart "Je aanspreekpunt" places it in the overview aside.

#### Scenario: the municipality reads its contact in one line

- **GIVEN** a contact of Gemeente Noorderwaard whose client record names Joris Bakker in `portalTeam`
- **WHEN** they open `/mijn` on mijn-commonground
- **THEN** the aside shows JB in a diamond and "Joris Bakker is je aanspreekpunt" with the service hours under it
- @e2e exclude covered by tests/own-people.spec.mjs 'the line display draws the first person in the authored sentence' (node)

#### Scenario: the line reads in English

- **GIVEN** the portal's words (`texts.en`) give "{name} is je aanspreekpunt" as "{name} is your contact"
- **WHEN** the page is in English
- **THEN** the line reads "Joris Bakker is your contact"
- @e2e exclude covered by tests/own-people.spec.mjs 'the line display draws the first person in the authored sentence' (node)

### Requirement: A portal may declare its own overview

A portal's site definition MAY declare `overview`: an ordered list of blocks, each naming the app
and the collection it reads. When it is present, `/mijn` MUST render those blocks, in that order,
instead of the overview composed from contributed home pages. When it is absent, `/mijn` MUST stay
as it is. A block whose app does not contribute to the portal MUST NOT show, unless the block wrote
its own empty sentence (`empty` or `empties`): then it MUST show as its card with its heading and
that sentence in the page language, so the overview keeps the board's frame before there is data.

#### Scenario: The client portal opens on its declared overview

- **GIVEN** the portal mijn-conduction declares an overview with a greeting band, figures and the
  tickets of pipelinq's `clientRequests`
- **WHEN** Fatima signs in and opens `/mijn`
- **THEN** she sees the greeting band, the figures and her organisation's open tickets
- **AND** she does not see the generic "Wat je nog moet doen" section

#### Scenario: A block of an app that does not contribute stays out

- **GIVEN** the declared overview names shillinq's `salesInvoices`
- **AND** shillinq does not contribute to the portal
- **WHEN** the overview renders
- **THEN** that block does not show and the others do
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a declared overview keeps its order and drops an app that does not contribute' (node)

#### Scenario: A block that wrote its empty sentence keeps its card

- **GIVEN** the declared overview names stackiq's `clientEnvironments` under "Je omgeving" with the
  empty sentence "Je omgeving staat hier zodra we die voor je hebben ingericht."
- **AND** stackiq does not contribute to the portal yet
- **WHEN** the overview renders
- **THEN** the "Je omgeving" card shows with that sentence, not a bare "Geen items."

### Requirement: A declared overview may place blocks in a side column

A block of the declared overview MAY name its `place`: `top`, `main` or `aside`. A block without a
place MUST stand in `top` when it is the greeting or the figures, and in `main` otherwise. When at
least one block stands in `aside`, the overview MUST draw the `top` blocks across the page, then the
`main` blocks in a main column of two thirds beside the `aside` blocks in a side column of one third,
each in the portal's order; below 48em the side column MUST stand under the main column. Such an
overview draws its own side column, so its blocks MUST NOT also draw the portal's `blockNotes` meant
for the app pages' side columns. When no block stands in `aside`, the overview MUST stay one flow in
the portal's order, as before.

#### Scenario: The client overview draws the board's side column

- **GIVEN** the portal mijn-conduction places "Je omgeving" and "Open tickets" in `main` and
  "Volgende stap" and "Berichten" in `aside` (board conduction/PtHome)
- **WHEN** Fatima opens `/mijn` at 1440 px
- **THEN** the greeting band and the figures stand across the page
- **AND** "Je omgeving" and "Open tickets" stand in the main column beside "Volgende stap" and "Berichten"
- **AND** the notes "Toegangsgegevens" and "Back-ups" of the environment page do not show on the overview

#### Scenario: An overview without a side block stays one flow

- **GIVEN** the portal mijn-commonground places no block in `aside`
- **WHEN** the overview renders
- **THEN** its blocks stand one under the other in the portal's order
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a declared overview without an aside block stays one flow in its order' (node)

### Requirement: A figures block shows key figures and a calm empty value

The `figures` block MUST show each figure with its label and value. A figure's value MUST come from
the collection it names: a count of its rows, a count of the rows that match a filter, or one field
of its first row, a byte count written as kB, MB, GB or TB when the source says `format: bytes`.
A figure without a source, or whose source cannot be read, MUST show the portal's
empty value for it and MUST NOT show an error or a zero. While a figure shows its empty value it MUST
show its own `emptyNote` under it, or no note, never the note written for a value. A figure MAY name a
`state` (board conduction/PtHome: "Gepland"); it MUST be shown beside the label only while the
figure shows a real value, never beside its empty value. A figure MAY name a `noteFrom` (board
conduction/PtHome: "Nextcloud 32, 20:00 tot 22:00"): a note filled from the row its value comes from
(the soonest row of a `soonest` figure, the first row of a field figure), where `{field}` is that
field, `{field:time}` its time of day and `{field:day}` its day. It MUST stand under the value
instead of the plain note only when every placeholder has a value; otherwise the plain note stands.

#### Scenario: A figure without a source

- **GIVEN** the figure "Uptime" names no collection and the empty value "Nog niet gemeten"
- **WHEN** the overview renders
- **THEN** the figure shows "Nog niet gemeten"
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a figure without a source shows the empty value' (node)

#### Scenario: An empty figure does not repeat itself

- **GIVEN** the figure "Facturen" has the empty value "Geen open facturen", the note "open facturen" and no `emptyNote`
- **AND** its source cannot be read
- **WHEN** the overview renders
- **THEN** the figure shows "Geen open facturen" with no note under it
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'an empty figure shows its own note or none, never the note of a value' (node)

#### Scenario: A state only over a real value

- **GIVEN** the figure "Volgende update" with the state "Gepland" and the empty value "Nog niet gepland"
- **WHEN** no maintenance is planned
- **THEN** the figure shows "Nog niet gepland" without a state
- **AND** once a maintenance window is planned, it shows its date with "Gepland" beside the label
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a state chip stands only beside a real value, in the page language' (node)

#### Scenario: The next update names its window

- **GIVEN** the figure "Volgende update" with the note "van je omgeving" and the `noteFrom` "{title}, {startsAt:time} tot {endsAt:time}"
- **AND** the soonest planned window is "Release 2026.12" on 18 December from 20:00 to 22:00
- **WHEN** the overview renders
- **THEN** the figure shows "18 dec" with "Release 2026.12, 20:00 tot 22:00" under it
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a figure note may be filled from the row its value comes from, never half' (node)
- **AND** a planned window without an end shows "van je omgeving" instead

#### Scenario: A figure adds up the open invoices

- **GIVEN** the figure "Facturen" sums `netAmount` over the rows of `salesInvoices` whose
  `lifecycleState` is issued, overdue or disputed, with the prefix "€ " (board conduction/PtHome)
- **AND** the organisation has one issued invoice of 4840 and older ones that are paid
- **WHEN** the overview renders in Dutch
- **THEN** the figure shows "€ 4.840"
- **AND** with no open invoice it shows its empty value "Geen open facturen", never "€ 0"

@e2e exclude value folding is a plain function, covered by the node test tests/mijn-figures.spec.mjs ('a sum figure adds up ...') and PHPUnit PortalOverviewTest; a browser run needs shillinq invoices seeded (workspace-demo)

#### Scenario: A figure counts open tickets

- **GIVEN** the figure "Tickets" counts the rows of `clientRequests` whose status is open
- **AND** three of the organisation's tickets are open
- **WHEN** the overview renders
- **THEN** the figure shows 3
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a figure counts the rows that match its filter' (node)

#### Scenario: A figure counts the apps of the environment

- **GIVEN** the figure "Apps" reads the field `apps` of the first row of `clientEnvironments`
- **AND** the organisation's environment lists twelve apps
- **WHEN** the overview renders
- **THEN** the figure shows 12
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a list field of the first row reads as how many entries it holds' (node)

#### Scenario: A figure writes a byte count as storage

- **GIVEN** the figure "Opslag" reads the field `storageUsedBytes` of the first row of `clientEnvironments` with `format: bytes`
- **AND** the organisation's environment uses 1840000000000 bytes
- **WHEN** the overview renders in Dutch
- **THEN** the figure shows "1,84 TB"
- @e2e exclude covered by tests/mijn-figures.spec.mjs 'a field with format bytes reads as kB, MB, GB or TB in the page language' (node)

### Requirement: A detail block on the overview opens on one record

A `detail` block on the declared overview MUST show one record of its collection as a card: the first
row whose `opensRow.field` holds one of its `opensRow.in` values. It MUST leave the fields named in
`omit` off the card, so the overview draws the few facts its board shows and the record page keeps
the rest. Without a matching row it MUST show nothing rather than an empty table.

#### Scenario: The client's environment as a short card

- **GIVEN** the overview declares a `detail` block over `clientEnvironments` that opens on the row whose status is active and omits the hosting and back-up fields
- **AND** the organisation has one active environment
- **WHEN** the overview renders
- **THEN** "Je omgeving" shows that environment's address, status, package, Nextcloud version and users as labelled facts
- **AND** it shows no table and no column headers

### Requirement: A detail block on the overview may keep only the fields it names

A `detail` block on the declared overview MAY carry `only`, a list of field names. The card MUST
then show only those fields, both among its facts and as tables of lines, and still leave out any
field named in `omit`. An empty or absent `only` MUST show every field, as before.

#### Scenario: Apps on the commonground overview

- **GIVEN** the overview declares a `detail` block over `clientEnvironments` with `only: [apps]`
- **WHEN** the overview renders
- **THEN** the card shows the environment's apps as a table of lines and none of its other 32 fields

### Requirement: A collection block on the overview may draw its rows as tiles

A `collection` block of the declared overview MAY take `display: tiles` with the same `rows` keys a
blockLayout list takes (`titleTemplate`, `subtitleTemplate`, `statusField`, `statusTones`,
`translations`). The overview MUST then draw one tile per row: a status mark in the row's tone,
the title and the line under it, three to a row on a wide screen and one on a narrow screen
(board commonground/PtStart, "Gezondheid van je omgeving"). The status MUST also read in words, so
the colour is never the only signal. Without `rows` the block MUST draw as before.

#### Scenario: The health of the environment shows as tiles

- **GIVEN** mijn-commonground's overview declares stackiq's `clientEnvironmentChecks` with
  `display: tiles` and rows titled by the service, the check's text under it and the state as status
- **WHEN** Sanne opens `/mijn`
- **THEN** she sees one tile per service with its state, not a table with column headers

### Requirement: A collection table on the overview may draw a line under its first cell

A `collection` block of the declared overview drawn as a `table` MAY carry `rows` with
`subtitleTemplate` (and `subtitleTemplates` per stored status), as a blockLayout table does. The
table MUST then draw that line under each row's first cell (board conduction/PtHome "Open tickets":
"T-2026-0871 · OpenCatalogi" under the subject). The projector MUST keep only those two keys for a
table; the other `rows` keys belong to a list or tiles and MUST be dropped. Without a line the
table MUST draw as before.

#### Scenario: Each open ticket names its number and app on the home page

- **GIVEN** mijn-conduction's overview declares pipelinq's `clientRequests` as a table with
  `rows.subtitleTemplate` "{reference} · {category}"
- **WHEN** Fatima opens `/mijn`
- **THEN** each row of "Open tickets" shows the ticket number and app under its subject, as on the
  tickets page

### Requirement: A collection block on the overview may keep only the rows it names

A `collection` block of the declared overview MAY carry `where: {field, in}`. The block MUST then
show only the rows whose `field` holds one of the `in` values, before its `limit` applies, so
"Open tickets" lists only open ones (boards conduction/PtHome, commonground/PtStart). A malformed
condition MUST be dropped, and the block then shows every row as before.

#### Scenario: A resolved ticket stays off the overview

- **GIVEN** the overview's "Open tickets" block keeps `status` in new, open, in_progress and
  awaiting_customer
- **AND** the organisation has a resolved ticket
- **WHEN** the client opens `/mijn`
- **THEN** the resolved ticket is not in the block and the open ones are

### Requirement: A collection block on a contributed page may pick its columns

A portal's `blockLayout` entry for a `collection` block MAY carry `columns`, the same list of field
names as an overview block. The page's table MUST then draw only the collection's columns for those
fields, in that order (board conduction/PtTickets: Ticket, Prioriteit, Status, Afspraak and
Behandelaar, no Categorie or Ingediend). The projector MUST keep field names only, each once, at
most twenty; a name the collection has no column for MUST be skipped, and without a name left the
table draws the collection's own columns.

#### Scenario: The tickets page shows the board's columns

- **GIVEN** mijn-conduction lays out pipelinq's `clientRequests` table with `columns` title, priority, status, agreement and handlerName
- **AND** the collection declares Onderwerp, Categorie, Prioriteit, Status, Ingediend and Afspraak
- **WHEN** the client opens the tickets page
- **THEN** the table draws Onderwerp, Prioriteit, Status and Afspraak, in that order
- **AND** Behandelaar joins them once the collection declares a `handlerName` column

### Requirement: A collection block on the overview may pick its columns

A `collection` block of the declared overview MAY carry `columns`, a list of field names. Its table
MUST then draw only the collection's columns for those fields, in that order, so "Open tickets" on
the overview shows Ticket, Status, Afspraak and Behandelaar while the tickets page keeps every
column (board conduction/PtHome). A name the collection has no column for MUST be skipped; when no
name is left, or `columns` is malformed, the table draws the collection's own columns as before.

#### Scenario: The overview shows the board's ticket columns

- **GIVEN** the overview's "Open tickets" block picks `title`, `status` and `agreement`
- **AND** the tickets collection declares Onderwerp, Categorie, Prioriteit, Status, Ingediend and Afspraak
- **WHEN** the client opens `/mijn`
- **THEN** the block's table draws Onderwerp, Status and Afspraak, in that order
- **AND** a tickets page whose layout picks no columns still draws all six

### Requirement: A widget block on the overview mounts a live widget

A `widget` block on the declared overview MUST mount the public live site widget its `widget`
names (`widgetKey`, `nl` and a capital, with its plain `props`), the way a side-column note mounts
one, so a card the board draws with its own layout (board commonground/PtStart "Opslag en
gebruikers": storage and licences as meters) is a placement of a generic widget, not page code. The
widget MUST read through its own subject-scoped read with the signed-in visitor's data. A `widget`
block without a public widget key MUST stay out of the overview, on the server and in the site.

#### Scenario: Storage and users on the client's overview

- **GIVEN** the overview declares a `widget` block with `widgetKey` nlOwnUsage over stackiq `clientEnvironments`
- **AND** the organisation's environment has storage and users in use
- **WHEN** the client opens `/mijn`
- **THEN** "Opslag en gebruikers" shows a line for storage and a line for users with what is in use

#### Scenario: A widget block that names no public widget

- **GIVEN** the overview declares a `widget` block whose key is missing or names an editor-only `mijn` block
- **WHEN** the portal's overview is projected
- **THEN** the block is left out
- @e2e exclude covered by PortalOverviewTest::testAWidgetBlockKeepsAPublicWidgetAndItsPlainProps (phpunit)

### Requirement: A collection table on the overview may head a column itself

A `collection` block of the declared overview MAY list a column in `columns` as an object
`{field, label, labels}` beside plain field names. The server MUST keep such a column under the
same rules as a table block's own column (a plain field name, each field once, at most twenty) and
drop one without a plain field name. The site MUST draw the collection's column for that field with
the block's heading laid over it, read in the page language: `labels[<lang>]` when it is set, else
`label`. Plain names keep picking the collection's columns as before.

#### Scenario: The overview's Open tickets heads its first column Ticket

- **GIVEN** mijn-conduction's "Open tickets" block lists `{field: "title", label: "Ticket", labels: {en: "Ticket"}}`, `status`, `agreement` and `handlerName`
- **AND** the tickets collection heads `title` "Onderwerp"
- **WHEN** the client opens `/mijn` in Dutch or in English
- **THEN** the table's first column reads "Ticket", followed by the collection's Status, Afspraak and Behandelaar columns
- @e2e exclude covered by tests/table-own-columns.spec.mjs 'an own column on the overview reads its heading in the page language' (node): the overview's own column reads its heading in Dutch and in English over the collection's column.

#### Scenario: A column without a plain field name is dropped

- **GIVEN** an overview collection block whose `columns` holds `{field: "bad name"}` and `{label: "no field"}` beside `title`
- **WHEN** the overview is projected for the site
- **THEN** only `title` is kept
- @e2e exclude covered by tests/Unit/Service/Cms/PortalOverviewTest.php testACollectionBlockHeadsAColumnItself (PHPUnit)

### Requirement: The overview inbox may list its messages by sender

A declared overview `inbox` block MAY take `display: "senders"`. It SHALL then
draw each message as one link to it: the sender's initials in a mark, the
sender and the day the message came in, the subject, and the first line of the
text without markup. An unread message SHALL read in bold and say "Nieuw" to
screen readers; "Alle berichten" SHALL stand beside the heading. The mark's
shape, size and colours SHALL come from the portal's
`--nldesign-website-inbox-sender-*` tokens, a round mark in the primary colour
(pale once read) without them. Any other display than `list` or `senders` SHALL
be dropped from an inbox block. Board conduction/PtHome "Berichten" places it in
the overview aside.

#### Scenario: the client reads who wrote what on the overview

- GIVEN a contact of a Conduction client with an unread message from Noor de Vries today and a read one from Fenna Smit on 9 December
- WHEN they open `/mijn` on mijn-conduction
- THEN "Berichten" lists NV in a cobalt hexagon with "Noor de Vries", "Vandaag", the subject in bold and the first line of the text, then FS in a light hexagon with the subject in regular weight, and "Alle berichten" beside the heading
- @e2e exclude covered by tests/home-inbox-senders.spec.mjs 'display senders draws a row per message by its sender, unread first in weight' (node)

#### Scenario: an unknown display is dropped

- GIVEN a portal overview with an inbox block whose display is `cards`
- WHEN the portal is saved
- THEN the block keeps no display and draws its action rows
- @e2e exclude covered by tests/Unit/Service/Cms/PortalOverviewTest.php testInboxKeepsAKnownDisplay (PHPUnit)

### Requirement: An overview collection may link to its page beside its heading

A declared overview `collection` block MAY carry `headLink`: `label`, the `page`
id it opens and, for another app's page, `app`. The portal SHALL keep it only
when the label is set (at most 80 characters) and page and app are plain ids.
A table SHALL then draw the label, in the page language, as a link beside its
heading, and only when the visitor is offered that page; a plain click SHALL
stay in the site. Board conduction/PtHome draws "Alle tickets" beside "Open
tickets".

#### Scenario: the client opens all tickets from the overview

- GIVEN mijn-conduction's overview "Open tickets" with `headLink` "Alle tickets" to `organisationRequests`
- WHEN a contact who is offered the tickets page opens `/mijn`
- THEN "Alle tickets" stands beside "Open tickets" and opens the tickets page
- @e2e exclude covered by tests/home-inbox-senders.spec.mjs 'a table links to its page beside its heading only when the visitor is offered it' (node)

#### Scenario: a malformed head link is dropped

- GIVEN an overview collection block whose `headLink` page is `../evil` or whose label is empty
- WHEN the portal is saved
- THEN the block keeps no head link
- @e2e exclude covered by tests/Unit/Service/Cms/PortalOverviewTest.php testCollectionKeepsAWellFormedHeadLink (PHPUnit)

### Requirement: A figure may be measured against a second source

A key figure MAY declare `against`, a second source with an `app`, a
`collection` and a `field` (and optionally `aggregate`, `format` and `where`),
read like a field figure. Once both the figure's number and the other value
are known, the portal SHALL fill `{against}` in the figure's `noteFrom` with
the other value in its own format and `{left}` with what remains of it, never
below zero. A state rule with `share: true` SHALL hold its `from` and `below`
against the figure's number as a percentage of the other value. While the
other value is unknown, unreadable or zero, the plain `note` SHALL stand and
no share rule SHALL hold. Each collection SHALL be read once per block.

#### Scenario: Storage measured against the contracted storage

- **GIVEN** a storage figure of 1,84 TB measured against a subscription of 2 TB, with the note "van {against}" and the share rule `from 90: Bijna vol (warn)`
- **WHEN** the block shows it
- **THEN** its note reads "van 2 TB" and its chip reads "Bijna vol" in the warning tone
- @e2e exclude covered by tests/figure-measured-against.spec.mjs 'a share rule holds the figure as a percentage of the other value' (node)

#### Scenario: Seats left

- **GIVEN** a users figure of 412 measured against 420 seats, with the note "{left} licenties vrij"
- **WHEN** the block shows it
- **THEN** its note reads "8 licenties vrij"
- @e2e exclude covered by tests/figure-measured-against.spec.mjs '{left} is what remains, never below zero' (node)

#### Scenario: The other source is unknown

- **GIVEN** the same storage figure while the subscription cannot be read
- **WHEN** the block shows it
- **THEN** its note is its plain note and no share rule holds
- @e2e exclude covered by tests/figure-measured-against.spec.mjs 'while the other source is unknown the plain note stands and no share rule holds' (node)

### Requirement: A greeting says a status line from the client's rows

A greeting block MAY declare `statusLine`: at most three sentences, each a list of at most four clauses. A clause names a `source` as a key figure does (with `where`), MAY name `inMonth`, a date field that keeps only the rows whose date falls in the current month, and lists `when` rules in the shape of a figure's `stateRules` (figure-state-from-value): a `state`, per language in `states`, said while the clause's number is `from` or more and `below` the other bound; `{count}` in the state is that number. The server MUST drop a clause without a source or a rule with a state and a sentence without a clause. The site MUST read each source once, MUST say each clause as the text of its first rule that holds and MUST say nothing for a clause whose rows are unknown, could not be read or match no rule. It MUST join a sentence's clauses as a list, capitalise and close it (Dutch writes a leading "één" as "Eén"), and MUST show the sentences after the portal's own line under the greeting.

#### Scenario: Fatima's environment runs and two things wait on her
- GIVEN mijn-conduction's greeting declares the environment, tickets and invoices clauses
- WHEN the mean uptime is 99,96%, one open ticket waits on the client and one issued invoice falls due this month
- THEN the line under the greeting reads "Je omgeving draait. Eén ticket wacht op je antwoord en één factuur vervalt deze maand."
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

#### Scenario: A source that cannot be read says nothing
- GIVEN the availability collection cannot be read and two tickets wait on the client
- WHEN the overview opens
- THEN the line reads "2 tickets wachten op je antwoord."
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

### Requirement: An empty figure keeps its label visible

In a figures block with `stateFirst: true`, a figure SHALL hide its label visually only when it shows a state chip. A figure without a state chip, such as a figure that shows its empty value, SHALL show its label visibly before its value, so the card says which figure it is.

#### Scenario: An empty figure shows its label in a stateFirst block
@e2e exclude covered by tests/figure-state-first.spec.mjs 'an empty figure is not marked stated, so its label stays visible' (node)
- GIVEN mijn-commonground's figures block sets `stateFirst`
- AND the Gebruikers figure's source cannot be read
- WHEN the overview shows it
- THEN the card shows the label "Gebruikers" above "Nog niet bekend"

#### Scenario: A figure with a state still opens with its chip
@e2e exclude covered by tests/figure-state-first.spec.mjs 'a figure with a state chip is marked stated, so only its label hides' (node)
- GIVEN mijn-commonground's figures block sets `stateFirst`
- AND the Gebruikers figure reads 412 users
- WHEN the overview shows it
- THEN the card opens with the chip "412 actief"
- AND the label "Gebruikers" is hidden visually but read by a screen reader

### Requirement: A figure may show its share of what it is measured against

A key figure with an `against` source MAY set `shareAsValue: true`. The figure SHALL then show its number as a whole percentage of the other value, written in the page language, in place of its own value. While the other value is unknown or zero, the figure SHALL keep its own value. Without an `against` source the option SHALL be ignored.

#### Scenario: Storage reads as a share of the contracted storage

- GIVEN the Opslag figure reads 1.84 TB in use, is measured against 2 TB contracted and sets `shareAsValue`
- WHEN the overview shows it
- THEN its value reads "92%"
- AND its note reads "van 2 TB opslag in gebruik"
- AND its chip reads "Bijna vol"

#### Scenario: The other value is not known yet

- GIVEN the same figure while the contracted storage cannot be read
- WHEN the overview shows it
- THEN its value reads "1,84 TB" and its plain note stands

#### Scenario: The option needs an against source

- GIVEN a figure that sets `shareAsValue` without an `against` source
- WHEN the portal's overview is stored
- THEN the option is left out
- @e2e exclude covered by PortalFigureAgainstTest::testShareAsValueWithoutAnAgainstSourceIsLeftOut (phpunit)

### Requirement: A figures block may open each figure with its state

A figures overview block MAY set `stateFirst: true`. Each figure SHALL then show its state chip first, on its own line, followed by its value and its note. The figure's label SHALL stay in the markup before its value, so assistive technology reads it, and SHALL be hidden visually only. Without the option the block SHALL draw as before. Any value other than `true`, or the option on another block type, SHALL be left out when the overview is stored.

#### Scenario: The users figure reads as on the board

- GIVEN mijn-commonground's figures block sets `stateFirst` and the Gebruikers figure reads 412 users
- WHEN the overview shows it
- THEN the card opens with the chip "412 actief", then "412", then its note
- AND the label "Gebruikers" is not visible but is read first by a screen reader

#### Scenario: A block without the option keeps the label beside the chip

- GIVEN a figures block without `stateFirst`
- WHEN the overview shows it
- THEN each figure shows its label with the chip beside it, as before

#### Scenario: The option is kept only as true on a figures block

- GIVEN a figures block that sets `stateFirst` to "yes", and a greeting block that sets it to true
- WHEN the portal's overview is stored
- THEN neither block keeps the option
- @e2e exclude covered by PortalOverviewTest::testAFiguresBlockKeepsStateFirstOnlyAsTrue (phpunit)

### Requirement: A figure's state may follow its value

A key figure MAY declare `stateRules`, an ordered list of at most four rules,
each with a `state` (per language in `states`), an optional inclusive lower
bound `from`, an optional exclusive upper bound `below` and an optional `tone`
of `ok`, `info`, `warn` or `bad`. While the figure has a real value the portal
SHALL show as its state the first rule whose bounds hold the figure's number,
with `{value}` replaced by the shown value and the chip coloured by the rule's
tone. Without a matching rule the portal SHALL show the figure's fixed `state`.
An empty figure SHALL show no state. A rule without a state SHALL be ignored.

#### Scenario: Storage nearly full

- **GIVEN** a figure with rules `from 90: Bijna vol (warn)` and `below 90: Ruim genoeg (ok)`
- **WHEN** its value is 92%
- **THEN** its chip reads "Bijna vol" in the warning tone

#### Scenario: The count in the state

- **GIVEN** a users figure with the rule `from 1: {value} actief (ok)`
- **WHEN** it counts 412 users
- **THEN** its chip reads "412 actief"
- @e2e exclude covered by tests/figure-state-from-value.spec.mjs, '{value} is filled with the shown value' (node)

#### Scenario: No value, no state

- **GIVEN** the same storage figure
- **WHEN** its source holds no number
- **THEN** it shows its calm empty value and no chip

### Requirement: A greeting may say a state after the name

A greeting overview block MAY declare `headingState`: one clause in the shape of a status-line clause, with a `source`, an optional `inMonth` date field and `when` rules in the shape of a figure's `stateRules`. The greeting SHALL say the state of the first rule that holds for the clause's number after the greeting, behind a comma. While the rows are unknown, cannot be read or match no rule, the greeting SHALL stand alone. A `headingState` without a readable source or without a rule SHALL be left out when the overview is stored.

#### Scenario: The greeting says that everything works

- GIVEN mijn-commonground's greeting declares a heading state from the mean availability of the client's environments, "alles werkt" from 99.5
- AND the client's environments are available 99.9% of the time
- WHEN Sanne opens the overview in the morning
- THEN the heading reads "Goedemorgen Sanne, alles werkt"

#### Scenario: A state that cannot be read says nothing

- GIVEN a greeting with a heading state whose collection could not be read
- WHEN the overview shows it
- THEN the heading reads "Goedemorgen Sanne"

#### Scenario: A heading state without a rule is left out

- GIVEN a greeting block whose `headingState` has a source but no `when` rules
- WHEN the portal's overview is stored
- THEN the block keeps no `headingState`
- @e2e exclude covered by PortalOverviewStatusLineTest::testAHeadingStateWithoutARuleIsLeftOut (phpunit)

### Requirement: A heading state may stay silent while its collection is empty

A heading state or status-line clause MAY declare `silentWhenEmpty: true`. Such a clause SHALL say nothing while its collection holds no rows at all, counted before `where` and `inMonth` keep any, so a count of failed checks does not read as "everything works" for an environment that has no checks. Any other value of `silentWhenEmpty` SHALL be left out when the overview is stored.

#### Scenario: An environment without checks does not say that everything works

- GIVEN mijn-commonground's greeting declares a heading state counting the checks in state failed or warning, "alles werkt" below 1, with `silentWhenEmpty`
- AND the client's environment has no service checks yet
- WHEN Sanne opens the overview in the morning
- THEN the heading reads "Goedemorgen Sanne"

#### Scenario: Every check passed

- GIVEN the same greeting
- AND every service check of the environment passed
- WHEN Sanne opens the overview in the morning
- THEN the heading reads "Goedemorgen Sanne, alles werkt"

### Requirement: A greeting line may say facts from the client's rows

A portal MAY declare `greetingLineFacts`: per placeholder name a `source` in the shape of a key figure's, the `field` of the first row to say and an optional `format` (`time`). The greeting line SHALL fill each such placeholder with that field of the first row that has a value. A part of the line between " · " that names a row fact without a value SHALL be left out. A declaration without a source, without a field or with a name that is no placeholder name SHALL be left out.

#### Scenario: The line names the host, the package and the last check

- GIVEN mijn-commonground's line "DAWO van {organisationName} · {host} · pakket {package} · laatste controle {lastCheck} uur" with row facts for host, package and lastCheck
- AND Sanne's environment runs on noorderwaard.commonground.nu, her package is Gemeente and the last check was at 09.12
- WHEN the overview shows the greeting
- THEN the line reads "DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente · laatste controle 09.12 uur"

#### Scenario: A fact without a value leaves only its part out

- GIVEN the same line, and the checks could not be read
- WHEN the overview shows the greeting
- THEN the line reads "DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente"

### Requirement: A figure's note may name counts of its own rows

A figure MAY declare `counts`, at most three entries of `field`, `values` (at most ten) and `as`. Each counts the rows of the figure's source whose `field` holds one of `values`, over all rows of the source. A count without a field, a name or a value MUST be left out. A figure MAY declare `noteCounted` (per language in `noteCounteds`), which names counts as `{as}`. While the figure has a value and every count it names is above zero, the figure MUST show `noteCounted` with the counts filled in. Otherwise it MUST show its plain `note`. A note filled from the row behind the value (`noteFrom`) still wins over both.

#### Scenario: Tickets that wait on the client

- **GIVEN** mijn-commonground's Tickets figure counts open tickets and declares `counts` of status `awaiting_customer` as `waitingCount`, with `noteCounted` "open tickets, {waitingCount} wacht op jou"
- **WHEN** a client with four open tickets, one of them awaiting the client, opens the start page
- **THEN** the figure reads "4" with the note "open tickets, 1 wacht op jou", and in English "open tickets, 1 waiting on you"
- @e2e exclude covered by tests/figure-subset-counts.spec.mjs 'the note names how many open tickets wait on the client' (node)

#### Scenario: Nothing waits on the client

- **GIVEN** the same figure
- **WHEN** no open ticket has status `awaiting_customer`
- **THEN** the figure shows its plain note "open tickets"
- @e2e exclude covered by tests/figure-subset-counts.spec.mjs 'with nothing waiting the plain note stands' (node)

#### Scenario: A count that is not whole

- **GIVEN** a figure whose `counts` holds an entry without values
- **WHEN** the portal is read
- **THEN** that entry is left out, and a `noteCounted` that names it shows the plain note
- @e2e exclude covered by tests/figure-subset-counts.spec.mjs 'a count that is not whole is left out, at most three are kept' (node)

### Requirement: An overview collection may lead its table with its own sentence

A declared overview `collection` block MAY carry `lead`, one lead or a list of at most four in the shape of a collection's lead, and `leads`, the same per two-letter language code. `PortalOverview` MUST keep each only when the collection lead normaliser keeps it, and MUST drop a `leads` entry under any other key. Above the block's table the site MUST show the block's lead for the page language (`leads[lang]`, else `lead`) in place of the collection's own lead, counted over the same rows; a block without `lead` keeps the collection's lead.

#### Scenario: Mijn Conduction's Open tickets says what is open and the reply time
- GIVEN mijn-conduction's overview block "Open tickets" declares the leads "{count} open.", "1 wacht op jou." over `awaiting_customer` and "Reactietijd deze maand: {average}."
- WHEN a contact with three open tickets, one waiting on them, opens Mijn Conduction and this month's first answers took 1 hour 40 on average
- THEN above the card's table they read "3 open. 1 wacht op jou. Reactietijd deze maand: 1u 40.", as board conduction/PtHome opens the card, and not pipelinq's tickets-page lead

#### Scenario: A malformed block lead is dropped
- GIVEN an overview collection block whose `lead` holds no well-formed sentence, or whose `leads` uses a key that is not a two-letter language code
- WHEN the portal shell projects the overview
- THEN that key is not served, and the collection's own lead stands
