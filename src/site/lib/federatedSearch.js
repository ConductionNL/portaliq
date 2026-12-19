// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * Pure helpers behind the public federated-publication search.
 *
 * Extracted from the component for the same reason `authApi.js` is: this app
 * has no JS test runner, so anything that must be asserted has to be a
 * function a plain node script can import. What is left in the `.vue` file is
 * lifecycle and rendering.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */

/**
 * The relevance order: OpenRegister's `_relevance` score, best first.
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md
 */
export const RELEVANCE_SORT = '_relevance:DESC'

/**
 * How the public search ranks, declared once (REQ-SSR-006).
 *
 * `buildRequestUrl()` reads its fuzzy flag from here and a new search with a
 * term starts on `termOrder`; the portal admin's "How search ranks" is
 * rendered from the same object by `rankingExplanation()`. Changing what the
 * search asks for therefore changes what the publisher reads.
 *
 * - `termOrder`: the order a new search with a term starts on.
 * - `fuzzy`: whether a search with a term sends `_fuzzy=true`.
 * - `fuzzyFields`: what OpenRegister matches with a small spelling mistake
 *   allowed. Today only the title (`_name`).
 * - `exactFields`: what it matches exactly.
 * - `federatedWithoutScore`: where a row from another catalogue that carries
 *   no score sorts: `after` the scored rows.
 *
 * @type {Readonly<{termOrder: string, fuzzy: boolean, fuzzyFields: ReadonlyArray<string>, exactFields: ReadonlyArray<string>, federatedWithoutScore: string}>}
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-the-publisher-can-read-how-search-ranks-req-ssr-006
 */
export const RANKING = Object.freeze({
	termOrder: RELEVANCE_SORT,
	fuzzy: true,
	fuzzyFields: Object.freeze(['title']),
	exactFields: Object.freeze(['summary', 'documentText']),
	federatedWithoutScore: 'after',
})

/**
 * The request URL for one search state.
 *
 * The query-parameter names are OpenCatalogi's own (`_search`, `_page`,
 * `_limit`), reused verbatim in the portal's URL so that a link a visitor
 * shares, a request a developer curls and the reference portal's `?_page=1`
 * all describe the same thing.
 *
 * FACETS TRAVEL WITH THE RESULTS, in one request. Asking for them separately
 * doubles the query count on every page view, and facet composition is
 * already the expensive half of the call.
 *
 * @param {object} state              The search state.
 * @param {string} state.endpoint     Endpoint path or absolute URL.
 * @param {string} state.origin       Origin to resolve a relative endpoint against.
 * @param {number} state.pageSize     Results per page.
 * @param {number} state.page         1-based page number.
 * @param {string} state.query        Free-text term, may be empty.
 * @param {string} state.facetField   Object field to facet on.
 * @param {Array<string>} state.selectedFacets Selected facet values.
 * @param {Record<string, string|Array<string>>} [state.lockedFilters] Filters always sent, never offered or removable.
 * @param {object} [ranking] The ranking declaration; `RANKING` by default (REQ-SSR-006).
 * @return {string} The absolute request URL.
 */
export function buildRequestUrl(state, ranking = RANKING) {
	const url = new URL(state.endpoint, state.origin)

	url.searchParams.set('_limit', String(state.pageSize))
	url.searchParams.set('_page', String(state.page))

	setSearchTerm(url.searchParams, { state, ranking })
	setFacetsAndFilters(url.searchParams, state)
	setPeriod(url.searchParams, state)
	setOrder(url.searchParams, state)

	return url.toString()
}

/**
 * The free-text term and the options that travel with it.
 *
 * @param {URLSearchParams} params The request's parameters.
 * @param {{state: object, ranking: object}} search The search state and the ranking declaration.
 * @return {void}
 */
function setSearchTerm(params, search) {
	const { state, ranking } = search
	// An empty term is OMITTED rather than sent as `_search=`. The two are not
	// the same request: one asks for everything, the other asks the backend to
	// match the empty string, and which of those a given backend does is not
	// something this portal should be betting on.
	if (!state.query) {
		return
	}

	params.set('_search', state.query)

	// THE TEXT INSIDE PUBLIC DOCUMENTS (REQ-PFS-CONTENT-001). The opt-in
	// opencatalogi's document content search defines; sent whenever there
	// is a term, unless the portal switched it off. Only the published,
	// redacted copy of a document is searched on the other side.
	if (state.searchInsideDocuments !== false) {
		params.set('_content', 'true')
	}

	// A misspelt title is still found, and the relevance order has a
	// score to sort on (search-sort-by-relevance REQ-SSR-001, REQ-SSR-004).
	// Read from the declaration the admin's "How search ranks" is rendered
	// from, so the two cannot drift apart (REQ-SSR-006).
	if (ranking.fuzzy === true) {
		params.set('_fuzzy', 'true')
	}
}

/**
 * The facets asked for, the values ticked and the locked filters.
 *
 * @param {URLSearchParams} params The request's parameters.
 * @param {object} state The search state.
 * @return {void}
 */
function setFacetsAndFilters(params, state) {
	// ONE FACET PER FIELD, IN THE SAME REQUEST (woo-search-and-detail D1).
	// `facetFields` with a `facets` map is the current shape; a caller that
	// still passes the single `facetField` with `selectedFacets` gets exactly
	// the request it got before.
	// A LOCKED FILTER IS ALWAYS SENT and is not a facet: it is neither asked
	// for as a facet nor taken from what the visitor ticked (REQ-HTL-001).
	const locked = lockedFiltersOf(state)
	const fields = withoutLocked(facetFieldsOf(state), locked)
	for (const field of fields) {
		params.set(`_facets[${field}][type]`, 'terms')
	}

	const selected = state.facets || { [fields[0]]: state.selectedFacets || [] }
	appendSelected(params, { fields, selected })

	for (const [field, values] of Object.entries(locked)) {
		appendAll(params, { field, values })
	}
}

