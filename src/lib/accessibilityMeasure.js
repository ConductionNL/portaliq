/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The accessibility measurement on a portal's own page, without the widget
 * (site-accessibility-statement REQ-SAS-001 and REQ-SAS-003).
 *
 * The administrator's browser opens each page of the portal in a frame, runs
 * axe-core on the site root with the five rule sets the e2e suite uses, and
 * posts what it found. A page that does not load, cannot be framed or never
 * shows the site root is posted as NOT measured, with the reason, so it can
 * never read as a page without findings.
 *
 * WHY THIS MODULE IMPORTS NOTHING. The frame loader, axe-core and the
 * transport are handed in by `src/widgets/PortalAccessibility.vue`, so
 * `tests/accessibility-measure.spec.mjs` runs it as a plain node script, and
 * axe-core stays a lazy admin chunk that never enters the site entry.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */

/** The axe-core rule sets, the same five as tests/e2e/site-accessibility.spec.ts. */
export const AXE_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

/** The element axe-core measures inside each page. */
export const SITE_ROOT = '[data-testid=site-root]'

/** The impacts axe-core reports. */
const IMPACTS = ['minor', 'moderate', 'serious', 'critical']

/** How long an audit supports status A or B, in years. */
const AUDIT_YEARS = 3

/**
 * The axe-core version a published axe.min.js carries: its banner
 * (`/*! axe v4.13.0`), else its first `version="4.13.0"` assignment (the
 * bundled text loses the banner), or '' when it names neither.
 *
 * @param {string} source The file's text.
 * @return {string}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */
export function axeVersionOf(source) {
	const text = String(source || '')
	const match =
		/axe v(\d+\.\d+\.\d+)/.exec(text.slice(0, 200))
		|| /\.version\s*=\s*"(\d+\.\d+\.\d+)"/.exec(text.slice(0, 5000))
	return match ? match[1] : ''
}

/**
 * The address the frame loads for one site route: the site of this portal,
 * marked as a measurement so the server lets its own origin frame it.
 *
 * @param {string} siteBase The site's address (`/index.php/apps/portaliq/site`).
 * @param {string} slug The portal slug.
 * @param {string} route The site route.
 * @return {string}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */
export function frameAddress(siteBase, slug, route) {
	const query = new URLSearchParams({
		portal: String(slug || ''),
		route: String(route || '/'),
		measure: '1',
	})
	return `${siteBase}?${query.toString()}`
}

/**
 * The violations of one axe-core result, in the shape the server stores.
 *
 * @param {object} results What `axe.run()` resolved with.
 * @return {Array<object>} `{rule, impact, nodes, help, helpUrl}` per rule.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */
export function violationsOf(results) {
	const out = []
	for (const violation of results?.violations || []) {
		if (violation?.id && IMPACTS.includes(violation.impact)) {
			out.push(violationRow(violation))
		}
	}
	return out
}

/**
 * @param {object} violation One rule axe-core reports as failed.
 * @return {{rule: string, impact: string, nodes: number, help: string, helpUrl: string}} Its row.
 */
function violationRow(violation) {
	return {
		rule: String(violation.id),
		impact: violation.impact,
		nodes: Array.isArray(violation.nodes) ? violation.nodes.length : 0,
		help: String(violation.help || ''),
		helpUrl: String(violation.helpUrl || ''),
	}
}

/**
 * Measure one page. Every failure becomes a row with `measured: false` and
 * the reason in words; nothing here throws.
 *
 * @param {string} route The site route.
 * @param {object} deps The collaborators.
 * @param {(route: string) => Promise<object>} deps.open Loads the page in a frame
 *   and resolves with its site root element, or rejects with the reason.
 * @param {(root: object) => Promise<object>} deps.run Runs axe-core on the root.
 * @return {Promise<object>} The page row.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */
export async function measurePage(route, { open, run }) {
	let root
	try {
		root = await open(route)
	} catch (error) {
		return unmeasured(
			route,
			String(error?.message || 'The page could not be loaded.'),
		)
	}
	if (!root) {
		return unmeasured(route, 'The page showed no site content.')
	}
	return measureRoot(root, { route, run })
}

/**
 * Run axe-core on a loaded page.
 *
 * @param {object} root The page's site root element.
 * @param {{route: string, run: (root: object) => Promise<object>}} page The site route and the axe-core run.
 * @return {Promise<object>} The page row.
 */
async function measureRoot(root, page) {
	const { route, run } = page
	try {
		const results = await run(root)
		return { url: route, measured: true, violations: violationsOf(results) }
	} catch {
		return unmeasured(route, 'The measurement could not run on this page.')
	}
}

