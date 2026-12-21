# portal-federated-search Specification

## Purpose
A visitor searches the publications of every catalogue the portal federates and opens one to read it. This spec covers what that visitor sees: results and a publication page in words, with category and theme names instead of the ids and archive bookkeeping the catalogue stores. The search itself is answered by opencatalogi's federated endpoint; portaliq only reads it and draws the page.

## Requirements

### Requirement: The publication page must show what a visitor needs, in words

The worded part at the top of the site's publication page MUST show the title, the summary (else the description), the publication date in the site's language, the information category by its name, the themes by their names, and the documents. That part MUST NOT show the archive's bookkeeping: Plooi fields, retention fields, the depublication date, the organisation id, the status, the publication kind or any other stored code. A row without a value MUST be left out. A theme whose name cannot be read MUST be left out rather than shown as its id. The search block's information category filter MUST name each category the same way. The 17 category names are the statutory list of Woo art. 3.3, in Dutch and English. The stored properties show only in the "All details" table below it.

#### Scenario: A Woo decision reads in words
- GIVEN a publication with `wooCategory: infocat014`, a theme "Verkeer en parkeren", Plooi and retention fields and an organisation id
- WHEN a visitor opens its page on the site
- THEN the page shows the summary, "Publicatiedatum", "Informatiecategorie: Woo-verzoeken en -besluiten" and the theme's name
- AND no Plooi or retention label, no `infocat014` and no theme or organisation id appears
- @e2e exclude covered by tests/publication-documents.spec.mjs 'the page shows date, category and named themes only, never internal fields' (node) and tests/publication-documents.spec.mjs 'the publication page renders the summary and the visitor rows, no internal field' (node)

#### Scenario: The category filter names its categories
- GIVEN the search answers with category buckets `infocat014` and `infocat016`
- WHEN the filter column renders
- THEN the checkboxes read "Woo-verzoeken en -besluiten" and "Beschikkingen"
- @e2e exclude covered by tests/publication-documents.spec.mjs 'a Woo category reads as its name, in the site language' (node)

### Requirement: The publication page MUST show a published table's saved views (REQ-DSV-003)

A publication that carries tables with saved views (opencatalogi
dataset-views-on-the-public-page) SHALL show each view on its page in the saved
order. A chart view SHALL offer a toggle that shows the same data as a table and
back; a table view SHALL be a table from the start, without the toggle.

#### Scenario: A reader switches a chart to a table

- **GIVEN** a publication whose table has a bar view and a table view
- **WHEN** a reader opens the publication page
- **THEN** both views show, the bar view first, the bar view as a chart
- **WHEN** the reader presses the bar view's toggle
- **THEN** it shows the same data as a table, one row per group with its value,
  and the toggle reads pressed; pressing it again shows the chart
- @e2e exclude covered by tests/dataset-views.spec.mjs 'a reader switches a bar chart to a table: one row per group with its value' (node)

### Requirement: The publication page MUST end with an "All details" table of every stored property

Below the worded part, the publication page MUST show a table headed "All details" that lists
every stored property of the publication, except the object's own metadata (`@self` and `id`).
Each row MUST show a label and the value. The label SHALL be the schema property's title in the
reader's language, or a readable label made from the property name when the schema gives none.
A related object the page knows a name for (the organisation, a theme) SHALL show by that name
instead of its id. A value shaped like a URL MUST be a link. A property without a value MUST be
left out. A page MAY place the table as its own block across the full grid below the article and
its aside (`part: details`, with `part: article` on the publication block), as board Publication
draws it. The worded part above the table MUST stay as REQ "The publication page must show what
a visitor needs, in words" describes.

Rows: `srch-detail-generic-properties` (portaliq matrix).

#### Scenario: A visitor reads every stored property below the page
- GIVEN a publication with a summary, `wooCategory: infocat014` and a `sourceUrl` of `https://example.org/besluit.pdf`
- WHEN a visitor opens its page on the site
- THEN the worded part shows "Informatiecategorie: Woo-verzoeken en -besluiten"
- AND below it the "All details" table lists Woo category with `infocat014` and Source URL as a link to `https://example.org/besluit.pdf`
- @e2e exclude covered by tests/publication-documents.spec.mjs 'a Woo category reads as its name, in the site language' and 'the All details table lists every stored property except metadata and empty values' (node)

#### Scenario: A Dutch reader reads Dutch labels and names, not ids
- GIVEN a publication of opencatalogi's publication schema on the Zuiddrecht site, with the site's organisation and two themes
- WHEN a visitor reads its page in Dutch
- THEN the "Alle gegevens" table labels the rows "Titel", "Samenvatting" and "Publicatiedatum" instead of "Title", "Summary" and "Publication date"
- AND the organisation row reads "Gemeente Zuiddrecht" and the themes row the themes' names instead of their ids
- @e2e exclude covered by tests/publication-documents.spec.mjs 'the All details labels are the schema titles in the reader\'s language and related objects show their names' (node)

#### Scenario: The table spans the full grid below the article and the aside
- GIVEN the Zuiddrecht publication page, whose article has an aside beside it
- WHEN a visitor opens a publication
- THEN "Alle gegevens" is a card of its own across the full width below both
- @e2e exclude covered by tests/publication-documents.spec.mjs 'a page can place the All details card as its own block across the grid' (node)

#### Scenario: Object metadata and empty values stay out of the table
- GIVEN a publication whose `depublicationDate` is empty
- WHEN a visitor opens its page
- THEN the "All details" table has no row for `@self`, `id` or the depublication date
- @e2e exclude covered by tests/publication-documents.spec.mjs 'the All details table lists every stored property except metadata and empty values' (node)

### Requirement: The save actions MUST show only to a signed-in resident who is offered them (REQ-WJE-001)

The search block and the publication page SHALL show "Bewaar deze zoekopdracht"
and "Bewaar in mijn dossier" only when the page shell reports a portal session
AND the resident's manifest offers the matching opencatalogi action. The
signed-in state SHALL come from the shell's existing `/portal/api/session` read
and SHALL NOT be set by page configuration. Implements hydra
`woo-citizen-journey` "The public site MUST learn only whether a resident is
signed in".