/**
 * Append the ticked values of each facet field.
 *
 * @param {URLSearchParams} params The request's parameters.
 * @param {{fields: Array<string>, selected: object}} facets The facet fields and the ticked values per field.
 * @return {void}
 */
function appendSelected(params, facets) {
	for (const field of facets.fields) {
		appendAll(params, { field, values: facets.selected[field] || [] })
	}
}

/**
 * Append every value under one field.
 *
 * @param {URLSearchParams} params The request's parameters.
 * @param {{field: string, values: Array<string>}} entry The field and its values.
 * @return {void}
 */
function appendAll(params, entry) {
	for (const value of entry.values) {
		params.append(entry.field, value)
	}
}

/**
 * The period as a range.
 *
 * @param {URLSearchParams} params The request's parameters.
 * @param {object} state The search state.
 * @return {void}
 */
function setPeriod(params, state) {
	// THE PERIOD AS A RANGE (D2). OpenRegister reads `<field>[gte]` and
	// `<field>[lte]`; the to date covers its whole day. A date that does not
	// parse is left out: a filter nobody can read back is not sent.
	const periodField = state.periodField || 'publicationDate'
	const from = validDate(state.periodFrom)
	const to = validDate(state.periodTo)
	if (from) {
		params.set(`${periodField}[gte]`, from)
	}
	if (to) {
		params.set(`${periodField}[lte]`, `${to}T23:59:59Z`)
	}
}

/**
 * The sort order.
 *
 * @param {URLSearchParams} params The request's parameters.
 * @param {object} state The search state.
 * @return {void}
 */
function setOrder(params, state) {
	// `_order[<field>]=ASC|DESC`. Verified against the live endpoint on
	// 2026-08-20: title ASC/DESC and publicationDate ASC/DESC each return a
	// different first row, so the control changes something. `_relevance`
	// is OpenRegister's trigram score, present only with a term; the block
	// checks every relevance answer for it (relevanceApplied).
	if (!state.sort) {
		return
	}

	const [field, direction] = String(state.sort).split(':')
	if (field && direction) {
		params.set(`_order[${field}]`, direction)
	}
}

/**
 * Flatten one API row into what the list renders.
 *
 * Read defensively at every field, because this envelope is assembled from
 * FEDERATED peers: a row can legitimately arrive from an instance running an
 * older schema, and one such row must degrade to a title rather than blank
 * the list for everything behind it.
 *
 * @param {object} row One API result.
 * @return {object} The view model.
 */
export function toResult(row) {
	const result = baseResult(row)
	// The relevance score, for assistive technology only
	// (search-sort-by-relevance REQ-SSR-003). Absent when the row has none.
	const relevance = relevanceOf(row)
	if (relevance !== null) {
		result.relevance = relevance
	}
	// A subject's own page and how many publications it holds
	// (search-filter-by-kind REQ-SFK-002). No other kind carries them.
	if (result.kind === 'subject') {
		result.slug = subjectSlug(row)
		result.publicationCount = Number((row || {}).publicationCount) || 0
	}

	return result
}

/**
 * The first value that is set (truthy), else ''. Reads a field that one
 * catalogue writes under one name and another catalogue under the next.
 *
 * @param {...(string|number|null|undefined)} values Candidates, in order of preference.
 * @return {string|number} The first truthy candidate, or ''.
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */
function firstOf(...values) {
	return values.find(Boolean) || ''
}

/**
 * The view-model row every kind shares.
 *
 * @param {object} row One row of the endpoint's answer.
 * @return {object} The row the block draws.
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */
function baseResult(row) {
	const source = row || {}
	const self = source['@self'] || {}
	const summary = summaryOf(source, self)
	const kind = resultKind(row)

	return {
		// 'document' for a row that is a document, else 'publication' (or
		// whatever the endpoint named). A document links to its own page.
		kind,
		// The publication a document belongs to, so a hit inside a PDF still
		// says where it lives. Empty for a row that is not a document.
		publication: kind === 'document' ? publicationName(row) : '',
		key: firstOf(self.id, source.id, source.sha, source.name),
		title: titleOf(source, self),
		// Truncated here rather than by CSS: an ellipsis that hides text still
		// ships every byte of it to a mobile connection.
		summary: typeof summary === 'string' ? summary.slice(0, 280) : '',
		href: firstOf(source.landingUrl, source.url, self.uri),
		// The directory of a row from ANOTHER catalogue, else ''. `local` is
		// the API's word for a row this instance owns, and so is no
		// directory at all; a visitor on the portal's own site reads that as
		// "Bron: local", so the block shows no source for it
		// (search-names-only-a-foreign-source REQ-SNF-001).
		directory: foreignDirectory(self.directory),
		// The id the portal's own detail route addresses. Falls back through
		// the same chain as `key` so a row from an older peer still links.
		id: firstOf(self.id, source.id),
		date: formatDutchDate(firstOf(source.publicationDate, self.published)),
		// THE TYPE IS OFTEN NOT KNOWABLE FROM THIS ENVELOPE.
		//
		// The reference shows a type chip reading "Publiccode" — the SCHEMA
		// TITLE. This API returns `@self.schema` as a numeric id (17) and no
		// title, so rendering it would put "17" on every card. Empty means the
		// component omits the chip rather than showing a number nobody can
		// read; a page that knows its corpus supplies `typeLabel` instead.
		type: firstOf(self.schemaTitle),
		...contentFields(source),
	}
}

