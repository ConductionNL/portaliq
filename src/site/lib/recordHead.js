// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own head over an open record (`recordHeads`): a status badge
// from one of the record's fields, a meta line and an intro, filled from the
// record, so a case page reads like the portal's board (rijkshuisstijl/PtCase:
// "In behandeling", "Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187",
// "Ingediend op 4 november 2026. U krijgt uiterlijk 30 december een besluit.").
// The app's page stays generic. Plain functions without Vue, so node tests them.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record

import { attachedActionsOf } from '../../shared/attachedActions.js'
import { fillTemplate } from '../components/mijn/template.js'

const NAMES_A_FIELD = /\{[A-Za-z_][A-Za-z0-9_]*\}/

/**
 * The words an entry carries for the page language, or its base language.
 *
 * @param {object} entry The head or button.
 * @param {string} locale The page language.
 * @return {object} The words, or {}.
 */
function translatedIn(entry, locale) {
	return langValue(entry.translations, locale) || {}
}

/**
 * The value a map holds for the page language, else for its base language.
 *
 * @param {object|undefined} map The values per language.
 * @param {string} locale The page language.
 * @return {unknown} The value, or undefined.
 */
function langValue(map, locale) {
	const lang = String(locale || '')
	return isObject(map) ? map[lang] || map[lang.split('-')[0]] : undefined
}

/**
 * A value as a string: '' when it is empty.
 *
 * @param {unknown} value The value.
 * @return {string} The string.
 */
function textOf(value) {
	return String(value || '')
}

/**
 * The words of a head in the page language: `translations[locale]` (or its
 * language) wins per word over the head's own.
 *
 * @param {object} head The head.
 * @param {string} locale The page language.
 * @return {{meta: string, intro: string}} The words.
 */
function wordsIn(head, locale) {
	const own = translatedIn(head, locale)
	const pick = (key) => String(own[key] || head[key] || '').trim()
	return {
		eyebrow: pick('eyebrow'),
		meta: pick('meta'),
		intro: pick('intro'),
		trailCurrent: pick('trailCurrent'),
		valueLabels: labelsIn(head, own),
	}
}

/**
 * The head's words for stored values, field by field, the page language's
 * words over the base ones: `{field: {value: word}}`.
 *
 * @param {object} head The head.
 * @param {object} own The head's words in the page language.
 * @return {Object<string, Object<string, string>>} The labels.
 */
function labelsIn(head, own) {
	const base = isObject(head.valueLabels) ? head.valueLabels : {}
	const local = isObject(own.valueLabels) ? own.valueLabels : {}
	const out = {}
	for (const field of new Set([...Object.keys(base), ...Object.keys(local)])) {
		out[field] = {
			...(isObject(base[field]) ? base[field] : {}),
			...(isObject(local[field]) ? local[field] : {}),
		}
	}
	return out
}

/**
 * The record with each labelled field's stored value replaced by its word
 * ("NL" as "Nederland"); a value without a word stays as stored.
 *
 * @param {object} record The record.
 * @param {Object<string, Object<string, string>>} labels The head's value labels.
 * @return {object} The record to fill from.
 */
function labelled(record, labels) {
	const out = { ...record }
	for (const [field, words] of Object.entries(labels || {})) {
		const value = record[field]
		if (typeof value !== 'string' && typeof value !== 'number') {
			continue
		}
		const word = words[String(value)]
		if (typeof word === 'string' && word.trim() !== '') {
			out[field] = word
		}
	}
	return out
}

/**
 * The portal's head for one record page: the first entry whose `collection`
 * is the page's record collection and whose `app` (when it names one) is the
 * contributing app, or null.
 *
 * @param {Array<object>|null} heads The portal's `recordHeads`.
 * @param {{app?: string, collection?: string}} where The contributing app and the record's collection.
 * @return {object|null} The entry.
 */
export function recordHeadFor(heads, where) {
	const collection = textOf(where?.collection)
	if (!Array.isArray(heads) || collection === '') {
		return null
	}
	return findHead(heads, { collection, app: textOf(where?.app) })
}

/**
 * The first head of the collection that names no app, or the given one.
 *
 * @param {Array<object>} heads The portal's `recordHeads`.
 * @param {{collection: string, app: string}} where The record's collection and the contributing app.
 * @return {object|null} The head.
 */