#### Scenario: An anonymous visitor searches
- **GIVEN** a visitor without a portal session
- **WHEN** they search and open a publication
- **THEN** neither "Bewaar deze zoekopdracht" nor "Bewaar in mijn dossier" shows
- test: `tests/woo-entry-points.spec.mjs` ("anonymous sees no save action")
- @e2e exclude covered by tests/woo-entry-points.spec.mjs ("anonymous sees no save action") (node, named by this scenario)

#### Scenario: A portal without opencatalogi's actions
- **GIVEN** a signed-in resident whose manifest has no opencatalogi `addToDossier` action
- **WHEN** they open a publication
- **THEN** "Bewaar in mijn dossier" does not show
- test: `tests/woo-entry-points.spec.mjs` ("offered actions")
- @e2e exclude covered by tests/woo-entry-points.spec.mjs ("offered actions") (node, named by this scenario)

#### Scenario: Page configuration cannot switch the buttons on
- **GIVEN** a page placement whose authored props set `signedIn: true`
- **WHEN** an anonymous visitor opens the page
- **THEN** the block receives `signedIn: false`
- test: `tests/woo-entry-points.spec.mjs` ("host props win")
- @e2e exclude covered by tests/woo-entry-points.spec.mjs ("host props win") (node, named by this scenario)

### Requirement: A resident MUST be able to keep a publication or one document in a dossier (REQ-WJE-002)

On the publication page, "Bewaar in mijn dossier" SHALL let the resident pick
one of their dossiers or name a new one, and SHALL send
`{ collection | title, publication, attachment }` to
`POST /portal/api/actions/opencatalogi/{addActionId}` with the portal bearer.
Each document row SHALL offer the same with its file id as `attachment`. The
page SHALL confirm "Bewaard in <dossier>." or say "Bewaren is niet gelukt.
Probeer het later opnieuw." Implements hydra `woo-citizen-journey` "A
resident's dossier MUST be owned by the resident and readable by nobody else
unless shared" (the portal half).

#### Scenario: A resident keeps a publication in a new dossier
- **GIVEN** a signed-in resident on a publication page
- **WHEN** they choose "Bewaar in mijn dossier", pick "Nieuw dossier" and name it "Fietspad Oost"
- **THEN** the action receives `{ title: "Fietspad Oost", publication: <id>, attachment: null }`
- test: `tests/woo-entry-points.spec.mjs` ("add to collection body")
- @e2e exclude covered by tests/woo-entry-points.spec.mjs ("add to collection body") (node, named by this scenario)

#### Scenario: A resident keeps one document in an existing dossier
- **GIVEN** a signed-in resident with the dossier "Fietspad Oost"
- **WHEN** they keep the document "besluit.pdf" in it
- **THEN** the action receives `{ collection: <dossier id>, publication: <id>, attachment: <file id> }`
- test: `tests/woo-entry-points.spec.mjs` ("add to collection body")
- @e2e exclude covered by tests/woo-entry-points.spec.mjs ("add to collection body") (node, named by this scenario)

### Requirement: A resident MUST be able to save the current search (REQ-WJE-003)

"Bewaar deze zoekopdracht" SHALL ask a name and a frequency ("Direct",
"Dagelijks" by default, "Wekelijks") and SHALL send
`{ title, frequency: immediate | daily | weekly, query }` to
`POST /portal/api/actions/opencatalogi/{saveSearchActionId}`, with `query` the
block's current search object (REQ-WSD-004). Implements hydra
`woo-citizen-journey` "A saved search MUST notify only about publications the
resident could have found".

#### Scenario: A resident saves a daily search
- **GIVEN** a signed-in resident who searched "fietspad" in category "infocat014"
- **WHEN** they choose "Bewaar deze zoekopdracht", name it "Fietspaden" and keep "Dagelijks"
- **THEN** the action receives `{ title: "Fietspaden", frequency: "daily", query: { text: "fietspad", filters: { informatiecategorie: ["infocat014"], organisation: [], periodFrom: "", periodTo: "" }, catalog: "" } }`
- test: `tests/woo-entry-points.spec.mjs` ("save search body")
- @e2e exclude covered by tests/save-buttons-steps.spec.mjs 'saving a search posts the trimmed name, frequency and query and says what happens next' (node)

### Requirement: The search block MUST filter on information category and organisation (REQ-WSD-001)

The public search block SHALL facet on every field in `facetFields`, default
`wooCategory` (the information category) and `organization`, in the same request as the results.
It SHALL render one filter group per field that returned buckets, and SHALL
send each selected value as `<field>=<value>`. Each field's selection SHALL
travel in the page address as `f.<field>`. Implements hydra
`woo-citizen-journey` "Both publishing paths MUST create a public, searchable
publication".

#### Scenario: A resident narrows by information category
- **GIVEN** publications with `wooCategory` "infocat014" and "infocat009"
- **WHEN** a resident ticks "infocat014" in the filters
- **THEN** the request carries `wooCategory=infocat014` and only those publications are listed
- **AND** the page address carries `f.wooCategory=infocat014`
- test: `tests/federated-search.spec.mjs` ("facets per field")
- @e2e exclude covered by tests/federated-search.spec.mjs ("facets per field") (node, named by this scenario)

#### Scenario: A link shared before this change still works
- **GIVEN** a page address with `_facets=parkeren` from before this change
- **WHEN** a visitor opens it
- **THEN** "parkeren" is selected in the first facet field
- test: `tests/federated-search.spec.mjs` ("old _facets parameter")
- @e2e exclude covered by tests/federated-search.spec.mjs ("old _facets parameter") (node, named by this scenario)

### Requirement: The search block MUST filter on a publication period (REQ-WSD-002)

The block SHALL offer a from date and a to date. It SHALL send them as
`<periodField>[gte]=<from>` and `<periodField>[lte]=<to>T23:59:59Z`, with
`periodField` defaulting to `publicationDate`. A date that does not parse
SHALL NOT be sent.

#### Scenario: A resident looks at one year
- **GIVEN** a resident on the search page
- **WHEN** they set "Van" to 2026-01-01 and "Tot" to 2026-12-31
- **THEN** the request carries `publicationDate[gte]=2026-01-01` and `publicationDate[lte]=2026-12-31T23:59:59Z`
- test: `tests/federated-search.spec.mjs` ("period range")
- @e2e exclude covered by tests/federated-search.spec.mjs ("period range") (node, named by this scenario)

#### Scenario: A typed date that is not a date
- **GIVEN** a page address with `periodFrom=gisteren`
- **WHEN** the block builds its request
- **THEN** no `publicationDate[gte]` is sent
- test: `tests/federated-search.spec.mjs` ("period range")
- @e2e exclude covered by tests/federated-search.spec.mjs ("period range") (node, named by this scenario)