/**
 * A row's title: a publication's name, else a content page's title.
 *
 * @param {object} source One row of the endpoint's answer.
 * @param {object} self The row's `@self`.
 * @return {string} The title, 'Zonder titel' without one.
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */
function titleOf(source, self) {
	return source.name || self.name || self.title || source.title || 'Zonder titel'
}

/**
 * A row's summary: the publication's, else its description, else a
 * content page's summary. Only a string is a summary.
 *
 * @param {object} source One row of the endpoint's answer.
 * @param {object} self The row's `@self`.
 * @return {unknown} The summary as the row has it.
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */
function summaryOf(source, self) {
	return self.summary || source.description || source.summary || ''
}

/**
 * The fields only a row of the portal's own content search carries: the
 * page's in-portal route (it opens there, portal-public-search task 5) and
 * the attached file the term was found in, by name only (task 4). A school
 * news item adds its date and its audience in words, shown in the type chip
 * (task 6). A row of any other endpoint gets none of these keys.
 *
 * @param {object} source One row of the endpoint's answer.
 * @return {{route?: string, matchedFile?: string, date?: string, type?: string}} The fields it has.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
 */
function contentFields(source) {
	const fields = {}
	const route = contentRoute(source.route)
	if (route !== '') {
		fields.route = route
		Object.assign(fields, dateAndType(source))
	}
	if (hasText(source.matchedFile)) {
		fields.matchedFile = source.matchedFile.trim()
	}

	return fields
}

/**
 * The date and the type a content row adds to its result.
 *
 * @param {object} source One row of the endpoint's answer.
 * @return {{date?: string, type?: string}} The fields it has.
 */
function dateAndType(source) {
	const fields = {}
	if (typeof source.date === 'string' && source.date !== '') {
		fields.date = formatDutchDate(source.date)
	}
	if (hasText(source.audience)) {
		fields.type = source.audience.trim()
	}
	return fields
}

/**
 * Whether a value is a string with text besides whitespace.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function hasText(value) {
	return typeof value === 'string' && value.trim() !== ''
}

/**
 * A content row's in-portal route, or '' when it has none.
 *
 * Only a path on this portal counts: a scheme, a protocol-relative address
 * or anything that is not a path is no route, so a row can never send a
 * visitor off the portal through the result link.
 *
 * @param {unknown} route The row's `route`.
 * @return {string} The route, or ''.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */
export function contentRoute(route) {
	if (typeof route !== 'string') {
		return ''
	}

	const path = route.trim()
	if (!path.startsWith('/') || path.startsWith('//') || path.includes('\\')) {
		return ''
	}

	return path
}

/**
 * The directory a row came from when another catalogue owns it, else ''.
 *
 * A row without a directory, or with the API's own word `local`, belongs to
 * this instance: the portal the visitor is on. Naming that source adds
 * nothing and showed the raw word "local".
 *
 * @param {string|null|undefined} directory The row's `@self.directory`; any other type counts as none.
 * @return {string} The foreign directory, or ''.
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-result-from-another-catalogue-must-name-that-catalogue-req-snf-001
 */
export function foreignDirectory(directory) {
	const name = typeof directory === 'string' ? directory.trim() : ''
	return name === '' || name.toLowerCase() === 'local' ? '' : name
}

/**
 * A subject's slug: a plain address part, else empty, so a slug from a peer
 * can never put anything but a path segment into a link.
 *
 * @param {object} row The result row.
 * @return {string} The slug, or ''.
 * @spec openspec/changes/archive/2026-12-01-search-filter-by-kind/specs/portal-federated-search/spec.md#requirement-each-kind-links-to-its-own-page-req-sfk-002
 */
export function subjectSlug(row) {
	const slug = String(slugOf(row || {}))
	return /^[A-Za-z0-9][A-Za-z0-9_-]{0,127}$/.test(slug) ? slug : ''
}

/**
 * The slug a row carries, or its envelope's.
 *
 * @param {object} row The result row.
 * @return {unknown} The slug as given, or ''.
 */
function slugOf(row) {
	return row.slug || (row['@self'] || {}).slug || ''
}

/** The facet field the endpoint counts the kinds of record in. */
export const KIND_FIELD = 'resultType'

/**
 * The fields a search asks facets for: the kind of record first, then the
 * placement's own. A placement that leaves the kind out with `hideKind` asks
 * for no kind facet.
 *
 * @param {Array<string>} fields The placement's facet fields.
 * @param {boolean} hideKind Whether the placement turned the kind filter off.
 * @return {Array<string>} The fields to ask for.
 * @spec openspec/changes/archive/2026-12-01-search-filter-by-kind/specs/portal-federated-search/spec.md#requirement-results-filter-by-kind-req-sfk-001
 */
export function withKindField(fields, hideKind = false) {
	const own = (Array.isArray(fields) ? fields : []).filter(
		(field) => field !== KIND_FIELD,
	)
	return hideKind === true ? own : [KIND_FIELD, ...own]
}

/**
 * The placement's facet fields, plus every field the page address filters on
 * with an `f.<field>` parameter. A live count on the home page links to the
 * search with its filter set (`f.themes=<subject>`); a search placement that
 * does not facet on that field would otherwise drop the filter and show
 * everything. Only plain field names are taken from the address.
 *
 * @param {Array<string>} fields The placement's facet fields.
 * @param {string} search `window.location.search`.
 * @return {Array<string>} The fields, the placement's first.
 *
 * @spec openspec/specs/portal-federated-search/spec.md
 */