function findHead(heads, where) {
	const head = heads.find(
		(one) =>
			isObject(one)
			&& one.collection === where.collection
			&& forApp(one, where.app),
	)
	return head || null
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
 * Whether an entry names no app, or the given one.
 *
 * @param {{app?: string}} head The entry.
 * @param {string} app The contributing app.
 * @return {boolean}
 */
function forApp(head, app) {
	return !head.app || head.app === app
}

/**
 * One part of a line, filled from the record when it names a field.
 *
 * @param {string} part The part.
 * @param {{record: object, locale: string, moments?: Array<string>}} source The record, the page language and the fields written as a moment.
 * @return {string|undefined} The filled part.
 */
function filledPart(part, source) {
	const { record, locale, moments } = source
	if (!NAMES_A_FIELD.test(part)) {
		return part
	}
	return fillTemplate(`${part}.`, record, { locale, moments }).map((filled) =>
		filled.replace(/\.$/, ''),
	)[0]
}

/**
 * A line of parts joined by a middle dot, filled from a record: each part is
 * one "sentence", filled whole or left out whole when a field it names is
 * empty ("{identifier} · ingediend {startDate}"). Also the line under a case
 * row (blockLayout `line`).
 *
 * @param {string} line The line with `{field}` placeholders.
 * @param {object} record The record.
 * @param {string} locale The page language.
 * @param {Array<string>} [moments] The date-time fields written as a moment ("9 december, 11:20").
 * @return {string} The filled line, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function filledLine(line, record, locale, moments = []) {
	if (!isObject(record)) {
		return ''
	}
	return String(line || '')
		.split(' · ')
		.map((part) => part.trim())
		.filter(Boolean)
		.map((part) => filledPart(part, { record, locale, moments }))
		.filter((part) => typeof part === 'string' && part !== '')
		.join(' · ')
}

/**
 * A record value as trimmed text, when it is a string or number.
 *
 * @param {unknown} value The value.
 * @return {string} The text, or ''.
 */
function chipText(value) {
	return typeof value === 'string' || typeof value === 'number'
		? String(value).trim()
		: ''
}

/**
 * The portal's word for a value of a badge field (`badgeLabels`): a label,
 * or a label per language (the page language, else the first one given).
 *
 * @param {object} head The head.
 * @param {{field: string, value: string, locale: string}} what The field, its value and the page language.
 * @return {string} The word, or the value itself.
 */
function chipWord(head, what) {
	const word = head.badgeLabels?.[what.field]?.[what.value]
	if (typeof word === 'string' && word.trim() !== '') {
		return word.trim()
	}
	if (isObject(word)) {
		const picked = langValue(word, what.locale) || Object.values(word)[0]
		return typeof picked === 'string' && picked.trim() !== ''
			? picked.trim()
			: what.value
	}
	return what.value
}

/**
 * The chips over the title with what each reads: its words (`text`), its
 * field and its stored value, so the page can give every chip the look the
 * portal's tokens set for its field and value ({@link chipLook}).
 *
 * @param {object} head The head.
 * @param {object} record The record.
 * @param {string} locale The page language.
 * @return {Array<{text: string, field: string, value: string}>} The chips.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-show-several-chips-over-the-title
 * @spec openspec/changes/record-head-chip-looks/specs/portal-contribution-contract/spec.md#requirement-a-record-head-chip-may-take-its-look-from-the-portals-tokens
 */
function chipsOf(head, record, locale) {
	const fields = [
		head.badgeField,
		...(Array.isArray(head.badgeFields) ? head.badgeFields : []),
	].filter((field) => typeof field === 'string' && field !== '')
	return [...new Set(fields)]
		.map((field) => ({ field, value: chipText(record[field]) }))
		.filter((chip) => chip.value !== '')
		.map((chip) => ({ ...chip, text: chipWord(head, { ...chip, locale }) }))
}

/**
 * A token name part from a field or value: lower case, letters, digits and
 * dashes only (`awaiting_customer` reads `awaiting-customer`).
 *
 * @param {string} name The field or value.
 * @return {string} The part.
 */
function tokenPart(name) {
	return String(name ?? '')
		.toLowerCase()
		.replace(/[^a-z0-9-]+/g, '-')
		.replace(/^-+|-+$/g, '')
}

/**
 * The parts of a chip's look a field may set apart from the other chips,
 * each a token `--nldesign-website-record-badge-<field>-<part>` over the
 * head's own `--nldesign-website-record-badge-<part>`.
 */
const FIELD_PARTS = [
	'background',
	'border-width',
	'padding-inline',
	'font-family',
	'font-size',
	'font-weight',
	'letter-spacing',
	'text-transform',
	'mark-size',
	'mark-block-size',
	'mark-gap',
]

/**
 * A chip's look from the portal's tokens (board conduction/PtTicket: the
 * status as a hexagon and words in its colour, the priority and the app in
 * an outlined mono pill). Per value the colour of its mark and its words
 * (`--nldesign-website-record-badge-<value>-color`, `-<value>-text-color`,
 * else the tickets table's `--nldesign-website-table-badge-<value>-color`),
 * per field each part of {@link FIELD_PARTS} over the head-wide token.
 * The custom properties name only tokens, so unset ones leave the chip as
 * it was.
 *
 * @param {{field: string, value: string}} chip The chip.
 * @return {Record<string, string>} The custom properties.
 * @spec openspec/changes/record-head-chip-looks/specs/portal-contribution-contract/spec.md#requirement-a-record-head-chip-may-take-its-look-from-the-portals-tokens
 */
export function chipLook(chip) {
	const value = tokenPart(chip?.value)
	const field = tokenPart(chip?.field)
	const token = '--nldesign-website-record-badge'
	const look = {
		'--pq-chip-tone': `var(${token}-${value}-color, var(--nldesign-website-table-badge-${value}-color, currentColor))`,
		'--pq-chip-text': `var(${token}-${value}-text-color, var(--pq-chip-default-text))`,
	}
	for (const part of FIELD_PARTS) {
		look[`--pq-chip-${part}`] =
			`var(${token}-${field}-${part}, var(--pq-chip-default-${part}))`
	}
	return look
}

/**
 * The head over the open record, filled from it: `badge` (the value of its
 * `badgeField`), `badges` (every chip, `badgeField` first), `meta` (the meta line's parts joined with ` · `, a part
 * whose field is empty left out) and `intro` (its sentences, a sentence whose
 * field is empty left out); a field the head's `valueLabels` words reads as
 * that word ("NL" as "Nederland"). The head's `moments` fields read as a moment
 * ("9 december, 11:20") in both lines. Null without a record or when nothing is left.
 *
 * @param {object|null} head The portal's head for the page.
 * @param {object|null} record The open record.
 * @param {string} locale The page language.
 * @return {{badge: string, badges: Array<string>, chips: Array<object>, meta: string, intro: Array<string>}|null} The head to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */
export function filledHead(head, record, locale) {
	if (!head || !isObject(record)) {
		return null
	}
	const words = wordsIn(head, locale)
	const chips = chipsOf(head, record, locale)
	const badges = chips.map((chip) => chip.text)
	const shown = labelled(record, words.valueLabels)
	const moments = momentsOf(head)
	const meta = filledLine(words.meta, shown, locale, moments)
	const intro = fillTemplate(words.intro, shown, { locale, moments })
	const drawn = { badge: badges[0] || '', badges, chips, meta, intro }
	return drawnOrNull(withEyebrow(drawn, words))
}

/**
 * The fields a head writes as a moment (`moments`, board conduction/PtTicket:
 * "Gemeld door Fatima el Idrissi op 9 december, 11:20").
 *
 * @param {object} head The head.
 * @return {Array<string>} The field names.
 * @spec openspec/changes/record-head-moment/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-write-a-field-as-a-moment
 */
function momentsOf(head) {
	return Array.isArray(head.moments)
		? head.moments.filter((field) => typeof field === 'string')
		: []
}

/**
 * The drawn head with the head's fixed eyebrow, when it has one (board
 * commonground/PtEnvironment: "Omgeving en apps" over the title).
 *
 * @param {object} drawn The drawn head.
 * @param {{eyebrow: string}} words The head's words in the page language.
 * @return {object} The drawn head.
 * @spec openspec/changes/record-head-link-buttons/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-an-eyebrow-over-the-title
 */
function withEyebrow(drawn, words) {
	return words.eyebrow === '' ? drawn : { ...drawn, eyebrow: words.eyebrow }
}

/**
 * The drawn head, or null when it has nothing to draw.
 *
 * @param {object} drawn The drawn head.
 * @return {object|null} The head.
 */
function drawnOrNull(drawn) {
	return hasWords(drawn) ? drawn : null
}

/**
 * Whether a head has a badge, a meta line or an intro to draw.
 *
 * @param {{badge: string, meta: string, intro: Array<string>}} drawn The badge, the meta line and the intro sentences.
 * @return {boolean}
 */
function hasWords(drawn) {
	return (
		drawn.badge !== ''
		|| drawn.meta !== ''
		|| drawn.intro.length > 0
		|| Boolean(drawn.eyebrow)
	)
}

/**
 * Whether a button is an object whose action the page or the open record runs.
 *
 * @param {unknown} button The button.
 * @param {{actions: Array<string>, onRecord: Array<string>}} offered The actions the page's calls to action run and the row actions the open record offers.
 * @return {boolean}
 */
function isOffered(button, offered) {
	const action = textOf(button?.action)
	return (
		isObject(button)
		&& (offered.actions.includes(action) || offered.onRecord.includes(action))
	)
}

/**
 * One head button in the page language, not yet marked primary.
 *
 * @param {object} button The button.
 * @param {{i: number, locale: string, actions: Array<string>, onRecord: Array<string>}} where Its position, the page language, the actions the page's calls to action run and the row actions the open record offers.
 * @return {object} The button.
 */
function buttonIn(button, where) {
	const { i, locale, actions, onRecord } = where
	const own = translatedIn(button, locale)
	const action = String(button.action)
	return {
		key: `${button.action}:${i}`,
		action,
		label: String(own.label || button.label || '').trim(),
		preset: { ...presetOf(own, button) },
		primary: false,
		// An outlined button even when it is the first (`secondary`).
		secondary: button.secondary === true,
		// Runs a row action on the open record, not a call to action.
		row: !actions.includes(action) && onRecord.includes(action),
	}
}

/**
 * Whether a button opens an address instead of running an action.
 *
 * @param {unknown} button The button.
 * @return {boolean}
 */
function isLink(button) {
	return isObject(button) && !button.action && typeof button.href === 'string'
}

const SAFE_ADDRESS = /^(https:\/\/|\/(?!\/))[^\s"'<>]*$/

/**
 * An address with its `{field}` names filled from the record: '' when a
 * field is empty or the address is no site path or https address. A value
 * is placed URL-encoded, so it cannot leave its place in the address.
 *
 * @param {string} href The address.
 * @param {object|null} record The open record.
 * @return {string} The address, or ''.
 * @spec openspec/changes/record-head-link-buttons/specs/portal-contribution-contract/spec.md#requirement-a-record-head-button-may-open-an-address-filled-from-the-record
 */
export function filledAddress(href, record) {
	let missing = false
	const filled = String(href || '').replace(
		/\{([A-Za-z_][A-Za-z0-9_]*)\}/g,
		(whole, field) => {
			const value = isObject(record) ? record[field] : undefined
			const text =
				typeof value === 'string' || typeof value === 'number'
					? String(value).trim()
					: ''
			if (text === '') {
				missing = true
			}
			return encodeURI(text).replace(/[?#]/g, encodeURIComponent)
		},
	)
	return !missing && SAFE_ADDRESS.test(filled) ? filled : ''
}

/**
 * One link button in the page language, not yet marked primary; null when
 * its address cannot be filled.
 *
 * @param {object} button The button.
 * @param {{i: number, locale: string, record: object|null}} where Its position, the page language and the open record.
 * @return {object|null} The button.
 */
function linkIn(button, where) {
	const href = filledAddress(button.href, where.record)
	if (href === '') {
		return null
	}
	const own = translatedIn(button, where.locale)
	const label = String(own.label || button.label || '').trim()
	const secondary = button.secondary === true
	return { key: `link:${where.i}`, action: '', href, label, secondary }
}

/**
 * The preset fields of a button: the language's own, else the button's.
 *
 * @param {object} own The button's words in the page language.
 * @param {object} button The button.
 * @return {object} The preset, or {}.
 */
function presetOf(own, button) {
	if (isObject(own.preset)) {
		return own.preset
	}
	return isObject(button.preset) ? button.preset : {}
}

/**
 * The head's buttons in the page language (board rijkshuisstijl/PtCase:
 * "Vraag stellen", "Verzoek aanvullen"): each opens the call to action of
 * the page that runs its `action`, with its own label over the form and its
 * `preset` fields filled in. A language in `translations` wins per word. A
 * button whose action no call to action on the page runs is left out, so a
 * page that offers no write (a case read under a mandate) draws none.
 *
 * A button may also name a row action the open record offers (`rowActions`,
 * board conduction/PtTicket: "Zet op opgelost"): it runs that action on the
 * record, as the record's own row button would, and is marked `row`.
 *
 * A button with `href` in place of an action opens an address filled from
 * the open record; `headButtonsFor` passes that record.
 *
 * @param {object|null} head The portal's head for the page.
 * @param {string} locale The page language.
 * @param {Array<string>} actions The actions the page's calls to action run.
 * @param {Array<string>} [rowActions] The row actions the open record offers.
 * @return {Array<{key: string, action: string, label: string, preset: object, primary: boolean, row: boolean}>} The buttons, the first one primary.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
export function headButtons(head, locale, actions, rowActions = []) {
	return headButtonsFor(head, { locale, actions, rowActions })
}

/**
 * The row action a head button runs, named with the button's own label in the
 * page language, so the step it opens is headed as the button reads ("Mark as
 * resolved" in English, not the action's Dutch "Zet op opgelost").
 *
 * @param {object} button The head button, as `headButtons` draws it.
 * @param {object} action The row action it runs.
 * @return {object} The action, with the button's label when it has one.
 * @spec openspec/changes/head-step-language/specs/portal-contribution-contract/spec.md#requirement-the-step-a-record-head-button-opens-is-headed-in-the-page-language
 */
export function headStepAction(button, action) {
	const label = typeof button?.label === 'string' ? button.label.trim() : ''
	return label === '' ? action : { ...action, label }
}

/**
 * The head's buttons as `headButtons` draws them, with the open record for
 * a link button's address (board commonground/PtEnvironment).
 *
 * @param {object|null} head The portal's head for the page.
 * @param {{locale: string, actions: Array<string>, rowActions?: Array<string>, record?: object|null}} offered The page language, the actions the page's calls to action run, the row actions the open record offers and the open record.
 * @return {Array<object>} The buttons, the first one that is not secondary primary.
 * @spec openspec/changes/record-head-link-buttons/specs/portal-contribution-contract/spec.md#requirement-a-record-head-button-may-open-an-address-filled-from-the-record
 */
export function headButtonsFor(head, offered) {
	if (!Array.isArray(head?.buttons) || !Array.isArray(offered?.actions)) {
		return []
	}
	const where = offeredWhere(offered)
	return withPrimary(
		head.buttons
			.map((button, i) => oneButton(button, { ...where, i }))
			.filter((button) => button && button.label !== ''),
	)
}

/**
 * What the page offers, in the shape one button reads.
 *
 * @param {{locale: string, actions: Array<string>, rowActions?: Array<string>, record?: object|null}} offered What the page offers.
 * @return {{locale: string, actions: Array<string>, onRecord: Array<string>, record: object|null}} The same, row actions as `onRecord`.
 */
function offeredWhere(offered) {
	const onRecord = Array.isArray(offered.rowActions) ? offered.rowActions : []
	return {
		locale: offered.locale,
		actions: offered.actions,
		onRecord,
		record: offered.record || null,
	}
}

/**
 * One head button: a link, a call to action or row action the page offers,
 * else null.
 *
 * @param {object} button The button.
 * @param {{i: number, locale: string, actions: Array<string>, onRecord: Array<string>, record: object|null}} where Its position and what the page offers.
 * @return {object|null} The button.
 */
function oneButton(button, where) {
	if (isLink(button)) {
		return linkIn(button, where)
	}
	return isOffered(button, where) ? buttonIn(button, where) : null
}

/**
 * The buttons with the first one that is not secondary marked primary.
 *
 * @param {Array<object>} buttons The buttons.
 * @return {Array<object>} The buttons.
 */
function withPrimary(buttons) {
	const first = buttons.findIndex((one) => !one.secondary)
	return buttons.map((button, i) => ({ ...button, primary: i === first }))
}

/**
 * The actions another app (or the record's own app) attached to the open
 * record's collection (`attachedActions`, pipelinq's "Zet op opgelost" on
 * clientRequests) that apply to the record, as row actions a head button may
 * run (board conduction/PtTicket). Each keeps the app that answers it as
 * `actionApp`, so the forward goes through the row-action route with it and
 * the server proves the record first. An entry the record does not meet
 * (`rowWhen`) is left out.
 *
 * @param {object|null} collection The open record's collection.
 * @param {object|null} record The open record.
 * @return {Array<object>} The attached actions, each with `actionApp`.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
export function headAttachedActions(collection, record) {
	if (!collection || !record) {
		return []
	}
	return attachedActionsOf(collection, record).map((entry) => ({
		...entry,
		actionApp: entry.app,
		// The confirm step says the action's own words once it ran.
		...(typeof entry.successMessage === 'string' && entry.successMessage
			? { successText: entry.successMessage }
			: {}),
	}))
}

/**
 * The collection a detail card draws, without the attached actions a head
 * button already runs: board conduction/PtTicket draws "Zet op opgelost" once,
 * in the head, not again under the ticket's details. Another collection, or
 * one the head runs nothing of, is returned as it is.
 *
 * @param {object} collection The detail card's collection.
 * @param {string} headCollection The id of the open record's collection.
 * @param {Array<string>} headActions The action ids the head's buttons run.
 * @return {object} The collection to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
export function withoutHeadActions(collection, headCollection, headActions) {
	if (
		!collection
		|| !Array.isArray(collection.attachedActions)
		|| !headCollection
		|| collection.id !== headCollection
		|| !Array.isArray(headActions)
		|| headActions.length === 0
	) {
		return collection
	}
	const kept = collection.attachedActions.filter(
		(entry) => !headActions.includes(String(entry?.id || '')),
	)
	return kept.length === collection.attachedActions.length
		? collection
		: { ...collection, attachedActions: kept }
}

/**
 * Whether a link is an object with an in-site route ('/...', not '//...').
 *
 * @param {unknown} link The link.
 * @return {boolean}
 */
function isInSiteLink(link) {
	return (
		isObject(link)
		&& typeof link.route === 'string'
		&& link.route.startsWith('/')
		&& !link.route.startsWith('//')
	)
}

/**
 * A link's label in the page language, else its own.
 *
 * @param {object} link The link.
 * @param {string} locale The page language.
 * @return {string} The label.
 */
function linkLabel(link, locale) {
	return String(langValue(link.labels, locale) || link.label || '').trim()
}

/**
 * A head's `trail` or `foot` links in the page language: `{label, route}`,
 * the ones with both (record-head-trail-and-foot, board kvk/PtStatus).
 *
 * @param {object|null} head The head.
 * @param {'trail'|'foot'} key Which links.
 * @param {string} locale The page language.
 * @return {Array<{label: string, route: string}>} The links.
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
export function headLinks(head, key, locale) {
	const links = head && Array.isArray(head[key]) ? head[key] : []
	return links
		.filter(isInSiteLink)
		.map((link) => ({ label: linkLabel(link, locale), route: link.route }))
		.filter((link) => link.label !== '')
}

/**
 * The trail's last crumb, filled from the open record ("HR-2026-0412"), or ''.
 *
 * @param {object|null} head The head.
 * @param {object|null} record The open record.
 * @param {string} locale The page language.
 * @return {string} The crumb.
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
export function trailCurrentOf(head, record, locale) {
	if (!head || !record) {
		return ''
	}
	const words = wordsIn(head, locale)
	return filledLine(
		words.trailCurrent,
		labelled(record, words.valueLabels),
		locale,
	)
}