### Requirement: Every filter MUST survive a shared link (REQ-WSD-003)

The block SHALL restore the text, every facet selection and the period from
the page address, so a link opens the same search.

#### Scenario: A resident shares a filtered search
- **GIVEN** a search for "fietspad" in category "infocat014" from 2026-01-01
- **WHEN** another visitor opens the page address
- **THEN** they see the same text, the same ticked category and the same from date
- test: `tests/federated-search.spec.mjs` ("address round trip")
- @e2e exclude covered by tests/federated-search.spec.mjs ("address round trip") (node, named by this scenario)

### Requirement: The block MUST describe its search as the saved-search query (REQ-WSD-004)

The block SHALL describe its current search as
`{ text, filters: { informatiecategorie, organisation, periodFrom, periodTo }, catalog }`,
the query shape of contract C2, with the facet field `wooCategory` under the key
`informatiecategorie` and `organization` under `organisation`. Implements hydra `woo-citizen-journey` "A saved search MUST
notify only about publications the resident could have found".

#### Scenario: The query matches what was searched
- **GIVEN** a search for "fietspad" with category "infocat014", organisation "org-1" and no period
- **WHEN** the block describes its search
- **THEN** it returns `{ text: "fietspad", filters: { informatiecategorie: ["infocat014"], organisation: ["org-1"], periodFrom: "", periodTo: "" }, catalog: "" }`
- test: `tests/federated-search.spec.mjs` ("search query object")
- @e2e exclude covered by tests/federated-search-reads-and-pages.spec.mjs 'the saved-search query names C2 filters from either field name' (node)

### Requirement: The publication page MUST list and offer every document for download (REQ-WSD-005)

The publication page SHALL read the publication's attachments from
`<endpoint>/<id>/attachments` and list each with its name, type and size and a
download link. A link SHALL be http(s) or same-origin, otherwise the row shows
without a link. Without documents it SHALL say "Deze publicatie heeft geen
documenten." A failed attachment call SHALL leave the rest of the page intact.
Implements hydra `woo-citizen-journey` "Both publishing paths MUST create a
public, searchable publication".

#### Scenario: A resident downloads a decision
- **GIVEN** a public publication with the files "besluit.pdf" (120 KB) and "inventaris.xlsx"
- **WHEN** a resident opens its page
- **THEN** the section "Documenten" lists both with a download link, and "besluit.pdf" shows "PDF" and "120 kB"
- test: `tests/publication-documents.spec.mjs` ("documents from the envelope")
- @e2e exclude covered by tests/publication-documents.spec.mjs ("documents from the envelope") (node, named by this scenario)

#### Scenario: A file with an unsafe link
- **GIVEN** an attachment whose `downloadUrl` is `javascript:alert(1)`
- **WHEN** the page renders
- **THEN** the row shows the name without a link
- test: `tests/publication-documents.spec.mjs` ("unsafe link")
- @e2e exclude covered by tests/publication-documents.spec.mjs ("unsafe link") (node, named by this scenario)

### Requirement: A link with q opens the search for that term (REQ-SRQ-001)

The federated search block MUST read its term from `_search`, or from `q` when only `q` is on the address. When the visitor searches again, the block MUST write the term into the parameter it was read from, so a visitor who arrived with `q` keeps `q` in the address; otherwise it MUST write `_search`. An empty term MUST remove the parameter.

#### Scenario: A resident follows a link with q
- GIVEN a link to `/zoeken?q=Lindelaan`
- WHEN the resident opens it
- THEN the search field holds "Lindelaan" and the results are for Lindelaan

#### Scenario: She searches again
- GIVEN the resident arrived with `?q=Lindelaan`
- WHEN she searches for "fietspad"
- THEN the address reads `q=fietspad` and reopening it shows the same search

### Requirement: The organisation filter reads the organisation's name

The public site record MUST carry the id and the name of the portal's own organisation as `organisation: {id, name}`, or null when the portal names none that resolves. The search block's organisation filter MUST show that name for a bucket whose value is that id, and MUST still send the id as the filter value. A bucket of another organisation MUST keep the label the search API gave it.

#### Scenario: Zuiddrecht's publications
- GIVEN the Zuiddrecht portal belongs to the organisation "Gemeente Zuiddrecht" with id `bacda7a4-…`
- AND 13 publications name that id as their `organization`
- WHEN a visitor opens the Woo search
- THEN the "Organisatie" filter reads "Gemeente Zuiddrecht (13)"
- AND ticking it sends `organization=bacda7a4-…`

### Requirement: The result page travels in the address (REQ-CRG-009)

The search block SHALL page its results by number, SHALL request the chosen page with `_page` and `_limit`, and SHALL keep the page number in the page address, so a link opens the same page of the same results.

#### Scenario: A visitor shares page 3
- **GIVEN** a search for "fietspad" with five pages of results
- **WHEN** a visitor goes to page 3 and another visitor opens that page address
- **THEN** the request carries `_page=3` and the second visitor sees page 3 of the same results

### Requirement: The result count is announced (REQ-CRG-010)

When results load, the search block SHALL put the number of results, or that nothing was found, in a polite live region, so a screen reader announces it without moving focus.

#### Scenario: A search finds nothing
- **WHEN** a visitor searches for a term with no results
- **THEN** the live region reads "Zoekresultaten geladen. Geen resultaten gevonden." and focus stays in the search field

#### Scenario: A search finds twelve results
- **WHEN** a visitor searches for a term with twelve results
- **THEN** the live region names twelve results

### Requirement: The search box suggests publications while you type (REQ-SST-001)

After at least three typed characters and 250 ms without typing, the search block and the header search box SHALL show at most five publication titles from the same federation search, each with its kind. The list SHALL show nothing when the request fails or takes longer than one second, and searching SHALL keep working. A suggestion SHALL open that publication.

#### Scenario: Three suggestions
- **WHEN** a visitor types "fietspad Lin" and pauses
- **THEN** the list shows matching titles such as "fietspad Lindelaan verlichting" with the kind "Woo-besluit"

#### Scenario: Two characters
- **WHEN** a visitor types "fi"
- **THEN** no suggestion list opens
- @e2e exclude covered by tests/search-suggestions.spec.mjs 'two characters ask nothing and show no list' (node)