export function withAddressFields(fields, search) {
	const own = Array.isArray(fields) ? [...fields] : []
	for (const key of new URLSearchParams(search).keys()) {
		const field = key.startsWith('f.') ? key.slice(2) : ''
		if (isAddressField(field, own)) {
			own.push(field)
		}
	}
	return own
}

/**
 * Whether an address key names a facet field not yet listed, other than the kind field.
 *
 * @param {string} field The field name.
 * @param {Array<string>} listed The fields so far.
 * @return {boolean}
 */
function isAddressField(field, listed) {
	return (
		/^[A-Za-z][A-Za-z0-9_]{0,63}$/.test(field)
		&& field !== KIND_FIELD
		&& !listed.includes(field)
	)
}

/**
 * What kind of row the endpoint returned: its `resultType`, else the schema
 * word on `@self`, else 'publication'.
 *
 * @param {object} row One API result.
 * @return {string} 'document', 'subject' or 'publication'.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-visitors-search-reaches-the-text-inside-public-documents-req-pfs-content-001
 */
export function resultKind(row) {
	const word = kindWordOf(row || {})
	if (word === 'document' || word === 'subject') {
		return word
	}

	return 'publication'
}

/**
 * The word a row names its kind with: its `resultType`, else the one on
 * `@self`, else the schema word; lower case.
 *
 * @param {object} row One API result.
 * @return {string} The word, or ''.
 */
function kindWordOf(row) {
	const self = row['@self'] || {}
	return String(row.resultType || self.resultType || self.schema || '')
		.toLowerCase()
		.trim()
}

/**
 * The name of the publication a document row belongs to.
 *
 * @param {object} row One API result.
 * @return {string} The name, or ''.
 */
function publicationName(row) {
	const of = row || {}
	const publication = of.publication
	if (publication && typeof publication === 'object') {
		return recordName(publication)
	}

	return String(publicationTitleOf(of))
}

/**
 * A publication record's name: its title, else its name.
 *
 * @param {object} publication The publication record.
 * @return {string} The name, or ''.
 */
function recordName(publication) {
	return String(publication.title || publication.name || '')
}

/**
 * The publication a document row names as text: the `publication` string,
 * else its `publicationTitle`.
 *
 * @param {object} row One API result.
 * @return {unknown} The name as given, or ''.
 */
function publicationTitleOf(row) {
	return (
		(typeof row.publication === 'string' ? row.publication : '')
		|| row.publicationTitle
		|| ''
	)
}

/**
 * Normalise the facet envelope into buckets.
 *
 * TWO SHAPES ARRIVE ON THE SAME ENDPOINT and both are real:
 *
 *   object / metadata field → {data: {buckets: [{value, count, label}]}}
 *   OpenCatalogi virtual    → {buckets: [{key, results, label}]}
 *
 * Measured on 2026-08-20 against `/api/federation/publications`:
 * `_facets[categories][type]=terms` answers in the first shape,
 * `_facets[@self][directory][type]=terms` in the second. Reading only one of
 * them produces an empty column, which on screen is indistinguishable from
 * "this field has no values" — the failure names itself as data rather than
 * as a bug.
 *
 * A THIRD SHAPE comes from the portal's own content search
 * (`/api/content/search`, portal-public-search): the rail as a list,
 * `[{field, title, buckets: [{value, label, count}]}]`, already counted over
 * what the caller may read.
 *
 * A FOURTH SHAPE is opencatalogi's public search (`/api/search`, REQ-SUB-004):
 * the kinds of record counted as a plain map,
 * `{resultType: {publication: 18, document: 0, subject: 1}}`.
 *
 * @param {object|Array<object>} facets The `facets` envelope from the API.
 * @param {string} facetField The field whose buckets are wanted.
 * @return {Array<object>} Normalised `{value, label, count}` buckets.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
 * @spec openspec/changes/archive/2026-12-01-search-filter-by-kind/specs/portal-federated-search/spec.md#requirement-results-filter-by-kind-req-sfk-001
 */
export function toBuckets(facets, facetField) {
	const facet = facetOf(facets, facetField)
	const raw = (facet.data || {}).buckets || facet.buckets || countMapBuckets(facet)

	return raw.map(toBucket).filter((bucket) => bucket.value !== '')
}

/**
 * The buckets of a facet answered as a plain count map (`{value: count}`),
 * or none when the facet is anything else.
 *
 * @param {object} facet One field's facet.
 * @return {Array<object>} `{value, count}` buckets in the map's order, the
 *         ones counted 0 left out.
 * @spec openspec/changes/archive/2026-12-01-search-filter-by-kind/specs/portal-federated-search/spec.md#requirement-results-filter-by-kind-req-sfk-001
 * @spec openspec/changes/archive/2026-12-01-search-filter-by-kind/tasks.md#3.1
 */
function countMapBuckets(facet) {
	const entries = countEntries(facet)
	if (entries.length === 0) {
		return []
	}

	// A kind counted 0 is left out: choosing it would read nothing, and
	// opencatalogi answers a kind it cannot narrow to with every kind (live,
	// 1 Dec 2026: `resultType=document` returned the publication and the
	// subject). REQ-SFK-001 offers no dead filter.
	return entries
		.filter(([, count]) => count > 0)
		.map(([value, count]) => ({ value, count }))
}

/**
 * The entries of a facet's count map, or none when it is not a map of finite counts.
 *
 * @param {unknown} facet The facet.
 * @return {Array<[string, number]>} The entries.
 */