/**
 * @param {string} route The site route.
 * @param {string} reason Why it was not measured, in words.
 * @return {{url: string, measured: boolean, reason: string}} The page row.
 */
function unmeasured(route, reason) {
	return { url: route, measured: false, reason }
}

/**
 * Measure every page in turn and build the body the server stores.
 *
 * @param {Array<string>} routes The site routes.
 * @param {object} deps `open`, `run` (see measurePage), `axeVersion`, `theme`.
 * @param {(done: number, total: number) => void} [progress] Called after each page.
 * @return {Promise<object>} `{axeVersion, tags, theme, pages}`.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */
export async function measureRun(routes, deps, progress = () => {}) {
	const pages = []
	for (const route of routes || []) {
		pages.push(await measurePage(route, deps))
		progress(pages.length, routes.length)
	}
	return runSummary(deps, pages)
}

/**
 * @param {{axeVersion?: string, theme?: string}} deps The run's collaborators.
 * @param {Array<object>} pages The measured pages.
 * @return {{axeVersion: string, tags: string[], theme: string, pages: Array<object>}} The run.
 */
function runSummary(deps, pages) {
	return {
		axeVersion: String(deps.axeVersion || ''),
		tags: AXE_TAGS,
		theme: String(deps.theme || ''),
		pages,
	}
}

/**
 * Why an audit cannot back an A or B claim, or '' when it can or when the
 * claim is C or D. The server applies the same rule and refuses the save.
 *
 * @param {object} audit `{party, date, reportUrl, result}`.
 * @param {Date} today The clock.
 * @return {string} '', 'incomplete' or 'expired'.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-status-never-goes-beyond-the-evidence-req-sas-003
 */
export function auditProblem(audit, today) {
	if (!['A', 'B'].includes(String(audit?.result || ''))) {
		return ''
	}
	const audited = evidencedDay(audit, today)
	if (audited === null) {
		return 'incomplete'
	}
	return isExpired(audited, today) ? 'expired' : ''
}

/**
 * The day of an audit that names its evidence, or null when it names too
 * little or a day that is unreadable or still to come.
 *
 * @param {object} audit `{party, date, reportUrl, result}`.
 * @param {Date} today The clock.
 * @return {Date|null} The audit's day.
 */
function evidencedDay(audit, today) {
	const date = String(audit?.date || '').trim()
	if (!namesItsEvidence(audit, date)) {
		return null
	}
	const audited = new Date(`${date}T00:00:00Z`)
	return Number.isNaN(audited.getTime()) || audited > today ? null : audited
}

/**
 * @param {object} audit `{party, date, reportUrl, result}`.
 * @param {string} date Its date, trimmed.
 * @return {boolean} Whether it names who audited, an https report and a `YYYY-MM-DD` date.
 */
function namesItsEvidence(audit, date) {
	return (
		String(audit?.party || '').trim() !== ''
		&& /^https:\/\/\S+/.test(String(audit?.reportUrl || '').trim())
		&& /^\d{4}-\d{2}-\d{2}$/.test(date)
	)
}

/**
 * @param {Date} audited The audit's day.
 * @param {Date} today The clock.
 * @return {boolean} Whether the audit is older than the years it counts for.
 */
function isExpired(audited, today) {
	const limit = new Date(today.getTime())
	limit.setUTCFullYear(limit.getUTCFullYear() - AUDIT_YEARS)
	return audited < limit
}

/**
 * The widget's calls over an injected transport.
 *
 * @param {object} deps The collaborators.
 * @param {(url: string) => Promise<{data: object}>} deps.get GETs JSON.
 * @param {(url: string, body: object) => Promise<{data: object}>} deps.put PUTs JSON.
 * @param {(url: string, body: object) => Promise<{data: object}>} deps.post POSTs JSON.
 * @param {(path: string, params: object) => string} deps.url Builds an app url.
 * @return {object} `load`, `save`, `store`, each resolving `{ok, data, error}`.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
 */
export function createAccessibilityApi({ get, put, post, url }) {
	const path = (slug, tail = '') =>
		url('/api/portals/{slug}/accessibility' + tail, { slug })
	const call = async (send) => {
		try {
			const response = await send()
			return { ok: true, data: response.data, error: '' }
		} catch (error) {
			return {
				ok: false,
				data: null,
				error: String(error?.response?.data?.error || 'failed'),
			}
		}
	}
	return {
		load: (slug) => call(() => get(path(slug))),
		save: (slug, body) => call(() => put(path(slug), body)),
		store: (slug, run) => call(() => post(path(slug, '/measurements'), run)),
	}
}