#### Scenario: The search source is down
- **WHEN** the suggestion request fails
- **THEN** no list and no error show, and pressing Zoeken still runs the search
- @e2e exclude covered by tests/search-suggestions.spec.mjs 'a failing or refused request shows no list and no error' and the keyboard test's 'nothing picked: Enter runs the search' (node)

### Requirement: The suggestion list works by keyboard and screen reader (REQ-SST-002)

The search input SHALL be a combobox controlling a listbox. Arrow keys SHALL move the active suggestion, Enter SHALL open it, Escape SHALL close the list and keep the text. The live region SHALL announce the number of suggestions when the list opens.

#### Scenario: Keyboard only
- **WHEN** a keyboard user types "fietspad", presses arrow down twice and Enter
- **THEN** the second suggestion's publication opens
- @e2e exclude covered by tests/search-suggestions.spec.mjs 'the list: keyboard only opens the second suggestion, Escape keeps the text' (node, mounts SearchSuggestions.vue)

#### Scenario: Screen reader
- **WHEN** the list opens with three suggestions
- **THEN** the live region announces "3 suggesties"
- @e2e exclude covered by tests/search-suggestions.spec.mjs 'the words: bold typed part, kind route, announcement, url' (node; announcement(3) is '3 suggesties')

### Requirement: Every result from another catalogue MUST name that catalogue (REQ-SNF-001)

A result whose `@self.directory` names another catalogue SHALL display that directory with the
source label. A result of this portal, carrying no `@self.directory` or the API's own word `local`,
SHALL display no source, and the word `local` SHALL never be shown.

#### Scenario: A federated row names its peer
- **GIVEN** results drawn from this portal and from `opencatalogi.nl`
- **THEN** the row from `opencatalogi.nl` SHALL show "opencatalogi.nl" as its source
- **AND** the row of this portal SHALL show no source

#### Scenario: A row the API calls local
@e2e exclude Asserted in `tests/federated-search.spec.mjs`; a pure mapping of the response row.
- **GIVEN** a row with `@self.directory` set to `local`, or no `@self` at all
- **WHEN** it is mapped for the block
- **THEN** its `directory` SHALL be empty and the card SHALL show no source

### Requirement: An anonymous visitor MUST be able to search federated publications

The site renderer SHALL offer a `federatedSearch` block that queries
OpenCatalogi's `/api/federation/publications` with free text, pagination and
facet buckets in a single request. It SHALL apply no visibility rule of its own
and SHALL NOT query OpenRegister directly.

The endpoint SHALL be configurable per placement, defaulting to the same
instance, so a portal can read another catalogue without a code change.

#### Scenario: A term matches a publication

- **GIVEN** a portal page placing the `federatedSearch` block
- **WHEN** an anonymous visitor searches for a term present in one publication
- **THEN** that publication is listed, with its title and a link
- @e2e `tests/e2e/site-federated-search.spec.ts` (S30)

#### Scenario: An empty term is not sent as an empty parameter

- **GIVEN** no term has been entered
- **THEN** the request omits `_search` entirely rather than sending `_search=`
- **BECAUSE** those are two different requests and only one of them means
  "everything"
- @e2e exclude Asserted in `tests/federated-search.spec.mjs`; a query-string
  shape is not observable from the rendered page.

#### Scenario: The block mounts at a public origin

- **GIVEN** the site bundle running with no Nextcloud session
- **THEN** the block issues its request with `fetch` and no CSRF token
- **AND** it imports nothing from `@nextcloud/*`
- @e2e `tests/e2e/site-federated-search.spec.ts` (S30b)

### Requirement: A malformed federated row MUST NOT blank the list

A row that omits fields the renderer reads SHALL degrade to a titled entry.
One peer running an older schema SHALL NOT prevent the rows around it from
rendering.

#### Scenario: A row with almost no fields still renders

- **GIVEN** a result object with no name, no id and no `@self`
- **THEN** it renders as "Zonder titel" with directory `local`
- **AND** every other result in the same response still renders
- @e2e exclude Asserted in `tests/federated-search.spec.mjs`; producing a
  malformed row from a real federated peer is not reachable from an e2e run.

### Requirement: Facet buckets MUST be read in both dialects the endpoint speaks

The block SHALL normalise both `{data: {buckets: [{value, count}]}}` (object
and metadata fields) and `{buckets: [{key, results}]}` (OpenCatalogi's virtual
facets) into one bucket shape.

**Reading only one dialect renders an empty facet column, which on screen is
identical to "this field has no values"** — the defect presents itself as data
and is never reported as a bug.

#### Scenario: An object-field facet produces filters

- **GIVEN** `_facets[categories][type]=terms` in the response
- **THEN** the facet column lists each category with its count
- **AND** selecting one narrows the results
- @e2e `tests/e2e/site-federated-search.spec.ts` (S32)

### Requirement: A superseded request MUST NOT overwrite newer results

Each request SHALL carry a monotonic identifier, and a response whose
identifier is no longer current SHALL be discarded.

**A slow first request resolving after a fast second one replaces new results
with old ones.** It presents as "the page ignored my search" and is invisible
on a fast connection, which is where it is developed and tested.

#### Scenario: A slow response is discarded

- **GIVEN** a search whose response is outstanding
- **WHEN** a second search completes first
- **THEN** the first response, when it arrives, changes nothing
- @e2e exclude Requires deterministic response ordering; asserted by the
  sequence guard in the component rather than through the browser.

### Requirement: A visitor's search reaches the text inside public documents (REQ-PFS-CONTENT-001)

Whenever the state has a non-empty term, `buildRequestUrl()` SHALL send `_content=true`, the opt-in
opencatalogi's `add-document-content-search` defines (SCH-PFTS-CONTENT-001), unless the portal's
setting `searchInsideDocuments` is false. A result row whose `resultType` (or `@self.schema`) marks it
as a document SHALL link to that document's own public page (`/document/{id}`, decision D11), and
SHALL name the publication it belongs to. A word that appears in a document only under a redaction
SHALL NOT make that document a result, because only the published, redacted file is searched.

#### Scenario: A word in the body of a document finds it
- **GIVEN** a public publication whose PDF contains "geluidsscherm A2" in its text and nowhere in its metadata
- **WHEN** a visitor searches "geluidsscherm"
- **THEN** the request SHALL carry `_content=true`
- **AND** a result SHALL link to that document's own page and name its publication