function countEntries(facet) {
	if (facet === null || typeof facet !== 'object' || Array.isArray(facet)) {
		return []
	}
	const entries = Object.entries(facet)
	return entries.every(([, count]) => Number.isFinite(count)) ? entries : []
}

/**
 * One field's facet from either envelope: a map by field, or the content
 * search's rail list.
 *
 * @param {object|Array<object>} facets The `facets` envelope from the API.
 * @param {string} facetField The field whose facet is wanted.
 * @return {object} The facet, or an empty one.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
 */
function facetOf(facets, facetField) {
	if (Array.isArray(facets)) {
		return facets.find((facet) => facet && facet.field === facetField) || {}
	}

	return (facets || {})[facetField] || {}
}

/**
 * One bucket in either shape as `{value, label, count}`.
 *
 * @param {object} bucket The bucket as the API answered it.
 * @return {{value: string, label: string, count: number}} The bucket.
 */
function toBucket(bucket) {
	return {
		value: String(bucketValue(bucket)),
		label: String(bucket.label ?? bucketValue(bucket)),
		count: Number(bucket.count ?? bucket.results ?? 0),
	}
}

/**
 * A bucket's value: `value` in the first shape, `key` in the second.
 *
 * @param {object} bucket The bucket as the API answered it.
 * @return {unknown} The value, or ''.
 */
function bucketValue(bucket) {
	return bucket.value ?? bucket.key ?? ''
}

/**
 * The page numbers to offer around the current one.
 *
 * Windowed, because the publiccode corpus alone paginates to 356 pages and a
 * list of 356 links is not a navigation aid.
 *
 * @param {number} page  Current 1-based page.
 * @param {number} pages Total pages.
 * @param {number} span  How many neighbours either side.
 * @return {Array<number>} The page numbers.
 */
export function pageWindow(page, pages, span = 2) {
	const first = Math.max(1, page - span)
	const last = Math.min(pages, page + span)
	const out = []

	for (let index = first; index <= last; index++) {
		out.push(index)
	}

	return out
}

/**
 * The pagination row, including gap markers.
 *
 * Shaped to match the reference portal, measured on opencatalogi.nl at page 1
 * of 36: `1 2 3 4 5 … 36`. So: a run around the current page, the FIRST and
 * LAST page always reachable, and an ellipsis wherever the sequence skips.
 *
 * Returns numbers and the string `'gap'` rather than pre-rendered markup, so
 * the component decides what a gap looks like and this stays testable.
 *
 * @param {number} page  Current 1-based page.
 * @param {number} pages Total pages.
 * @return {Array<number|string>} Page numbers interleaved with `'gap'`.
 */
export function paginationItems(page, pages) {
	if (pages <= 1) {
		return [1]
	}

	return withGaps(shownPages(page, pages))
}

/**
 * The page numbers shown, in order: the first and the last, and a run
 * around the current one.
 *
 * @param {number} page  Current 1-based page.
 * @param {number} pages Total pages.
 * @return {Array<number>} The page numbers.
 */
function shownPages(page, pages) {
	const shown = new Set([1, pages])

	// Five consecutive pages at the start, matching the reference; once the
	// visitor is past that, a symmetric window around where they actually are.
	const start = page <= 4 ? 1 : page - 1
	const end = page <= 4 ? Math.min(5, pages) : Math.min(page + 1, pages)

	for (let index = start; index <= end; index++) {
		shown.add(index)
	}

	return [...shown].filter((n) => n >= 1 && n <= pages).sort((a, b) => a - b)
}

/**
 * Page numbers with a `'gap'` wherever the sequence skips.
 *
 * @param {Array<number>} ordered The page numbers, in order.
 * @return {Array<number|string>} The pagination row.
 */
function withGaps(ordered) {
	const out = []

	for (const [index, number] of ordered.entries()) {
		// A gap marker only where the sequence actually skips. Emitting one for
		// a single missing page would be longer than the page it replaces.
		if (index > 0 && number - ordered[index - 1] > 1) {
			out.push('gap')
		}
		out.push(number)
	}

	return out
}

/**
 * Format an ISO date the way the reference portal does.
 *
 * `30 januari 2026` — day, Dutch month name, year. Built from a fixed table
 * rather than `toLocaleDateString`, because this renders at a public origin
 * where the visitor's locale decides what that function returns: the same
 * publication would read "January 30, 2026" for a visitor whose browser is set
 * to en-US, on a page that is otherwise entirely in Dutch.
 *
 * @param {string} value An ISO 8601 date string.
 * @return {string} The formatted date, or '' when it does not parse.
 */
export function formatDutchDate(value) {
	if (!value) {
		return ''
	}

	const parsed = new Date(value)
	if (Number.isNaN(parsed.getTime()) === true) {
		return ''
	}

	const months = [
		'januari',
		'februari',
		'maart',
		'april',
		'mei',
		'juni',
		'juli',
		'augustus',
		'september',
		'oktober',
		'november',
		'december',
	]

	return `${parsed.getUTCDate()} ${months[parsed.getUTCMonth()]} ${parsed.getUTCFullYear()}`
}

/**
 * The facet fields of a search state, oldest shape included.
 *
 * @param {object} state The search state.
 * @return {Array<string>} The field names, never empty.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-information-category-and-organisation-req-wsd-001
 */
export function facetFieldsOf(state) {
	const fields = (
		state && Array.isArray(state.facetFields) ? state.facetFields : []
	).filter((field) => typeof field === 'string' && field !== '')
	if (fields.length > 0) {
		return fields
	}

	return [(state && state.facetField) || 'themes']
}

