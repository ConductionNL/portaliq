// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V.
//
// The pure half of the traffic client (portal-traffic-analytics): the
// decisions that need no browser, kept apart from client.js so a plain
// node test can exercise them. client.js is the only importer; the built
// bundle inlines both into one IIFE.
//
// PLAIN SYNTAX ON PURPOSE. The traffic bundle is served to whatever
// browser a visitor of a public government portal brings, and it is not
// transpiled: no spread, no optional chaining, no async/await. The one
// newer construct is the bare `catch {}` (2018, older than sendBeacon
// support in every browser that has it).

/**
 * The event names the collector knows. Anything else is dropped here
 * rather than posted and refused.
 */
export const KNOWN_EVENTS = [
	'page_view',
	'session_start',
	'scroll',
	'outbound_click',
	'file_download',
	'search',
	'form_submit',
	'form_start',
	'form_field',
	'form_abandon',
	'page_not_found',
	'assistant_asked',
	'js_error',
	'heat_click',
	'heat_scroll',
]

/**
 * The attribute an external page puts on a form it wants observed, and
 * the one the renderer (or an external page) puts on its not-found state.
 */
export const FORM_ATTRIBUTE = 'data-portaliq-form'
export const STATUS_ATTRIBUTE = 'data-portaliq-status'
export const PATH_ATTRIBUTE = 'data-portaliq-path'

/**
 * The prefix a custom dimension travels under (CONTRACT, phase 3).
 */
export const DIMENSION_PREFIX = 'cd_'

/**
 * The most events one batch may carry (CONTRACT section 1).
 */
export const MAX_BATCH = 50

/**
 * File extensions a click counts as a download.
 */
const DOWNLOAD_EXTENSIONS = [
	'pdf',
	'doc',
	'docx',
	'xls',
	'xlsx',
	'ppt',
	'pptx',
	'odt',
	'ods',
	'odp',
	'csv',
	'zip',
	'rar',
	'7z',
	'gz',
	'txt',
	'rtf',
	'xml',
	'json',
]

/**
 * Query parameters that carry a site search term.
 */
const SEARCH_PARAMS = ['q', 'zoek', 'search', 'query', 'zoekterm']

/**
 * Where the client posts and which portal it names, from the script tag
 * that loaded it.
 *
 * The Docusaurus plugin stamps `data-origin`, `data-portal` and
 * `data-appPath` on the tag and those win. The built-in renderer emits the
 * tag through Nextcloud's own CSP-nonce helper, which takes no extra
 * attributes, so there the values are derived from the tag's `src`
 * (`{origin}{appPath}/api/traffic-client.js`) and the portal from the
 * site's own config block. A tag that yields no origin at all disables
 * the client rather than posting to a guess.
 *
 * @param {object|null} tag        The `<script>` element: `{ src, dataset }`, or null.
 * @param {object|null} siteConfig The renderer's `#portaliq-site-config` JSON, when present.
 * @return {{origin: string, appPath: string, portal: string}|null} The configuration, or null.
 */
export function readConfig(tag, siteConfig) {
	const declared = declaredConfig(tag)
	const fromSrc = declared.origin === '' ? srcConfig(tag) : null
	const { origin, appPath } = fromSrc || declared
	const portal = declared.portal === '' ? sitePortal(siteConfig) : declared.portal
	if (origin === '') {
		return null
	}

	return { origin, appPath, portal }
}

/**
 * @param {unknown} value A configured address or path.
 * @return {string} The value as text, without trailing slashes.
 */
function trimSlashes(value) {
	return String(value || '').replace(/\/+$/, '')
}

/**
 * What the tag's data attributes say.
 *
 * @param {object|null} tag The `<script>` element.
 * @return {{origin: string, appPath: string, portal: string}} The declared values, '' where absent.
 */