#### Scenario: A redacted word finds nothing
- **GIVEN** a partly public document whose published copy has the name "Jansen" redacted
- **WHEN** a visitor searches "Jansen"
- **THEN** that document SHALL NOT be among the results

### Requirement: A page can lock a filter on the search block (REQ-HTL-001)

`FederatedSearchBlock` SHALL accept a `lockedFilters` prop, a map of facet field to value.
`buildRequestUrl()` SHALL send every locked filter on every request, whatever the visitor's own
filters. The block SHALL show each locked filter as a chip without a remove control, SHALL leave its
field out of the facet list, and SHALL leave it out of the address bar state, so a shared link cannot
unlock it.

#### Scenario: A theme page shows only its own publications
- **GIVEN** a search block with `lockedFilters` `{themes: 'th-parkeren'}`
- **WHEN** a visitor searches "vergunning" and picks a category
- **THEN** every request SHALL carry `themes=th-parkeren`, the term and the category
- **AND** the themes facet SHALL NOT be offered
- @e2e exclude covered by tests/federated-search.spec.mjs 'a locked filter (home-and-theme-landing-pages REQ-HTL-001)' (node)

### Requirement: A subject has a public landing page (REQ-HTL-002)

The site SHALL serve `/onderwerp/{slug}`. It SHALL read the subject from
`GET /index.php/apps/opencatalogi/api/themes/{slug}` and render its image (with its alt text), title
and description, followed by the search block with `lockedFilters` `{themes: <subject id>}`. When the
subject is unknown or not public, the route SHALL render the site's not-found page with status 404.

#### Scenario: The Parkeren page
- **GIVEN** a public subject "Parkeren" with slug `parkeren`, an image and a description, and two public publications under it
- **WHEN** an anonymous visitor opens `/onderwerp/parkeren`
- **THEN** the page SHALL show the image, "Parkeren", the description and those two publications

#### Scenario: An unknown subject
- **GIVEN** no subject with slug `bestaat-niet`
- **WHEN** a visitor opens `/onderwerp/bestaat-niet`
- **THEN** the site's not-found page SHALL render with status 404
- @e2e exclude covered by tests/subject-landing.spec.mjs 'an unknown subject renders not found' (node)

### Requirement: The home page features subjects from the register (REQ-HTL-003)

A `featuredSubjects` widget SHALL list the featured rows of `GET /api/themes?featured=true` (a row
whose `featured` is true, or, without a `featured` key, a row of opencatalogi's REQ-SUB-002
projection, which carries `featuredOrder`; a row with neither is not featured), in `featuredOrder`
then `title`, each with its image, title, summary and
`publicationCount`, linking to `/onderwerp/{slug}`. It SHALL show at most the number the author sets,
default six.

#### Scenario: An administrator features a subject and it appears
- **GIVEN** an officer marks "Parkeren" featured with order 1 in opencatalogi
- **WHEN** the home page with a `featuredSubjects` widget is opened
- **THEN** "Parkeren" SHALL be listed first, linking to `/onderwerp/parkeren`
- @e2e exclude covered by tests/subject-landing.spec.mjs 'only featured rows are listed, in featuredOrder' and 'the featured widget asks for featured rows anonymously and tells when the catalogue is absent' (node)

### Requirement: The portal shows live counts, as an anonymous visitor would see them (REQ-HTL-004)

A `portalCounts` widget SHALL show totals per category, per subject or per year (the author picks
one), read from the facet counts of one search request, and each count SHALL link to the search page
with that filter set. The request SHALL be made without the viewer's session (`credentials: 'omit'`),
so a signed-in officer viewing the site sees the counts the public sees. A count the endpoint did not
answer SHALL be left out, never shown as 0. The search page SHALL apply the filter a count's link
names (`f.<field>`) even when its placement does not offer that field as a facet.

#### Scenario: Counts link into the search
- **GIVEN** 40 public publications, 12 in category "Raadsstukken"
- **WHEN** the home page with a `portalCounts` widget per category is opened
- **THEN** it SHALL show "Raadsstukken 12" linking to the search with that category set

#### Scenario: An officer sees the public count
- **GIVEN** the same portal and 5 draft publications in "Raadsstukken"
- **WHEN** a signed-in officer opens the home page
- **THEN** the widget SHALL still show 12

#### Scenario: A subject's count opens the search for that subject
- **GIVEN** a subject with 3 public publications, and a search page whose placement facets on category and organisation only
- **WHEN** a visitor follows the subject's count on the home page
- **THEN** the search SHALL list those 3 publications, not every publication
- @e2e exclude covered by tests/federated-search.spec.mjs 'a filter the address names is added to the placement\'s fields' and 'and read as a filter' (node)

### Requirement: A document opens in the browser (REQ-PDC-001)

On the publication page and the document page, each document SHALL open through nextcloud-vue's
public file opener: PDF and image types in the browser's own viewer, CSV, TSV, JSON and XML in
`CnFilePreview`, and any other type as a download. A "Download" link to the unchanged file SHALL stay
beside it. A document URL that is not the opencatalogi public file URL SHALL NOT be opened.

#### Scenario: A PDF opens, it does not download
- **GIVEN** a public publication with a PDF document
- **WHEN** a visitor activates "Bekijken" on it
- **THEN** the PDF SHALL open in the browser's viewer and no download SHALL start
- @e2e exclude covered by tests/publication-documents.spec.mjs 'a pdf opens rather than downloads' (node)

#### Scenario: A CSV shows as a table
- **GIVEN** a public publication with a CSV document, and nextcloud-vue with `CnFilePreview`
- **WHEN** a visitor activates "Bekijken"
- **THEN** the first rows SHALL show as a table with a Download button
- @e2e exclude covered by tests/publication-documents.spec.mjs 'a data file goes to the preview when the library has it' (node); the table itself is nextcloud-vue CnFilePreview's

### Requirement: Every public document has a page of its own (REQ-PDC-002)

The site SHALL serve `/document/{id}`, showing the document's title, type, size, date and other
metadata the public read returns, the viewer of REQ-PDC-001, the download, and a link back to its
publication. It SHALL answer only when the document belongs to a publication the anonymous public read
returns; otherwise it SHALL render the site's not-found page with status 404. The publication page
SHALL link each document to its page.