/**
 * A calendar date as `YYYY-MM-DD`, or '' when the value is not one.
 *
 * @param {string} value The value from an input or the page address.
 * @return {string} The date, or ''.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-a-publication-period-req-wsd-002
 */
export function validDate(value) {
	const text = String(value || '')
	if (/^\d{4}-\d{2}-\d{2}$/.test(text) === false) {
		return ''
	}

	const parsed = new Date(`${text}T00:00:00Z`)
	if (Number.isNaN(parsed.getTime()) === true) {
		return ''
	}

	// `2026-02-31` parses and rolls over to March; that is not the date typed.
	return parsed.toISOString().slice(0, 10) === text ? text : ''
}

/**
 * The parameter that carries the search term: `q` when only `q` is on the
 * address, `_search` otherwise (`_search` wins when both are there).
 *
 * @param {URLSearchParams} params The address's parameters.
 * @return {string} `q` or `_search`.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-link-with-q-opens-the-search-for-that-term-req-srq-001
 */
export function termParameter(params) {
	return params.has('q') && !params.has('_search') ? 'q' : '_search'
}

/**
 * Read the search state from a page address query string.
 *
 * Each facet field has its own `f.<field>` parameter. The older `_facets`
 * parameter is still read, as values of the FIRST field, so a link shared
 * before the filters split keeps opening the same search.
 *
 * The term is `_search`. A link that names it `q`, the name most sites and
 * search engines use (`/zoeken?q=Lindelaan`), opens the same search.
 *
 * @param {string}        search      `window.location.search`.
 * @param {Array<string>} facetFields The block's facet fields.
 * @return {object} `{query, page, sort, facets, periodFrom, periodTo}`.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-filter-must-survive-a-shared-link-req-wsd-003
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-link-with-q-opens-the-search-for-that-term-req-srq-001
 */
export function readSearchState(search, facetFields) {
	const params = new URLSearchParams(search || '')
	const facets = facetsFrom(params, facetFields)

	return {
		query: params.get(termParameter(params)) || '',
		page: Math.max(1, parseInt(params.get('_page'), 10) || 1),
		sort: params.get('_sort') || '',
		facets,
		periodFrom: validDate(params.get('periodFrom')),
		periodTo: validDate(params.get('periodTo')),
	}
}

/**
 * The facet values an address names, by field; the older `_facets`
 * parameter fills the FIRST field when that names none of its own.
 *
 * @param {URLSearchParams} params The address's query.
 * @param {Array<string>} facetFields The block's facet fields.
 * @return {Record<string, Array<string>>} The values by field.
 */
function facetsFrom(params, facetFields) {
	const facets = {}

	for (const field of facetFields) {
		facets[field] = listParameter(params.get(`f.${field}`))
	}

	const legacy = listParameter(params.get('_facets'))
	if (
		legacy.length > 0
		&& facetFields.length > 0
		&& facets[facetFields[0]].length === 0
	) {
		facets[facetFields[0]] = legacy
	}

	return facets
}

/**
 * A comma-separated parameter as its non-empty values.
 *
 * @param {string|null} value The parameter.
 * @return {Array<string>} The values.
 */
function listParameter(value) {
	return value ? value.split(',').filter(Boolean) : []
}

/**
 * Write the search state into a page address.
 *
 * `route` and every parameter this block does not own are left alone. The
 * term goes back into the parameter it came in: `q` for a visitor who
 * arrived with `?q=`, `_search` otherwise.
 *
 * @param {URL}           url         The address to change in place.
 * @param {object}        state       The search state.
 * @param {Array<string>} facetFields The block's facet fields.
 * @return {URL} The same address.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-filter-must-survive-a-shared-link-req-wsd-003
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-link-with-q-opens-the-search-for-that-term-req-srq-001
 */
export function writeSearchState(url, state, facetFields) {
	const assign = (key, value) => {
		if (value) {
			url.searchParams.set(key, value)
		} else {
			url.searchParams.delete(key)
		}
	}

	assign(termParameter(url.searchParams), state.query)
	assign('_page', state.page > 1 ? String(state.page) : '')
	assign('_sort', state.sort)
	url.searchParams.delete('_facets')
	for (const field of facetFields) {
		assign(`f.${field}`, ((state.facets || {})[field] || []).join(','))
	}
	assign('periodFrom', validDate(state.periodFrom))
	assign('periodTo', validDate(state.periodTo))

	return url
}

/**
 * The search as the saved-search query of contract C2.
 *
 * `wooCategory` and `organization` are the publication schema's field names;
 * C2 (and opencatalogi's `GET /api/search`) call the same filters
 * `informatiecategorie` and `organisation`. Any other facet field is not part of C2 and is left
 * out rather than invented.
 *
 * @param {object} state   The search state.
 * @param {string} catalog The catalog the block searches, or ''.
 * @return {object} `{text, filters: {informatiecategorie, organisation, periodFrom, periodTo}, catalog}`.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-block-must-describe-its-search-as-the-saved-search-query-req-wsd-004
 */
export function searchQuery(state, catalog = '') {
	const of = state || {}

	return {
		text: String(of.query || ''),
		filters: queryFilters(of),
		catalog: String(catalog || ''),
	}
}

/**
 * The C2 filters of a search state, each from the publication schema's
 * field name or C2's own.
 *
 * @param {object} state The search state.
 * @return {{informatiecategorie: Array<string>, organisation: Array<string>, periodFrom: string, periodTo: string}} The filters.
 */
