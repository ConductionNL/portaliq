// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail field that holds what a record belongs to reads as a list of link
// rows: a title in bold with one line under it (board conduction/PtTicket
// 'Hoort bij': "OpenCatalogi 2.4.0" over "zuiddrecht.conduction.cloud"). The
// app asks for it in the field's config, `fieldConfigs.<field> = {format:
// 'links'}`, and fills the field with `[{kind, title, detail?}]`; it never
// sends an id. Where a row leads is the site's choice: the detail block's
// `kindRoutes` maps a kind to an in-site route, and a kind without a route
// reads as text.
//
// Imports plain modules only, so tests/link-rows.spec.mjs runs it as node.
//
// @spec openspec/changes/detail-link-rows/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows

import { fieldConfigOf } from './cells.js'

/** The most rows one field draws. */
const MAX_ROWS = 5

/** A kind: a short word, as a key of `kindRoutes`. */
const KIND = /^[a-z][A-Za-z0-9_-]{0,39}$/

/**
 * Whether the collection's config asks the field to read as link rows.
 *
 * @param {object} collection The collection.
 * @param {string} field The field.
 * @return {boolean}
 */
export function isLinkRowsFieldOf(collection, field) {
	return fieldConfigOf(collection, field)?.format === 'links'
}

/**
 * Whether a route is in this site: starts with one slash, not two, and holds
 * no backslash (browsers read '/\host' as '//host').
 *
 * @param {unknown} route The route.
 * @return {boolean}
 */
function inSite(route) {
	return (
		typeof route === 'string'
		&& route.startsWith('/')
		&& !route.startsWith('//')
		&& !route.includes('\\')
	)
}

/**
 * A block's `kindRoutes` kept to well-formed kinds with in-site routes.
 *
 * @param {unknown} routes The entry's `kindRoutes`.
 * @return {Object<string, string>} The kept routes (empty when none).
 */
export function kindRoutesIn(routes) {
	if (!routes || typeof routes !== 'object' || Array.isArray(routes)) {
		return {}
	}
	const kept = {}
	for (const [kind, route] of Object.entries(routes)) {
		if (KIND.test(kind) && inSite(route)) {
			kept[kind] = route
		}
	}
	return kept
}

/**
 * The text of a value, trimmed, or '' when it is no string.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function text(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The rows of one field: each with its kind, title, detail and the route its
 * kind has in this site (null without one). A row without a title, or that is
 * no object, is left out, so nothing raw reaches the page.
 *
 * @param {unknown} value The field's value.
 * @param {Object<string, string>} routes The block's kept `kindRoutes`.
 * @return {Array<{kind: string, title: string, detail: string, route: string|null}>}
 */
export function linkRowsOf(value, routes = {}) {
	if (!Array.isArray(value)) {
		return []
	}
	const rows = []
	for (const item of value) {
		if (rows.length >= MAX_ROWS) {
			break
		}
		if (!item || typeof item !== 'object' || Array.isArray(item)) {
			continue
		}
		const title = text(item.title)
		if (title === '') {
			continue
		}
		const kind = KIND.test(text(item.kind)) ? text(item.kind) : ''
		const route =
			kind !== '' && Object.hasOwn(routes, kind) && inSite(routes[kind])
				? routes[kind]
				: null
		rows.push({ kind, title, detail: text(item.detail), route })
	}
	return rows
}