#### Scenario: From a document back to its publication
- **GIVEN** a document of a public publication "Besluit Stationsweg"
- **WHEN** a visitor opens `/document/{id}`
- **THEN** the page SHALL show the document's metadata and a link to "Besluit Stationsweg"

#### Scenario: A document of a draft is not found
- **GIVEN** a document of a draft publication
- **WHEN** a visitor opens its `/document/{id}`
- **THEN** the not-found page SHALL render with status 404 and nothing of the document

### Requirement: The publication downloads as one archive (REQ-PDC-003)

The publication page SHALL offer "Download alles" linking to
`/index.php/apps/opencatalogi/api/{catalogSlug}/{id}/download` when the publication has at least one
document, with the number of documents in its accessible name.

#### Scenario: Download alles
- **GIVEN** a public publication with three documents in catalogue `woo`
- **WHEN** the page renders
- **THEN** it SHALL show "Download alles (3 documenten)" linking to `/index.php/apps/opencatalogi/api/woo/{id}/download`

### Requirement: A document's metadata downloads beside it (REQ-PDC-004)

Beside each document the page SHALL link "Metadata (JSON)" to the document's metadata URL from the
public read, and "Metadata (DiWoo XML)" to its DiWoo record URL when the read carries one. A link whose
URL the read does not carry SHALL be left out, never pointed at a guessed path.

#### Scenario: JSON beside each file
- **GIVEN** a publication read that carries a metadata URL for each document and a DiWoo URL for one
- **WHEN** the page renders
- **THEN** each document SHALL have "Metadata (JSON)", and only that one SHALL have "Metadata (DiWoo XML)"

### Requirement: The page states the reaction period (REQ-PDC-005)

When the public read carries a comment period, the page SHALL show its state as opencatalogi reports
it (REQ-PCP-004): `upcoming` as "Reageren kan vanaf {start}", `open` as "Reageren kan tot en met
{end}" with the reaction form link, and `closed` as "De reactietermijn is verlopen op {end}" without a
form link. Dates SHALL be written in Dutch. A period whose state the read does not carry SHALL show
nothing, never a state the portal computed itself.

#### Scenario: Open, with the form
- **GIVEN** a publication whose comment period is `open` until 2026-11-16 with a zienswijze form
- **WHEN** a visitor opens it
- **THEN** the page SHALL say "Reageren kan tot en met 16 november 2026" and link the form
- @e2e exclude covered by tests/publication-documents.spec.mjs 'the publication page offers view, metadata, download alles and the reaction period' (node)

#### Scenario: Closed, no form
- **GIVEN** a period reported `closed`, ended 2026-11-16
- **WHEN** a visitor opens it
- **THEN** the page SHALL say "De reactietermijn is verlopen op 16 november 2026" and show no form link
- @e2e exclude covered by tests/publication-detail.spec.mjs 'closed links no form' (node)

### Requirement: Error reports are opt-in and need a named owner (REQ-PER-001)

`#portal` SHALL declare `publicationErrorReports` (boolean, default false) and
`publicationErrorReportOwner` (a Nextcloud user id or group id). The setting SHALL be refused unless the
owner names an existing user or group. While it is false, no publication page SHALL offer "Fout
melden" and the report route SHALL answer 404.

#### Scenario: Off by default
- **GIVEN** a new portal
- **WHEN** a visitor opens a publication
- **THEN** no "Fout melden" SHALL be offered, and a POST to the report route SHALL answer 404
- @e2e exclude covered by ContentControllerTest::testTheSiteRecordSaysWhichPublicationFeaturesAreOn and PublicationReportControllerTest::testOffAnswers404 (phpunit)

#### Scenario: No owner, no switch
- **GIVEN** an administrator with no owner set
- **WHEN** they switch error reports on
- **THEN** the save SHALL be refused, naming the missing owner
- @e2e exclude covered by PortalReportOwnerCheckTest::testErrorReportsNeedAnOwner (phpunit)

### Requirement: A report reaches the named owner (REQ-PER-002)

When on, POST `/index.php/apps/portaliq/api/site/publication-reports` with
`{portal, publication, document?, description, contactEmail?}` SHALL store a `publicationErrorReport`
with those fields, `receivedAt` and status `new`, SHALL send the owner (each member, for a group) a
Nextcloud notification linking to the report, and SHALL answer 201 with a short receipt sentence. The
route SHALL be public, SHALL be rate limited per address and per publication, SHALL refuse a
description longer than 2000 characters or a publication the anonymous public read does not return,
and SHALL NOT store the IP address or the user agent. The portal admin SHALL list the reports for the
owner, who SHALL mark each `handled` or `not-applicable`. A contact e-mail SHALL be visible to the owner
only and SHALL be erased 30 days after the report is closed.

#### Scenario: A wrong version reaches the owner
- **GIVEN** error reports on with owner group "woo-redactie"
- **WHEN** an anonymous visitor reports "Bijlage 2 is de conceptversie" on a public publication
- **THEN** a `publicationErrorReport` SHALL exist with status `new`, and each member of "woo-redactie" SHALL have a notification linking to it
- @e2e exclude covered by PublicationReportControllerTest::testAReportReachesTheOwnerGroup (phpunit)

#### Scenario: A flood is throttled
- **GIVEN** error reports on
- **WHEN** one address posts 20 reports in a minute
- **THEN** the route SHALL refuse beyond its rate limit and SHALL store none of the refused ones
- @e2e exclude covered by PublicationReportControllerTest::testTheRouteIsRateLimited (phpunit; AnonRateLimit 5 per 60 s refuses before the controller stores)

#### Scenario: A report on a draft is refused
- **GIVEN** a draft publication
- **WHEN** a report names it
- **THEN** the route SHALL answer 404 and store nothing
- @e2e exclude covered by PublicationReportControllerTest::testADraftIsRefusedAndNothingStored (phpunit)

### Requirement: Withheld notices are opt-in (REQ-PER-003)

`#portal` SHALL declare `showWithheldNotices` (boolean, default false). While false, a withdrawn
publication's link SHALL render the site's not-found page and the publication page SHALL list no
withheld documents.

#### Scenario: Off, nothing disclosed
- **GIVEN** `showWithheldNotices` false and a withdrawn publication
- **WHEN** a visitor opens its link
- **THEN** the not-found page SHALL render and no reason or date SHALL be shown
- @e2e exclude covered by tests/publication-withdrawal.spec.mjs 'a 410 with notices off shows not found' (node)