function queryFilters(state) {
	const facets = state.facets || {}

	return {
		informatiecategorie: copyOfFirst(
			facets.wooCategory,
			facets.informatiecategorie,
		),
		organisation: copyOfFirst(facets.organization, facets.organisation),
		periodFrom: validDate(state.periodFrom),
		periodTo: validDate(state.periodTo),
	}
}

/**
 * A copy of the first list given, or none.
 *
 * @param {Array<string>|undefined} list The list under the schema's name.
 * @param {Array<string>|undefined} alias The list under C2's name.
 * @return {Array<string>} The copy.
 */
function copyOfFirst(list, alias) {
	return [...(list || alias || [])]
}

/**
 * The locked filters of a search state as a map of field to values.
 *
 * A locked filter belongs to the block's placement, not to the visitor: a
 * subject's page locks its own subject. Empty fields and empty values are
 * dropped, so a lock that names nothing locks nothing.
 *
 * @param {object} state The search state.
 * @return {Record<string, Array<string>>} Field to values; empty without locks.
 *
 * @spec openspec/specs/portal-federated-search/spec.md
 */
export function lockedFiltersOf(state) {
	const raw = state && state.lockedFilters
	const locked = {}
	if (!isFieldMap(raw)) {
		return locked
	}

	for (const entry of Object.entries(raw)) {
		addLock(locked, entry)
	}

	return locked
}

/**
 * Whether locked filters arrive as a map of field to values.
 *
 * @param {unknown} raw The state's `lockedFilters`.
 * @return {boolean}
 */
function isFieldMap(raw) {
	return Boolean(raw) && typeof raw === 'object' && !Array.isArray(raw)
}

/**
 * Lock one field on its non-empty values, when it is named and has any.
 *
 * @param {Record<string, Array<string>>} locked The locks so far.
 * @param {Array} entry The field and its value or values.
 * @return {void}
 */
function addLock(locked, entry) {
	const field = entry[0]
	const values = (Array.isArray(entry[1]) ? entry[1] : [entry[1]])
		.map((value) => String(value ?? ''))
		.filter((value) => value !== '')
	if (field !== '' && values.length > 0) {
		locked[field] = values
	}
}

/**
 * The facet fields without the locked ones.
 *
 * @param {Array<string>} fields The facet fields.
 * @param {Record<string, Array<string>>} locked The locked filters.
 * @return {Array<string>} The fields the visitor may filter on.
 *
 * @spec openspec/specs/portal-federated-search/spec.md
 */
export function withoutLocked(fields, locked) {
	return (fields || []).filter((field) => !Object.hasOwn(locked || {}, field))
}

/**
 * The sentences of each field, fuzzy and exact. English source strings,
 * translated by the caller.
 */
const FIELD_SENTENCES = {
	title: {
		fuzzy: 'Titles are found even with a small spelling mistake in the search term.',
		exact: 'Titles are only found when the search term is spelled exactly.',
	},
	summary: {
		fuzzy: 'Summaries are found even with a small spelling mistake in the search term.',
		exact: 'Summaries are only found when the search term is spelled exactly.',
	},
	documentText: {
		fuzzy: 'Text inside documents is found even with a small spelling mistake in the search term.',
		exact: 'Text inside documents is only found when the search term is spelled exactly.',
	},
}

/**
 * "How search ranks", as sentences, rendered from a ranking declaration.
 *
 * @param {object} [ranking] The declaration; `RANKING` by default.
 * @param {(text: string) => string} [translate] Translates an English sentence.
 * @return {Array<string>} The sentences, in reading order.
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-the-publisher-can-read-how-search-ranks-req-ssr-006
 */
export function rankingExplanation(ranking = RANKING, translate = (text) => text) {
	const sentences = [termSentence(ranking), ...fieldSentences(ranking)]
	if (ranking.federatedWithoutScore === 'after') {
		sentences.push(
			'Results from other catalogues that carry no score come after the scored results, in the order their catalogue gave them.',
		)
	}
	return sentences.map((sentence) => translate(sentence))
}

/**
 * The sentence on how a search with a term is ordered.
 *
 * @param {object} ranking The ranking.
 * @return {string} The sentence.
 */
function termSentence(ranking) {
	if (ranking.termOrder === RELEVANCE_SORT) {
		return 'A search with a search term shows the best matches first. The best match is the result whose title is most like the search term.'
	}
	return 'A search with a search term keeps the order the visitor chose.'
}

/**
 * The sentences on the fields matched fuzzily, then those matched exactly.
 *
 * @param {object} ranking The ranking.
 * @return {Array<string>} The sentences.
 */
function fieldSentences(ranking) {
	const isFuzzy = ranking.fuzzy === true
	const fuzzyFields = ranking.fuzzyFields || []
	const fuzzy = isFuzzy ? fuzzyFields : []
	const exact = [...(ranking.exactFields || []), ...(isFuzzy ? [] : fuzzyFields)]
	return [
		...fuzzy.map((field) => FIELD_SENTENCES[field]?.fuzzy),
		...exact.map((field) => FIELD_SENTENCES[field]?.exact),
	].filter((sentence) => sentence !== undefined)
}

/**
 * Fewer results than this with a term ask for a spelling suggestion (REQ-SSR-005).
 */
export const SUGGEST_BELOW = 3

/**
 * Whether a finished search asks for a spelling suggestion.
 *
 * @param {string} query The term searched for.
 * @param {number} total How many results it found.
 * @return {boolean}
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
 */
export function asksForSuggestion(query, total) {
	return String(query || '').trim() !== '' && Number(total) < SUGGEST_BELOW
}

