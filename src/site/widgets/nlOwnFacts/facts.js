// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-record facts widget draws (client-environment-status task 2,
// REQ-CES-002): one of the visitor's own rows, as the facts a placement
// names. The rows come from the shell's subject-scoped read only, so a row
// of another organisation is never among them.

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { ownRecord } from '../ownData.js'

/** How a fact may write its value: an amount in euros, or a day in words. */
const RENDERS = ['currency', 'date']

/**
 * The facts a placement names, kept to what can be drawn: each needs a
 * field; the label is the page language's (`labels.<lang>`), else `label`,
 * else the field; a link label is kept only when it is text; `render` is
 * kept only when it is one this widget writes (`currency`, `date`).
 *
 * @param {unknown} fields The placement's `fields` prop.
 * @param {string} [locale] The page language, for `labels`.
 * @return {Array<{field: string, label: string, link: string, render: string}>} The facts.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function authoredFacts(fields, locale = '') {
	if (!Array.isArray(fields)) {
		return []
	}
	const language = textLanguage(locale, MIJN_LANGUAGES)
	return fields
		.filter(
			(entry) =>
				entry
				&& typeof entry.field === 'string'
				&& entry.field.trim() !== '',
		)
		.map((entry) => ({
			field: entry.field.trim(),
			label:
				textIn(entry.labels?.[language])
				|| textIn(entry.label)
				|| entry.field.trim(),
			link: typeof entry.link === 'string' ? entry.link.trim() : '',
			render: RENDERS.includes(entry.render) ? entry.render : '',
		}))
}

/**
 * A value as trimmed text when it is text, else ''.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function textIn(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * A value written the way a fact's `render` asks, in the page language:
 * "€ 1.340,00" or "3 maart 2026" on a Dutch page, "€1,340.00" or
 * "3 March 2026" on an English one. A value the render cannot read (not a
 * number, not a date) is written as plain text.
 *
 * @param {unknown} value The value.
 * @param {string} render `currency`, `date` or ''.
 * @param {string} [locale] The page language.
 * @return {string} The text.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function renderedFact(value, render, locale = '') {
	const tag = formatTag(locale, MIJN_LANGUAGES)
	if (render === 'currency') {
		const amount =
			typeof value === 'number'
				? value
				: typeof value === 'string' && value.trim() !== ''
					? Number(value)
					: Number.NaN
		if (Number.isFinite(amount)) {
			return new Intl.NumberFormat(tag, {
				style: 'currency',
				currency: 'EUR',
			}).format(amount)
		}
	}
	if (render === 'date' && typeof value === 'string' && value.trim() !== '') {
		const day = new Date(value)
		if (!Number.isNaN(day.getTime())) {
			return day.toLocaleDateString(tag, {
				day: 'numeric',
				month: 'long',
				year: 'numeric',
				timeZone: 'UTC',
			})
		}
	}
	return factText(value)
}

/**
 * The row the facts are about: the one the route names, else the only or
 * first of the visitor's own rows. A route naming a row that is not the
 * visitor's finds nothing, as for a row that does not exist (REQ-CES-001).
 *
 * @param {Array<object>|null} rows The visitor's rows.
 * @param {string} routeParam The id the route carries, or ''.
 * @return {object|null} The row, or null.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-client-sees-only-the-environments-of-the-organisation-they-act-for-req-ces-001
 */
export function factsRecord(rows, routeParam) {
	if (String(routeParam || '') !== '') {
		return ownRecord(rows, routeParam)
	}
	return Array.isArray(rows) && rows.length > 0 ? rows[0] : null
}

/**
 * Whether a value is an address a link may open: http or https only.
 *
 * @param {unknown} value The value.
 * @return {string} The address, or ''.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function linkHref(value) {
	if (typeof value !== 'string') {
		return ''
	}
	const text = value.trim()
	if (/^https?:\/\/[^\s]+$/i.test(text)) {
		return text
	}
	// A bare host such as `zuiddrecht.conduction.cloud` opens over https.
	if (/^[a-z0-9-]+(\.[a-z0-9-]+)+(\/\S*)?$/i.test(text)) {
		return `https://${text}`
	}
	return ''
}

/**
 * Draw a value as text: lists joined, objects by their name or title,
 * nothing for an empty value.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function factText(value) {
	if (value === null || value === undefined) {
		return ''
	}
	if (Array.isArray(value)) {
		return value
			.map(factText)
			.filter((text) => text !== '')
			.join(', ')
	}
	if (typeof value === 'object') {
		return factText(value.name ?? value.title ?? value.label ?? '')
	}
	return String(value).trim()
}

/**
 * The facts of a row as `DescriptionList` items. A fact whose value is
 * empty is left out, so the list never shows a label without a value; a
 * fact with a link label carries the address it opens.
 *
 * @param {object|null} row The row.
 * @param {Array<{field: string, label: string, link: string, render?: string}>} facts The facts.
 * @param {string} [locale] The page language, for a fact with a `render`.
 * @return {Array<{key: string, label: string, value: string, href: string, linkLabel: string, slot: boolean}>} The items.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function factItems(row, facts, locale = '') {
	if (!row || typeof row !== 'object') {
		return []
	}
	const items = []
	for (const fact of facts) {
		const value = fact.render
			? renderedFact(row[fact.field], fact.render, locale)
			: factText(row[fact.field])
		if (value === '') {
			continue
		}
		const href = fact.link !== '' ? linkHref(row[fact.field]) : ''
		items.push({
			key: fact.field,
			label: fact.label,
			value,
			href,
			linkLabel: href !== '' ? fact.link : '',
			slot: href !== '',
		})
	}
	return items
}
