// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own words around the title of a page in the own area
// (`pageHeads`): an eyebrow above the h1 and a lede under it, as the client
// portal boards draw every page (conduction/PtDocuments "Je contract, de SLA,
// de verwerkersovereenkomst en elke factuur. Altijd de laatste versie.").
// A head may also carry buttons beside the title (`actions`, board
// commonground/PtTickets "Storing melden" and "Ticket aanmaken"), each opening
// a call to action of the page by its name.
// The app's page stays generic. Plain functions without Vue, so node tests them.

import { fillTemplate } from '../components/mijn/template.js'
import icons from './menuIcons.js'

/** The looks a head button may take; anything else is the secondary look. */
export const HEAD_ACTION_TONES = ['primary', 'secondary', 'danger']

/** A head button's icon: a Material Design Icons name, as a note's icon. */
const HEAD_ACTION_ICON = /^[A-Z][A-Za-z0-9]{0,63}$/

/**
 * The portal's head for a page: keyed by the entry's special section
 * (`inbox`, `details`) or its `app:page` key, in the page language
 * (`translations[locale]`, or its language, wins per word).
 *
 * @param {object|null} heads The portal's `pageHeads`.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @param {string} locale The page language.
 * @return {{eyebrow: string, lede: string, actions?: Array<{action: string, label: string, tone: string, icon?: string}>}|null}
 *   The words (and buttons, only when there are any), or null when the portal gives none.
 */
export function pageHeadFor(heads, entry, locale) {
	const head = headOf(heads, entry)
	if (!head) {
		return null
	}
	const own = ownWords(head, locale)
	const pick = (key) => String(own[key] || head[key] || '').trim()
	const words = { eyebrow: pick('eyebrow'), lede: pick('lede') }
	const actions = headActions(head.actions, locale)
	if (actions.length > 0) {
		words.actions = actions
	}
	const filled = filledWords(pick, head.rows)
	Object.assign(words, filled)
	return words.eyebrow || words.lede || actions.length > 0 || filled.rows
		? words
		: null
}

/**
 * The head's templates filled from the visitor's own rows (`filledTitle`,
 * `filledLede`) and the rows that fill them, only when the head names both
 * rows and a template.
 *
 * @param {(key: string) => string} pick A word of the head in the page language.
 * @param {unknown} rows The head's `rows`.
 * @return {{rows?: Array<{app: string, collection: string}>, filledTitle?: string, filledLede?: string}} The templates and rows.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
function filledWords(pick, rows) {
	const own = headRows(rows)
	const templates = {}
	for (const key of ['filledTitle', 'filledLede']) {
		if (pick(key) !== '') {
			templates[key] = pick(key)
		}
	}
	return own.length > 0 && Object.keys(templates).length > 0
		? { ...templates, rows: own }
		: {}
}

/** An app id and a collection id, as the server keeps them. */
const ROW_APP = /^[a-z][a-z0-9_-]{0,63}$/
const ROW_COLLECTION = /^[A-Za-z][A-Za-z0-9_-]{0,63}$/

/**
 * The collections whose first own row fills a head (board
 * commonground/PtInvoices: the contract for "€ 1.340 per maand", the
 * organisation for the billing e-mail): at most three, each an app and a
 * collection id.
 *
 * @param {unknown} rows The head's `rows`.
 * @return {Array<{app: string, collection: string}>} The collections.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
export function headRows(rows) {
	if (!Array.isArray(rows)) {
		return []
	}
	return rows
		.filter(isObject)
		.map((one) => ({
			app: String(one.app || '').trim(),
			collection: String(one.collection || '').trim(),
		}))
		.filter(
			(one) => ROW_APP.test(one.app) && ROW_COLLECTION.test(one.collection),
		)
		.slice(0, 3)
}

/**
 * The head's title and lede filled from the visitor's own rows: the first
 * row of each collection, an earlier collection winning a field both carry.
 * Each sentence of a template is filled whole or left out whole when a field
 * it names is empty; a template left without sentences gives ''.
 *
 * @param {{filledTitle?: string, filledLede?: string}|null} head The head as pageHeadFor gives it.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per collection of `head.rows`, in order.
 * @param {string} locale The page language.
 * @return {{title: string, lede: string}} The filled words, '' where nothing filled.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
export function filledHead(head, rowsPerCollection, locale) {
	const record = {}
	for (const rows of [...(rowsPerCollection || [])].reverse()) {
		const first = Array.isArray(rows) ? rows.find(isObject) : null
		Object.assign(record, first || {})
	}
	const fill = (template) =>
		template && Object.keys(record).length > 0
			? fillTemplate(template, record, { locale }).join(' ').trim()
			: ''
	return { title: fill(head?.filledTitle), lede: fill(head?.filledLede) }
}

/**
 * The head's buttons in the page language: each names the call to action it
 * opens (`action`) and its words (`label`, `labels[locale]` wins); a button
 * without either is left out. The look is `tone`, else secondary.
 *
 * @param {unknown} actions The head's `actions`.
 * @param {string} locale The page language.
 * @return {Array<{action: string, route?: string, label: string, tone: string, icon?: string}>} The buttons;
 *   a button without an action opens its `route`, a path of the site.
 */