/**
 * The suggest route's URL, found from the content API base.
 *
 * @param {string} apiBase The content API base, e.g. `/index.php/apps/portaliq/api/content`.
 * @param {string} portal The portal slug; empty lets the host decide.
 * @param {string} term The term searched for.
 * @return {string} The URL.
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
 */
export function suggestUrl(apiBase, portal, term) {
	const base = String(apiBase || '').replace(/\/api\/content\/?$/, '')
	const params = new URLSearchParams({
		portal: portal || '',
		q: String(term || '').trim(),
	})
	return `${base}/api/site/search/suggest?${params.toString()}`
}

/**
 * The suggestion an answer holds, when it has one with results.
 *
 * @param {object|null} body The answer's body.
 * @return {{suggestion: string, results: number}|null} The suggestion, or null.
 */
function suggestionOf(body) {
	const suggestion =
		typeof body?.suggestion === 'string' ? body.suggestion.trim() : ''
	const results = Number(body?.results) || 0
	return suggestion !== '' && results > 0 ? { suggestion, results } : null
}

/**
 * Ask the suggest route. Anonymous: no cookies, no bearer. Any failure, and
 * any answer that is not a suggestion with results, is no suggestion.
 *
 * @param {string} url The suggest URL.
 * @param {(url: string, options: object) => Promise<object>} [fetcher] The fetch to use; the global one by default.
 * @return {Promise<{suggestion: string, results: number}|null>} The suggestion, or null.
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
 */
export async function fetchSuggestion(url, fetcher) {
	const doFetch = fetcher || ((...args) => globalThis.fetch(...args))
	try {
		const response = await doFetch(url, {
			credentials: 'omit',
			headers: { Accept: 'application/json' },
		})
		if (!response.ok) {
			return null
		}
		return suggestionOf(await response.json())
	} catch {
		return null
	}
}

/**
 * The words of the suggestion link: "Bedoelde u: {suggestion}?".
 *
 * Dutch, like every string of the search block.
 *
 * @param {string} suggestion The corrected term.
 * @return {string} The link text, or '' without one.
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
 */
export function suggestionText(suggestion) {
	return suggestion ? `Bedoelde u: ${suggestion}?` : ''
}

/**
 * The orderings the block offers. "Beste match" only with a term, and
 * not once the backend showed it does not rank.
 *
 * @param {string} query The search term.
 * @param {boolean} relevanceUnavailable Whether an answer came back unranked.
 * @return {Array<{value: string, label: string}>} The options.
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t01
 */
export function sortOptionsFor(query, relevanceUnavailable) {
	const options = [
		{ value: '', label: 'Standaardvolgorde' },
		{ value: 'publicationDate:DESC', label: 'Datum - nieuw naar oud' },
		{ value: 'publicationDate:ASC', label: 'Datum - oud naar nieuw' },
		{ value: 'title:ASC', label: 'Naam - A naar Z' },
		{ value: 'title:DESC', label: 'Naam - Z naar A' },
	]
	if (String(query || '').trim() === '' || relevanceUnavailable === true) {
		return options
	}
	return [{ value: RELEVANCE_SORT, label: 'Beste match' }, ...options]
}

/**
 * Whether a search can be ordered by relevance: it has a term and the
 * backend has not answered unranked.
 *
 * @param {string} query The term.
 * @param {boolean} relevanceUnavailable Whether an answer came back unranked.
 * @return {boolean}
 */
function canRank(query, relevanceUnavailable) {
	return String(query || '').trim() !== '' && relevanceUnavailable !== true
}

/**
 * The order a new search starts on: relevance with a term, unless the
 * backend does not rank; the default order without one. A chosen
 * non-relevance order is kept.
 *
 * @param {string} query The new term.
 * @param {string} current The order now chosen.
 * @param {boolean} relevanceUnavailable Whether an answer came back unranked.
 * @return {string} The order.
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t01
 */
export function sortForNewSearch(query, current, relevanceUnavailable) {
	const usable = canRank(query, relevanceUnavailable)
	const own = current || ''
	if (usable && own === '') {
		return RANKING.termOrder
	}
	return isStaleRelevance(usable, own) ? '' : own
}

/**
 * Whether the order chosen is relevance although the search cannot rank.
 *
 * @param {boolean} usable Whether the search can be ranked.
 * @param {string} order The order chosen.
 * @return {boolean}
 */
function isStaleRelevance(usable, order) {
	return !usable && order === RELEVANCE_SORT
}

/**
 * A row's relevance score, or null when it carries none.
 *
 * @param {object} row One API result.
 * @return {number|null} The score.
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t03
 */
export function relevanceOf(row) {
	const value = ((row || {})['@self'] || {}).relevance
	const score =
		typeof value === 'string' && value.trim() !== '' ? Number(value) : value
	return typeof score === 'number' && Number.isFinite(score) ? score : null
}

/**
 * Whether the backend applied the relevance order: the first row carries a
 * score. An empty answer proves nothing either way, so it counts as applied.
 *
 * @param {Array<object>} rows The API results.
 * @return {boolean}
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t02
 */
export function relevanceApplied(rows) {
	if (!Array.isArray(rows) || rows.length === 0) {
		return true
	}
	return relevanceOf(rows[0]) !== null
}

/**
 * The words a screen reader hears for a row's score, or '' without one.
 *
 * @param {number|null} score The relevance score, 0 to 100.
 * @return {string} "Overeenkomst: {n} procent".
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t03
 */
export function matchDescription(score) {
	if (typeof score !== 'number' || !Number.isFinite(score)) {
		return ''
	}
	const percent = Math.max(0, Math.min(100, Math.round(score)))
	return `Overeenkomst: ${percent} procent`
}