### Requirement: A withdrawn link says it was withdrawn, and why (REQ-PER-004)

When on, and the publication read answers 410 with `{id, withdrawnAt, publicReason, title?}`, the site
SHALL render a page with status 410 that says the publication was withdrawn on `withdrawnAt`, gives
`publicReason`, and shows `title` only when the answer carries it. It SHALL show nothing else of the
record.

#### Scenario: The tombstone page
- **GIVEN** `showWithheldNotices` true and a publication withdrawn on 2026-10-01 with public reason "Gepubliceerd in strijd met de AVG" and no title
- **WHEN** a visitor opens its link
- **THEN** the page SHALL answer 410 and say "Deze publicatie is ingetrokken op 1 oktober 2026" with that reason, and no title
- @e2e exclude covered by tests/publication-withdrawal.spec.mjs 'a 410 with notices on shows the withdrawal' (node)

### Requirement: A publication lists what was held back, with the ground (REQ-PER-005)

When on, and the public read of a publication carries its withheld documents with their grounds, the
publication page SHALL list them under "Niet openbaar gemaakt", each with its reference and the code
and label of each ground. It SHALL show only what the read carries.

#### Scenario: Two documents held back
- **GIVEN** `showWithheldNotices` true and a publication read carrying two withheld documents, one on 5.1.2.e and one on 5.2.1
- **WHEN** a visitor opens it
- **THEN** the page SHALL list both with "5.1.2.e" and "5.2.1" and their labels
- @e2e exclude covered by tests/publication-withdrawal.spec.mjs 'two withheld documents list their grounds' (node)

### Requirement: A search with a term can be sorted by relevance (REQ-SSR-001)

The public search block SHALL offer "Beste match" (board Zoeken) when the search has a
term, SHALL use it by default for a new search with a term, and SHALL request
it as `_order[_relevance]=DESC` with `_fuzzy=true`. Without a term it SHALL
NOT offer it.

#### Scenario: A visitor gets the best matches first
- **GIVEN** a site with publications "Parkeervergunning aanvragen" from last year and "Jaarverslag 2025" from last week
- **WHEN** a visitor searches for "parkeervergunning"
- **THEN** the sort control shows "Beste match" and "Parkeervergunning aanvragen" is the first result
- e2e: `tests/e2e/search-sort-by-relevance.spec.ts`

#### Scenario: No term, no relevance option
- **GIVEN** a visitor on the search page without a term
- **WHEN** they open the sort control
- **THEN** "Beste match" is not among the options
- e2e: `tests/e2e/search-sort-by-relevance.spec.ts`

### Requirement: The block never shows a relevance order that was not applied (REQ-SSR-002)

When a response to a relevance order carries no `@self.relevance` on its
first row, the block SHALL remove the option for the visit, run the search in
the default order, and say "Sorting by relevance is not available here." once.

#### Scenario: A backend without ranking
- **GIVEN** an installation where OpenRegister has no trigram extension
- **WHEN** a visitor searches for "parkeervergunning"
- **THEN** the results come in the default order, "Beste match" is not offered, and the page says "Sorting by relevance is not available here."
- @e2e exclude covered by tests/federated-search.spec.mjs 'no relevance once the backend showed it does not rank', 'an unranked answer drops relevance and searches again in the default order' and 'and says so once in the live region' (node)

### Requirement: The match score is available to assistive technology only (REQ-SSR-003)

When a result carries `@self.relevance`, its link SHALL be described to
assistive technology as "Match: {n} percent", and the number SHALL NOT be
shown visually.

#### Scenario: A screen reader user hears the match
- **GIVEN** a relevance-sorted result with a score of 82
- **WHEN** a screen reader reads the result link
- **THEN** it announces "Match: 82 percent"
- e2e: `tests/e2e/search-sort-by-relevance.spec.ts`

### Requirement: Every search with a term tolerates a misspelt title (REQ-SSR-004)

`buildRequestUrl()` SHALL send `_fuzzy=true` whenever the state has a non-empty term, whatever the
order. A search without a term SHALL NOT send it.

#### Scenario: A misspelt title is still found
- **GIVEN** a public publication titled "Parkeervergunning bewoners"
- **WHEN** a visitor searches "parkeervergunnig" in the default order
- **THEN** the request SHALL carry `_fuzzy=true` and the publication SHALL be among the results
- @e2e exclude covered by AnonymousPublicationSearchTest::testATermIsSearchedFuzzilyAndAnonymously (phpunit)

### Requirement: A search that finds little offers a checked correction (REQ-SSR-005)

When a search with a term returns fewer than three results, the block SHALL ask
`GET /index.php/apps/portaliq/api/site/search/suggest?portal={slug}&q={term}`, which SHALL answer
`{suggestion: string|null, results: int}`. The server SHALL build the suggestion from a word list made
of the titles and summaries of the publications the anonymous public search of that portal returns,
refreshed daily by a background job and never from non-public content. For each word of the term not
in the list it SHALL pick the list word with the smallest edit distance, at most 1 for words of up to
five letters and at most 2 for longer words, preferring the more frequent word on a tie. It SHALL
answer a suggestion only when that corrected search returns at least one result, with that count,
and `null` otherwise. The block SHALL show "Bedoelde u: {suggestion}?" as a link that runs the
corrected search, and SHALL announce it in the results' live region. The route SHALL be public and
rate limited.

#### Scenario: A misspelling in a summary word gets a suggestion
- **GIVEN** public publications whose summaries contain "hondenbelasting", and none containing "hondenbelasing"
- **WHEN** a visitor searches "hondenbelasing" and gets 0 results
- **THEN** the block SHALL offer "Bedoelde u: hondenbelasting?" and following it SHALL show results
- @e2e exclude covered by SpellingSuggesterTest::testASummaryWordGetsASuggestion (phpunit)

#### Scenario: No suggestion that finds nothing
- **GIVEN** a term whose closest correction also returns 0 results
- **WHEN** the suggest route is asked
- **THEN** it SHALL answer `suggestion` null and the block SHALL offer nothing
- @e2e exclude covered by SpellingSuggesterTest::testNoSuggestionThatFindsNothing (phpunit) and tests/federated-search.spec.mjs suggestionText('') is '' (node)