export function headActions(actions, locale) {
	if (!Array.isArray(actions)) {
		return []
	}
	const lang = String(locale || '')
	return actions
		.filter(isObject)
		.map((one) => {
			const labels = isObject(one.labels) ? one.labels : {}
			const label = labels[lang] || labels[lang.split('-')[0]] || one.label
			return {
				...headTarget(one),
				label: String(label || '').trim(),
				tone: HEAD_ACTION_TONES.includes(one.tone) ? one.tone : 'secondary',
				// A Material Design Icons name drawn before the words (board
				// conduction/PtTickets: the arrow, the plus); none without one.
				...(HEAD_ACTION_ICON.test(String(one.icon || ''))
					? { icon: String(one.icon) }
					: {}),
			}
		})
		.filter((one) => (one.action !== '' || one.route) && one.label !== '')
}

/** A path of the site: one slash first, no scheme, no spaces, at most 200 characters. */
const HEAD_ROUTE = /^\/(?!\/)[^\s:]{0,199}$/

/**
 * What a head button opens: its call to action, else (board
 * commonground/PtInvoices "Pakket wijzigen") the page of the site its route
 * names.
 *
 * @param {object} one The button as given.
 * @return {{action: string, route?: string}} The action, empty with a route or with neither.
 */
function headTarget(one) {
	const action = String(one.action || '').trim()
	const route = action === '' ? headRoute(one.route) : ''
	return route !== '' ? { action, route } : { action }
}

/**
 * A head button's route: a path of the site, else empty.
 *
 * @param {unknown} route The button's `route`.
 * @return {string} The route, or empty.
 */
function headRoute(route) {
	const path = String(route || '').trim()
	return HEAD_ROUTE.test(path) ? path : ''
}

/**
 * The head the portal gives an entry: its special section, else its `app:page` key.
 *
 * @param {object|null} heads The portal's `pageHeads`.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @return {object|null} The head, or null.
 */
function headOf(heads, entry) {
	if (!isObject(heads) || !entry) {
		return null
	}
	const head = [entry.special, entry.key]
		.map((name) => heads[name || ''])
		.find(Boolean)
	return isObject(head) ? head : null
}

/**
 * Whether a value is a non-null object.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The head's words in the page language, or its base language, else none.
 *
 * @param {object} head The head.
 * @param {string} locale The page language.
 * @return {object} The words.
 */
function ownWords(head, locale) {
	const all = isObject(head.translations) ? head.translations : {}
	const lang = String(locale || '')
	return all[lang] || all[lang.split('-')[0]] || {}
}

/**
 * The SVG path of a head button's icon: empty when the button names none or
 * one the portal does not draw.
 *
 * @param {{icon?: string}|null} button The head button.
 * @return {string} The path data (24 by 24 viewBox).
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-carry-an-icon
 */
export function headIconPath(button) {
	const name = String(button?.icon || '')
	return Object.hasOwn(icons, name) ? icons[name] : ''
}

/**
 * Whether the page head opens a form kept behind a button: the block keeps
 * its form behind a button (`behindButton`) and a head button names the same
 * call to action. The block then draws no button of its own, so the page
 * offers it once (board conduction/PtTickets: "Nieuw ticket" sits beside the
 * title, not again under the tickets card).
 *
 * @param {object|null} block The action block.
 * @param {Array<string>} headActions The actions of the page head's buttons.
 * @return {boolean} True when the head opens it.
 * @spec openspec/changes/head-opens-behind-button/specs/portal-contribution-contract/spec.md#requirement-a-behind-button-form-whose-action-the-page-head-carries-draws-no-button-of-its-own
 */
export function headOpensBehindButton(block, headActions) {
	const action = String(block?.action || '')
	return (
		block?.behindButton === true
		&& action !== ''
		&& (Array.isArray(headActions) ? headActions : []).includes(action)
	)
}
