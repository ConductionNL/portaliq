// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The accessibility statement page every portal serves at /toegankelijkheid
// (site-accessibility-statement REQ-SAS-002), without the page.
//
// The statement is generated on the server from the latest measurement and
// the recorded audit (`GET /api/content/accessibility`). This module names the
// route, puts the statement's link in the footer's legal strip, and turns the
// server's answer into the lines the page shows. It never raises a status:
// the status is the server's, and a missing one stays missing.
//
// Imports nothing, so tests/site-accessibility-statement.spec.mjs runs it as node.
// It is in the site entry, so it holds only the route and the footer link; the
// lines of the page itself live in statementLines.js, loaded with the page.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002

/** The in-site route of the statement, the same on every portal. */
export const STATEMENT_ROUTE = '/toegankelijkheid'

/**
 * Whether a route is the statement's.
 *
 * @param {string} route The in-site route.
 * @return {boolean}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 */
export function isStatementRoute(route) {
	return String(route || '').replace(/\/+$/, '') === STATEMENT_ROUTE
}

/**
 * The legal strip's links with the statement's link last, unless the footer
 * already links to it: in the strip, or in one of its link columns.
 *
 * @param {Array<{label: string, href: string}>} links The portal's legal links.
 * @param {string} label The link's text in the visitor's language.
 * @param {Array<{items?: Array<{link?: string}>}>} [columns] The footer's link columns.
 * @return {Array<{label: string, href: string}>}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 */
export function withStatementLink(links, label, columns = []) {
	const list = Array.isArray(links) ? links : []
	const present = linkedHrefs(list, columns).some(isStatementHref)
	return present ? list : [...list, { label, href: STATEMENT_ROUTE }]
}

/**
 * The links of a full-page sign-in's foot row. That page shows no footer, so
 * a legal link that lives in a footer column would be lost there: the row
 * takes the legal links plus the column that links the statement (the
 * portal's "about this website" column), and the statement's link last when
 * neither has it. Every link appears once.
 *
 * @param {Array<{label: string, href: string}>} links The portal's legal links.
 * @param {string} label The statement link's text in the visitor's language.
 * @param {Array<{items?: Array<{name?: string, link?: string}>}>} [columns] The footer's link columns.
 * @return {Array<{label: string, href: string}>}
 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
 */
export function signInFootLinks(links, label, columns = []) {
	const column = asArray(columns).find((menu) =>
		asArray(menu?.items).some((item) => isStatementHref(item?.link)),
	)
	const fromColumn = asArray(column?.items).map((item) => ({
		label: String(item?.name || ''),
		href: String(item?.link || ''),
	}))
	const seen = new Set()
	const merged = [...asArray(links), ...fromColumn].filter((item) => {
		if (!item.href || seen.has(item.href)) {
			return false
		}
		seen.add(item.href)
		return true
	})
	return withStatementLink(merged, label)
}

/**
 * @param {unknown} value A value.
 * @return {Array} The value when it is an array, else an empty array.
 */
function asArray(value) {
	return Array.isArray(value) ? value : []
}

/**
 * @param {Array<{href?: string}>} list The legal links.
 * @param {Array<{items?: Array<{link?: string}>}>} columns The footer's link columns.
 * @return {Array<string|undefined>} Every address the footer links to.
 */
function linkedHrefs(list, columns) {
	return [
		...list.map((item) => item?.href),
		...asArray(columns).flatMap((menu) =>
			asArray(menu?.items).map((item) => item?.link),
		),
	]
}

/**
 * @param {unknown} href A link address.
 * @return {boolean} True when it ends at the statement's route.
 */
function isStatementHref(href) {
	return String(href || '')
		.replace(/\/+$/, '')
		.endsWith(STATEMENT_ROUTE)
}

/**
 * The portal's own page at the statement's route, or null when it has none
 * and the generated statement shows. Any failed read counts as none, so the
 * statement never disappears behind an error.
 *
 * @param {() => Promise<object|null>} read Reads the CMS page at the route.
 * @return {Promise<object|null>}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 */
export async function authoredStatement(read) {
	try {
		return (await read()) || null
	} catch {
		return null
	}
}

/**
 * Whether the generated statement shows: on its route, once the read is
 * done, and only when the portal has no authored page there.
 *
 * @param {string} route The in-site route.
 * @param {{loading: boolean, authored: boolean}} state The read's state.
 * @return {boolean}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 */
export function showsGeneratedStatement(route, { loading, authored }) {
	return isStatementRoute(route) && !loading && !authored
}