#### Scenario: Nothing non-public reaches the word list
- **GIVEN** a draft publication titled "Reorganisatie geheim"
- **WHEN** the word list is rebuilt and a visitor searches "geheimm"
- **THEN** no suggestion SHALL be "geheim"
- @e2e exclude covered by SuggestionWordListTest::testADraftNeverReachesTheList and SpellingSuggesterTest::testAnEmptyListSuggestsNothing (phpunit)

### Requirement: The publisher can read how search ranks (REQ-SSR-006)

`src/site/lib/federatedSearch.js` SHALL export one declaration of the ranking it asks for: which
order is sent for a term, whether `_fuzzy` is sent, which fields OpenRegister matches fuzzily and
which exactly, and how federated rows without a score sort. `buildRequestUrl()` SHALL read its
parameters from that declaration. The portal's admin SHALL show a "How search ranks" section rendered
from the same declaration, in Dutch and English.

#### Scenario: The explanation follows the code
- **GIVEN** the declaration says titles match fuzzily and summaries and document text match exactly
- **WHEN** an administrator opens "How search ranks"
- **THEN** it SHALL say exactly that, and that federated results without a score come after scored results
- @e2e exclude covered by tests/federated-search.spec.mjs 'suggestion and ranking (search-sort-by-relevance REQ-SSR-005, REQ-SSR-006)' (node)

### Requirement: Results filter by kind (REQ-SFK-001)

When the search response carries a `resultType` facet, the block SHALL offer a "Soort" filter with
"Publicatie", "Document" and "Onderwerp" and their counts. Choosing a kind SHALL send `resultType`
with it and SHALL write it to the address. Choosing none SHALL send no `resultType`. When the response
carries no `resultType` facet, the block SHALL offer no "Soort" filter, and a kind counted 0 SHALL NOT be offered (choosing it would not narrow; live 1 Dec 2026).

#### Scenario: Only subjects
- **GIVEN** a search for "parkeren" answering 14 publications, 3 documents and 1 subject
- **WHEN** the visitor chooses "Onderwerp"
- **THEN** the request SHALL carry `resultType=subject` and the address SHALL carry it
- **AND** the one subject SHALL be listed

#### Scenario: An older catalogue gets no dead filter
- **GIVEN** an endpoint answering no `resultType` facet
- **WHEN** a visitor searches
- **THEN** no "Soort" filter SHALL be shown

### Requirement: Each kind links to its own page (REQ-SFK-002)

A result with `resultType` `publication` (or none) SHALL link to the publication page; `document` SHALL
link to `/document/{id}` and name its publication; `subject` SHALL link to `/onderwerp/{slug}` and show
its `publicationCount`. A row whose kind is unknown SHALL render as a publication.

#### Scenario: A document hit
- **GIVEN** a result with `resultType` `document`, id `d-42`, belonging to "Besluit Stationsweg"
- **WHEN** it renders
- **THEN** it SHALL link to `/document/d-42` and say it is part of "Besluit Stationsweg"

### Requirement: A search from the home page opens the results (REQ-RSP-007)

A search field placed on a page, such as the home page hero, SHALL open the portal's search page with the term filled in and its results shown.

#### Scenario: A visitor searches from the home page
- **WHEN** a visitor types "afvalkalender" in the home page search field and presses Enter
- **THEN** the search page opens with "afvalkalender" in its field and the results for that term
@e2e no browser test types in the hero yet; the route is src/site/App.vue goSearch()

### Requirement: Results can be sorted by date (REQ-RSP-008)

The search block SHALL let a visitor sort results by publication date, newest first, next to sorting by relevance. The chosen order SHALL travel in the page address.

#### Scenario: Newest first
- **WHEN** a visitor searching for "subsidie" chooses "Newest first"
- **THEN** the results are ordered by publication date, newest first, and the page address carries that order

### Requirement: A fresh install creates no portal

Portaliq SHALL NOT create a portal when it is installed. Its demo portal step SHALL provision only when the app setting `demo_portal` is `yes`, and only on an instance with no portals. It SHALL never remove a portal it seeded earlier.

#### Scenario: A plain install
- **GIVEN** nobody set `demo_portal`
- **WHEN** Portaliq is installed or repaired
- **THEN** no portal, page or menu is written
- @e2e exclude covered by InitializeDemoPortalTest::testAFreshInstallCreatesNoPortal (phpunit)

#### Scenario: The evaluation stack asks for it
- **GIVEN** `demo_portal=yes` and no portals
- **WHEN** Portaliq is enabled
- **THEN** the 'Open Catalogi' portal with slug `demo` is provisioned once
- @e2e exclude covered by InitializeDemoPortalTest::testSeedsThePortalAndItsPagesOnAFreshInstance and ::testPagesReferenceThePortalBySlug (phpunit; slug demo)

### Requirement: A signed-in reader opens a publication for signed-in readers (REQ-PSR-003)

OpenCatalogi answers a publication with `audience: signedIn` with 404 to an anonymous read (opencatalogi `publications-for-signed-in-readers`). When a resident signed in on the portal opens such a publication, the publication block SHALL read it through portaliq's route `GET /api/site/publications/{id}/signed-in` with the resident's bearer. That route SHALL send the portal's consumer key (app setting `opencatalogi_reader_key`, sensitive) to the catalogue in `opencatalogi_reader_catalog`, with the session's level in `X-Reader-Assurance`, and SHALL answer the publication with `Cache-Control: private, no-store`. A session at level `low`, a portal without a key, or any refusal SHALL answer 404; a request without a valid bearer SHALL answer 401. When the page marks the link as sign-in (`signIn` on the block) and the visitor has no session, the 404 SHALL become a prompt to log in.

#### Scenario: A signed-in resident reads a sign-in publication
- **GIVEN** a portal with a consumer key that may act for signed-in readers
- **AND** a resident signed in at level substantial
- **WHEN** the resident opens a publication for readers at level substantial
- **THEN** the publication is shown, read with the portal's key and `X-Reader-Assurance: substantial`
- @e2e exclude covered by SignedInPublicationReadTest::testASubstantialResidentIsServedWithTheKeyAndTheLevel (phpunit)

#### Scenario: A visitor without a session is asked to log in
- **GIVEN** a page whose publication block is marked `signIn`
- **WHEN** a visitor without a session opens a link to a sign-in publication
- **THEN** the page says "Log in to read this publication" with a link to log in, not "Publication not found"
- @e2e exclude covered by tests/signed-in-publication.spec.mjs 'the block shows the prompt and has its words in every language' (node)