function declaredConfig(tag) {
	const dataset = (tag && tag.dataset) || {}
	return {
		origin: trimSlashes(dataset.origin),
		appPath: trimSlashes(dataset.appPath || dataset.apppath),
		portal: String(dataset.portal || ''),
	}
}

/**
 * The origin and app path the tag's `src` was served from.
 *
 * @param {object|null} tag The `<script>` element.
 * @return {{origin: string, appPath: string}|null} The values, or null when the `src` says neither.
 */
function srcConfig(tag) {
	if (!tag || !tag.src) {
		return null
	}
	const match =
		/^(https?:\/\/[^/]+)(.*?)\/api\/traffic-client\.js(?:[?#].*)?$/i.exec(
			String(tag.src),
		)
	return match ? { origin: match[1], appPath: trimSlashes(match[2]) } : null
}

/**
 * @param {object|null} siteConfig The renderer's site config.
 * @return {string} Its portal, or ''.
 */
function sitePortal(siteConfig) {
	return siteConfig && typeof siteConfig.portal === 'string'
		? siteConfig.portal
		: ''
}

/**
 * Whether the visitor asked not to be tracked, through either signal the
 * platform exposes. Both are honoured before anything else runs.
 *
 * @param {object} nav The navigator.
 * @return {boolean} True when the visitor opted out.
 */
export function optedOut(nav) {
	if (!nav) {
		return false
	}
	return (
		nav.doNotTrack === '1'
		|| nav.doNotTrack === 'yes'
		|| nav.globalPrivacyControl === true
	)
}

/**
 * Whether an event may be sent under the portal's configuration and the
 * visitor's consent state. Mirrors the collector's own rule so the client
 * never posts what would be refused.
 *
 * @param {object}  traffic  The resolved `traffic` block from the site record.
 * @param {string}  name     The event name.
 * @param {boolean} consent  Whether the visitor consented.
 * @return {boolean} True when the event is allowed.
 */
export function allowedEvent(traffic, name, consent) {
	if (!traffic || traffic.enabled !== true || !isListed(traffic, name)) {
		return false
	}
	return !lacksConsent(traffic, consent) || preConsentAllows(traffic, name)
}

/**
 * @param {object} traffic The resolved `traffic` block.
 * @param {boolean} consent The visitor's consent state.
 * @return {boolean} Whether consent is required and not given.
 */
function lacksConsent(traffic, consent) {
	return traffic.consentRequired === true && consent !== true
}

/**
 * @param {object} traffic The resolved `traffic` block.
 * @param {string} name The event name.
 * @return {boolean} Whether the portal lists the event and it is a known one.
 */
function isListed(traffic, name) {
	const events = Array.isArray(traffic.events) ? traffic.events : []
	return events.indexOf(name) !== -1 && KNOWN_EVENTS.indexOf(name) !== -1
}

/**
 * @param {object} traffic The resolved `traffic` block.
 * @param {string} name The event name.
 * @return {boolean} Whether the event may be recorded before consent.
 */
function preConsentAllows(traffic, name) {
	const pre = Array.isArray(traffic.preConsentEvents)
		? traffic.preConsentEvents
		: []
	return pre.indexOf(name) !== -1
}

/**
 * Whether the client may write to browser storage: only when the portal
 * switched persistence on AND the visitor consented (a portal that does
 * not require consent counts as consented).
 *
 * @param {object}  traffic The resolved `traffic` block.
 * @param {boolean} consent The visitor's consent state.
 * @return {boolean} True when storage may be used.
 */
export function mayPersist(traffic, consent) {
	if (!traffic || traffic.persistClientId !== true) {
		return false
	}
	return traffic.consentRequired !== true || consent === true
}

/**
 * Classify a clicked link: outbound when it leaves the page's host, a
 * download when its path ends in a document extension, else nothing.
 *
 * @param {string} href     The link's absolute href.
 * @param {string} pageHost The current page's host.
 * @return {{name: string, linkUrl: string, fileName?: string}|null} The event, or null.
 */
export function classifyLink(href, pageHost) {
	const match = /^(https?:)\/\/([^/?#]+)([^?#]*)/i.exec(String(href || ''))
	if (!match) {
		return null
	}
	const file = fileNameOf(match[3])
	if (isDownload(file)) {
		return { name: 'file_download', linkUrl: href, fileName: decodeSafe(file) }
	}
	if (isOtherHost(match[2], pageHost)) {
		return { name: 'outbound_click', linkUrl: href }
	}
	return null
}

/**
 * @param {string} path A link's path.
 * @return {string} Its last segment.
 */
function fileNameOf(path) {
	return path.substring(path.lastIndexOf('/') + 1)
}

/**
 * @param {string} file A link's last path segment.
 * @return {boolean} Whether it ends in a document extension.
 */
function isDownload(file) {
	const dot = file.lastIndexOf('.')
	const extension = dot === -1 ? '' : file.substring(dot + 1).toLowerCase()
	return extension !== '' && DOWNLOAD_EXTENSIONS.indexOf(extension) !== -1
}

/**
 * @param {string} host A link's host.
 * @param {string} pageHost The current page's host.
 * @return {boolean} Whether the link leaves the page's host.
 */
function isOtherHost(host, pageHost) {
	return host.toLowerCase() !== String(pageHost || '').toLowerCase()
}

/**
 * The site search term a location carries, or ''.
 *
 * @param {string} location The page URL.
 * @return {string} The term, trimmed.
 */
export function searchTermFrom(location) {
	const query = /\?([^#]*)/.exec(String(location || ''))
	if (!query) {
		return ''
	}
	for (const pair of query[1].split('&')) {
		const value = searchValueOf(pair)
		if (value !== '') {
			return value.substring(0, 256)
		}
	}
	return ''
}

/**
 * The value of one query pair when its key is a search parameter.
 *
 * @param {string} pair A `key=value` pair, still encoded.
 * @return {string} The decoded, trimmed value, or ''.
 */
function searchValueOf(pair) {
	const eq = pair.indexOf('=')
	const key = decodeSafe(eq === -1 ? pair : pair.substring(0, eq)).toLowerCase()
	if (SEARCH_PARAMS.indexOf(key) === -1 || eq === -1) {
		return ''
	}
	return decodeSafe(pair.substring(eq + 1).replace(/\+/g, ' ')).trim()
}

/**
 * How far down the page the visitor has scrolled, as a percentage.
 *
 * @param {number} scrollTop  Pixels scrolled.
 * @param {number} viewport   The viewport height.
 * @param {number} pageHeight The document height.
 * @return {number} 0 to 100.
 */
export function scrollPercent(scrollTop, viewport, pageHeight) {
	const scrollable = pageHeight - viewport
	if (scrollable <= 0) {
		return 100
	}
	return Math.max(0, Math.min(100, Math.round((scrollTop / scrollable) * 100)))
}

/**
 * Cut a queue into batches the collector accepts.
 *
 * @param {Array<object>} events The queued events.
 * @return {Array<Array<object>>} Batches of at most MAX_BATCH.
 */
export function chunk(events) {
	const out = []
	for (let i = 0; i < events.length; i += MAX_BATCH) {
		out.push(events.slice(i, i + MAX_BATCH))
	}
	return out
}

/**
 * The envelope for one batch, as the JSON string sendBeacon posts.
 *
 * @param {string}        portal  The portal slug, or ''.
 * @param {boolean}       consent The visitor's consent state.
 * @param {Array<object>} events  The events.
 * @return {string} The body.
 */
export function envelope(portal, consent, events) {
	const body = { consent: consent === true, events }
	if (portal) {
		body.portal = portal
	}
	return JSON.stringify(body)
}

/**
 * A random identifier for a client or a session, when the portal persists
 * one. Crypto when the platform has it, Math.random when it does not.
 *
 * @param {object} cryptoApi `window.crypto`, or undefined.
 * @return {string} 32 hex characters.
 */
export function randomId(cryptoApi) {
	if (cryptoApi && typeof cryptoApi.getRandomValues === 'function') {
		const bytes = new Uint8Array(16)
		cryptoApi.getRandomValues(bytes)
		let hex = ''
		for (let i = 0; i < bytes.length; i++) {
			hex += (bytes[i] < 16 ? '0' : '') + bytes[i].toString(16)
		}
		return hex
	}
	let fallback = ''
	while (fallback.length < 32) {
		fallback += Math.floor(Math.random() * 16).toString(16)
	}
	return fallback
}

/**
 * The id a form is reported under: the `data-portaliq-form` attribute,
 * else the form's id, name or action. Never a value from it.
 *
 * @param {object|null} form The form element: `{ getAttribute, id }`.
 * @return {string} The id, bounded, or ''.
 */
export function formIdOf(form) {
	if (!form || typeof form.getAttribute !== 'function') {
		return ''
	}
	const id = [
		form.getAttribute(FORM_ATTRIBUTE),
		form.id,
		form.getAttribute('name'),
		form.getAttribute('action'),
	].find(Boolean)
	return String(id || '').substring(0, 256)
}

/**
 * The id a field is reported under: its id, else its name. Never its
 * value, which this function does not read.
 *
 * @param {object|null} field The field element: `{ id, name, tagName }`.
 * @return {string} The id, bounded, or ''.
 */
export function fieldIdOf(field) {
	if (!field || !field.tagName) {
		return ''
	}
	if (!isReportedField(String(field.tagName).toUpperCase(), field)) {
		return ''
	}
	return boundedId(field)
}

/** The elements a field event may name. */
const REPORTED_FIELD_TAGS = ['INPUT', 'SELECT', 'TEXTAREA']

/** The input types that hold no answer, so no field event names them. */
const UNREPORTED_INPUT_TYPES = ['hidden', 'submit', 'button']

/**
 * @param {string} tag The field's tag, upper case.
 * @param {object} field The field element.
 * @return {boolean} Whether a field event may name it.
 */
function isReportedField(tag, field) {
	return (
		REPORTED_FIELD_TAGS.includes(tag)
		&& !(
			tag === 'INPUT'
			&& UNREPORTED_INPUT_TYPES.includes(String(field.type).toLowerCase())
		)
	)
}

/**
 * @param {object} field The field element.
 * @return {string} Its id, else its name, at most 256 characters, or ''.
 */
function boundedId(field) {
	return String(field.id || field.name || '').substring(0, 256)
}

/**
 * The custom dimension params to attach: `cd_<id>` for every declared id
 * that has a value. An id the portal did not declare is not sent, which
 * mirrors the collector's rule so nothing is posted to be stripped.
 *
 * @param {object} traffic The resolved `traffic` block.
 * @param {object} values  Id => value, as the page set them.
 * @return {object} The params.
 */
export function dimensionParams(traffic, values) {
	const declared = declaredDimensions(traffic)
	const out = {}
	if (!Array.isArray(declared) || !values) {
		return out
	}
	for (const dimension of declared) {
		addDimension(out, { dimension, values })
	}
	return out
}

/**
 * @param {object|null} traffic The resolved `traffic` block.
 * @return {unknown} The custom dimensions it declares, or none.
 */
function declaredDimensions(traffic) {
	return (traffic && traffic.customDimensions) || []
}

/**
 * Add one declared dimension's param when the page set a value for it.
 *
 * @param {object} out The params so far.
 * @param {{dimension: object|null, values: object}} entry The declared dimension and the page's values.
 * @return {void}
 */
function addDimension(out, entry) {
	const id = entry.dimension && entry.dimension.id
	if (!id || isUnset(entry.values[id])) {
		return
	}
	out[DIMENSION_PREFIX + id] = String(entry.values[id]).substring(0, 256)
}

/**
 * @param {unknown} value A dimension value.
 * @return {boolean} Whether it is empty, null or absent.
 */
function isUnset(value) {
	return value === '' || value === null || value === undefined
}

/**
 * decodeURIComponent that answers the input on a malformed sequence.
 *
 * @param {string} value The encoded value.
 * @return {string} The decoded value.
 */
function decodeSafe(value) {
	try {
		return decodeURIComponent(value)
	} catch {
		return value
	}
}

/**
 * The parameters of a `js_error` event (portal-traffic-reporting): the
 * message, the script's host and path WITHOUT its query string, the line,
 * the column, and a short hash of the stack. Never the stack itself,
 * which can carry a URL with a token in it, and never a query string,
 * which can carry anything.
 *
 * @param {object} error   The ErrorEvent-shaped object: message, filename, lineno, colno, error.
 * @return {object|null} The params, or null when there is nothing to report.
 */
export function errorParams(error) {
	if (!error) {
		return null
	}
	const message = String(error.message || '').substring(0, 256)
	const stack = stackOf(error)
	if (message === '' && stack === '') {
		return null
	}
	return errorReport(error, { message, stack })
}

/**
 * @param {object} error The ErrorEvent-shaped object.
 * @return {string} The error's stack, or ''.
 */
function stackOf(error) {
	return error.error && error.error.stack ? String(error.error.stack) : ''
}

/**
 * The params of a script error: its message, where it happened, and a hash
 * of the stack when there is one.
 *
 * @param {object} error The ErrorEvent-shaped object.
 * @param {{message: string, stack: string}} found The bounded message and the stack.
 * @return {object} The params.
 */
function errorReport(error, found) {
	const params = { message: found.message || 'Script error', ...errorPlace(error) }
	if (found.stack !== '') {
		params.stackHash = hashOf(found.stack)
	}
	return params
}

/**
 * @param {object} error The ErrorEvent-shaped object.
 * @return {{source: string, line: number, column: number}} The script, line and column.
 */
function errorPlace(error) {
	return {
		source: sourceOf(String(error.filename || '')),
		line: Number(error.lineno) || 0,
		column: Number(error.colno) || 0,
	}
}

/**
 * A script URL as host and path, query and fragment dropped.
 *
 * @param {string} url The script URL.
 * @return {string} `host/path`, or '' when there is none.
 */
function sourceOf(url) {
	if (url === '') {
		return ''
	}
	return withoutQuery(url)
		.replace(/^[a-z]+:\/\//i, '')
		.substring(0, 256)
}

/**
 * @param {string} url A URL.
 * @return {string} The URL without its query and fragment.
 */
function withoutQuery(url) {
	const cut = url.search(/[?#]/)
	return cut === -1 ? url : url.substring(0, cut)
}

/**
 * A short, stable hash of a string (FNV-1a, 32 bits, hex).
 *
 * @param {string} value The string.
 * @return {string} Eight hex characters.
 */
function hashOf(value) {
	let hash = 0x811c9dc5
	for (let i = 0; i < value.length; i++) {
		hash ^= value.charCodeAt(i)
		hash = Math.imul(hash, 0x01000193) >>> 0
	}
	return ('0000000' + hash.toString(16)).slice(-8)
}

/**
 * The viewport width buckets a heatmap sample is filed under, in pixels
 * (portal-traffic-experiments). A bucket, not the width: the width is
 * part of a fingerprint, the bucket is not.
 */
const WIDTH_BUCKETS = [480, 768, 1024, 1280, 1600]

/**
 * The in-site route a location represents: the `route` query parameter
 * the built-in renderer uses on the platform host, else the path. The
 * trailing slash is dropped so `/contact/` and `/contact` are one page.
 *
 * @param {string} location The page URL.
 * @return {string} The route, always with a leading slash.
 */
export function siteRoute(location) {
	const url = String(location || '')
	const route = routeParam(url)
	return normalisedRoute(route === '' ? pathOf(url) : route)
}

/**
 * @param {string} pair A `key=value` query pair.
 * @return {boolean} Whether it is the `route` parameter.
 */
function isRoutePair(pair) {
	return pair.indexOf('route=') === 0
}

/**
 * @param {string} url The page URL.
 * @return {string} Its first `route` query parameter, decoded, or ''.
 */
function routeParam(url) {
	const query = /\?([^#]*)/.exec(url)
	const pair = query ? query[1].split('&').find(isRoutePair) : undefined
	return pair ? decodeSafe(pair.substring(6)) : ''
}

/**
 * @param {string} url The page URL.
 * @return {string} Its path, or the URL without its query and fragment.
 */
function pathOf(url) {
	const path = /^[a-z]+:\/\/[^/?#]+([^?#]*)/i.exec(url)
	return path ? path[1] : url.replace(/[?#].*$/, '')
}

/**
 * @param {string} route A route as read.
 * @return {string} The route with a leading slash and without trailing ones.
 */
function normalisedRoute(route) {
	let normal = route
	if (normal === '' || normal.charAt(0) !== '/') {
		normal = '/' + normal
	}
	if (normal.length > 1) {
		normal = normal.replace(/\/+$/, '')
	}
	return normal === '' ? '/' : normal
}

/**
 * The running experiment on a route, or null (portal-traffic-experiments).
 * The first declared one wins when two claim the same page.
 *
 * @param {object} traffic The resolved `traffic` block.
 * @param {string} route   The current in-site route.
 * @return {object|null} The experiment.
 */
export function experimentFor(traffic, route) {
	const experiments = (traffic && traffic.experiments) || []
	if (!Array.isArray(experiments)) {
		return null
	}
	return experiments.find((experiment) => isRunningOn(experiment, route)) || null
}

/**
 * @param {object|null} experiment A declared experiment.
 * @param {string} route The current in-site route.
 * @return {boolean} Whether it runs on the route with more than one variant.
 */
function isRunningOn(experiment, route) {
	return (
		Boolean(experiment)
		&& experiment.status === 'running'
		&& siteRoute(String(experiment.page || '')) === route
		&& hasVariants(experiment)
	)
}

/**
 * @param {object} experiment A declared experiment.
 * @return {boolean} Whether it has more than one variant to pick from.
 */
function hasVariants(experiment) {
	return Array.isArray(experiment.variants) && experiment.variants.length > 1
}

/**
 * Pick a variant by weight, deterministically for one seed: the same
 * seed always lands on the same variant, which is what makes the pick
 * sticky. The seed is the experiment id plus the visitor's client id when
 * the portal persists one, else plus a random per page load.
 *
 * @param {Array<object>} variants The experiment's variants.
 * @param {string}        seed     The seed.
 * @return {object|null} The picked variant.
 */
export function pickVariant(variants, seed) {
	if (!Array.isArray(variants) || variants.length === 0) {
		return null
	}
	let total = 0
	for (let i = 0; i < variants.length; i++) {
		total += weightOf(variants[i])
	}
	const point = (parseInt(hashOf(String(seed)), 16) / 0x100000000) * total
	let at = 0
	for (let i = 0; i < variants.length; i++) {
		at += weightOf(variants[i])
		if (point < at) {
			return variants[i]
		}
	}
	return variants[variants.length - 1]
}

/**
 * A variant's weight: a positive number, else 1.
 *
 * @param {object} variant The variant.
 * @return {number} The weight.
 */
function weightOf(variant) {
	const weight = Number(variant && variant.weight)
	return weight > 0 && Number.isFinite(weight) ? weight : 1
}

/**
 * @param {object|null} traffic The resolved `traffic` block.
 * @return {boolean} Whether it is on and session recording is on for a site this app serves.
 */
function isRecordable(traffic) {
	return Boolean(
		traffic
		&& traffic.enabled === true
		&& traffic.sensitive
		&& recordsSessions(traffic),
	)
}

/**
 * @param {object} traffic The resolved `traffic` block, with `sensitive`.
 * @return {boolean} Whether session recording is on for a site this app serves.
 */
function recordsSessions(traffic) {
	return traffic.sensitive.sessionRecording === true && traffic.kind !== 'external'
}

/**
 * Whether the session recorder may run at all: the switch on, a site
 * this app serves (an external site's DOM is not ours to record), and
 * consent where the portal requires it (portal-traffic-experiments).
 *
 * @param {object}  traffic The resolved `traffic` block.
 * @param {boolean} consent The visitor's consent state.
 * @return {boolean} True when recording may start.
 */
export function mayRecord(traffic, consent) {
	if (!isRecordable(traffic)) {
		return false
	}
	return traffic.consentRequired !== true || consent === true
}

/**
 * The params of a `heat_click`: where on the document the click was, as
 * fractions, the viewport bucket, the element's tag and a short selector
 * with nothing in it that could name a person.
 *
 * @param {object} click The click: `{ pageX, pageY, target }`.
 * @param {object} size  The document: `{ width, height, viewport }`.
 * @return {object|null} The params, or null off the page.
 */
export function heatClickParams(click, size) {
	if (!click || !hasArea(size)) {
		return null
	}
	const at = positionOf(click, size)
	return at
		? {
				x: fourDecimals(at.x),
				y: fourDecimals(at.y),
				vw: widthBucket(size.viewport),
				tag: tagOf(click.target),
				selector: safeSelector(click.target),
			}
		: null
}

/**
 * @param {object} click The click: `{ pageX, pageY }`.
 * @param {object} size The document: `{ width, height }`.
 * @return {{x: number, y: number}|null} Where on the document, as fractions, or null off the page.
 */
function positionOf(click, size) {
	const x = Number(click.pageX) / size.width
	const y = Number(click.pageY) / size.height
	return isFraction(x) && isFraction(y) ? { x, y } : null
}

/**
 * @param {number} value A fraction.
 * @return {number} The fraction rounded to four decimals.
 */
function fourDecimals(value) {
	return Math.round(value * 10000) / 10000
}

/**
 * @param {object|null} size The document: `{ width, height }`.
 * @return {boolean} Whether it has a width and a height.
 */
function hasArea(size) {
	return Boolean(size) && size.width > 0 && size.height > 0
}

/**
 * @param {number} value A position as a fraction of the document.
 * @return {boolean} Whether it lies on the document.
 */
function isFraction(value) {
	return value >= 0 && value <= 1
}

/**
 * @param {object|null} target The clicked element.
 * @return {string} Its tag, lower case, at most 32 characters.
 */
function tagOf(target) {
	return String((target && target.tagName) || '')
		.toLowerCase()
		.substring(0, 32)
}

/**
 * The bucket a viewport width falls in.
 *
 * @param {number} width The viewport width.
 * @return {number} The bucket's upper bound, or 0 for wider than the last.
 */
export function widthBucket(width) {
	for (let i = 0; i < WIDTH_BUCKETS.length; i++) {
		if (Number(width) <= WIDTH_BUCKETS[i]) {
			return WIDTH_BUCKETS[i]
		}
	}
	return 0
}

/**
 * A short selector for an element: up to three ancestors of tag and
 * class names. No ids (an id is where a record number ends up), no
 * attributes, and no class that carries digits (a generated class can
 * carry one too).
 *
 * @param {object|null} element The element.
 * @return {string} The selector, at most 128 characters.
 */
export function safeSelector(element) {
	const parts = []
	let node = element
	while (node && node.nodeType === 1 && parts.length < 3) {
		parts.unshift(selectorPart(node))
		node = node.parentNode
	}
	return parts.join(' > ').substring(0, 128)
}

/**
 * @param {object} node An element.
 * @return {string} Its tag with up to two of its safe class names.
 */
function selectorPart(node) {
	const part = String(node.tagName || '').toLowerCase()
	const classes = safeClasses(node)
	return classes.length > 0 ? part + '.' + classes.join('.') : part
}

/**
 * @param {object} node An element.
 * @return {Array<string>} Up to two of its class names without digits.
 */
function safeClasses(node) {
	return String(classNameOf(node))
		.split(/\s+/)
		.filter((name) => name !== '' && !/\d/.test(name))
		.slice(0, 2)
}

/**
 * @param {object} node An element, an SVG one included.
 * @return {string} Its class attribute.
 */
function classNameOf(node) {
	return node.className && node.className.baseVal !== undefined
		? node.className.baseVal
		: node.className || ''
}

/**
 * The deepest scroll position as a fraction of the document.
 *
 * @param {number} scrollTop  Pixels scrolled.
 * @param {number} viewport   The viewport height.
 * @param {number} pageHeight The document height.
 * @return {number} 0 to 1, four decimals.
 */
export function scrollDepth(scrollTop, viewport, pageHeight) {
	if (!(pageHeight > 0)) {
		return 1
	}
	const seen = Math.min(
		pageHeight,
		Math.max(0, Number(scrollTop) || 0) + (Number(viewport) || 0),
	)
	return Math.round((seen / pageHeight) * 10000) / 10000
}

/**
 * The URL of a variant page, in the shape the current location uses: the
 * `route` query parameter replaced when the built-in renderer runs on
 * the platform host, else the path replaced. The rest of the query
 * (the portal, a campaign tag) travels along.
 *
 * @param {string} location  The current page URL.
 * @param {string} pageRoute The variant's in-site route.
 * @return {string} The URL to move to.
 */
export function variantUrl(location, pageRoute) {
	const url = String(location || '')
	const base = withoutQuery(url)
	const pairs = queryPairs(url)
	if (pairs.some(isRoutePair)) {
		const routed = 'route=' + encodeURIComponent(pageRoute)
		return withQuery(
			base,
			pairs.map((pair) => (isRoutePair(pair) ? routed : pair)),
		)
	}
	const origin = /^([a-z]+:\/\/[^/?#]+)/i.exec(base)
	return withQuery(origin ? origin[1] + pageRoute : pageRoute, pairs)
}

/**
 * @param {string} url A URL.
 * @return {Array<string>} Its query pairs, still encoded.
 */
function queryPairs(url) {
	const query = /\?([^#]*)/.exec(url)
	return query && query[1] !== '' ? query[1].split('&') : []
}

/**
 * @param {string} path A URL without a query.
 * @param {Array<string>} pairs The query pairs.
 * @return {string} The URL with the pairs as its query, when there are any.
 */
function withQuery(path, pairs) {
	return pairs.length > 0 ? path + '?' + pairs.join('&') : path
}

/**
 * Call `then` after every pushState and replaceState of the window's
 * history, for a client side router that never fires popstate on its own
 * navigation: the traffic client counts a page view, the recorder a
 * navigation. The original call runs first and its result is returned.
 *
 * @param {Window}   win  The window.
 * @param {function(): void} then What to run, in a timeout, after the change.
 * @return {void}
 *
 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-page-view-must-be-reported-by-the-client-never-inferred-from-a-server-side-read
 */
export function onHistoryChange(win, then) {
	const history = win.history
	if (!history) {
		return
	}
	;['pushState', 'replaceState'].forEach((method) => {
		const original = history[method]
		if (typeof original !== 'function') {
			return
		}
		history[method] = function () {
			const result = original.apply(this, arguments)
			win.setTimeout(then, 0)
			return result
		}
	})
}
