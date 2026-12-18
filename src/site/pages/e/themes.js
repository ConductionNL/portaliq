// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The plain rules of a theme page (life-domain-theme-pages): what a theme
// gathers from the contributions, the validity of a product a resident holds,
// the running cases of the theme, and when an action is offered. No Vue, so
// the node specs run it as a plain script.
//
// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/specs/life-domain-themes/spec.md

import { routeForNav } from '../../../shared/portalNav.js'
import { formatTag } from '../../../shared/readingLanguage.js'
import { isEndpointRowAction } from '../../../shared/rowAction.js'
import { caseCard } from '../../components/mijn/cases.js'
import { plateWithDashes } from '../../lib/licencePlate.js'
import { runningCaseRows } from './themeCases.js'

export { runningCases, themeCaseCollections, themeCaseCounts } from './themeCases.js'
export { plateWithDashes } from '../../lib/licencePlate.js'

/** The most products the theme page shows before it links to the full list. */
export const PRODUCT_LIMIT = 3

/** Where a tagged collection goes on the theme page, by its kind; any other kind lists as tasks. */
const BUCKETS = { products: 'products', cases: 'cases' }

/** The states of a portal task that leave nothing to do. */
const DONE_TASK_STATES = ['completed', 'cancelled', 'terminated', 'closed']

/**
 * What a theme gathers: the tasks, products, cases and actions of every
 * contribution that tagged themselves with its slug. The server already
 * dropped tags the portal does not declare.
 *
 * @param {string} slug The theme.
 * @param {Array<object>} contributions The aggregate's contributions.
 * @return {{tasks: Array<object>, products: Array<object>, cases: Array<object>, actions: Array<object>}} Each entry carries its `app`.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t10
 */
export function gather(slug, contributions) {
	const out = { tasks: [], products: [], cases: [], actions: [] }
	for (const contribution of Array.isArray(contributions) ? contributions : []) {
		gatherFrom(out, { slug, contribution })
	}
	return out
}

/**
 * Adds one contribution's collections and actions of a theme to the gathered.
 *
 * @param {object} out The gathered buckets.
 * @param {{slug: string, contribution: object}} source The theme and one contribution.
 */
function gatherFrom(out, source) {
	const { slug, contribution } = source
	const app = String(contribution?.app || '')
	for (const collection of themed(contribution?.collections, slug)) {
		out[bucketOf(collection)].push({ app, collection })
	}
	for (const action of themed(contribution?.actions, slug)) {
		out.actions.push({ app, action })
	}
}

/**
 * The entries of a list that belong to a theme.
 *
 * @param {Array<object>|undefined} list Collections or actions.
 * @param {string} slug The theme.
 * @return {Array<object>} The entries tagged with the theme.
 */
function themed(list, slug) {
	return (list || []).filter((entry) => entry?.theme === slug)
}

/**
 * The bucket a collection is gathered into.
 *
 * @param {object} collection The collection.
 * @return {string} 'products', 'cases' or 'tasks'.
 */
function bucketOf(collection) {
	return BUCKETS[collection.kind] || 'tasks'
}

/**
 * The first ten characters of a date or date-time, as `YYYY-MM-DD`, or ''.
 *
 * @param {*} value The value.
 * @return {string} The day.
 */
function day(value) {
	const text = String(value ?? '').slice(0, 10)
	return /^\d{4}-\d{2}-\d{2}$/.test(text) ? text : ''
}

/**
 * Where a product stands: `upcoming` when it starts after today, `expired`
 * when its last day is before today, else `valid` (also without any dates).
 *
 * @param {object} row The product row.
 * @param {object} collection The products collection.
 * @param {string} today Today as `YYYY-MM-DD`.
 * @return {'valid'|'expired'|'upcoming'} The state.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
 */
export function productState(row, collection, today) {
	const from = day(row?.[collection?.validFromField])
	const until = day(row?.[collection?.validUntilField])
	if (from !== '' && from > today) {
		return 'upcoming'
	}
	if (until !== '' && until < today) {
		return 'expired'
	}
	return 'valid'
}

/**
 * The label of a meta field: its configured label, else its column's.
 *
 * @param {object} collection The products collection.
 * @param {string} field The meta field.
 * @return {string} The label, or ''.
 */
function metaLabel(collection, field) {
	// A label the app declares wins, also an empty one: that field stands in
	// the meta line without a label (the address on board ThemeOverview),
	// instead of after the schema's own title.
	const declared = collection.fieldConfigs?.[field]?.label
	if (typeof declared === 'string') {
		return declared
	}
	return (
		(collection.columns || []).find((column) => column.field === field)?.label
		|| ''
	)
}

/**
 * The meta parts of a product row: each meta field with a value, after its
 * label.
 *
 * @param {object} row The product row.
 * @param {object} collection The products collection.
 * @return {Array<string>} The parts.
 */
function metaParts(row, collection) {
	// The first and last day are written in words by the page itself ("in
	// effect since ...", "Valid until ..."), so a collection that also lists
	// them as meta fields does not get them twice (board ThemeOverview).
	const days = [collection?.validFromField, collection?.validUntilField]
	return (collection?.metaFields || [])
		.filter((field) => !days.includes(field))
		.map((field) => metaPart(row, { collection, field }))
		.filter(Boolean)
}

/**
 * Whether a field config holds a template with a `{value}` slot.
 *
 * @param {object} config The field's `fieldConfigs` entry.
 * @return {boolean} True when it has one.
 */
function hasValueTemplate(config) {
	return (
		typeof config?.template === 'string' && config.template.includes('{value}')
	)
}

/**
 * One meta field of a product row, after its label, or '' without a value.
 *
 * @param {object} row The product row.
 * @param {{collection: object, field: string}} meta The products collection and the meta field.
 * @return {string} The part.
 */
function metaPart(row, meta) {
	const { collection, field } = meta
	const value = String(row?.[field] ?? '').trim()
	if (value === '') {
		return ''
	}
	const config = collection.fieldConfigs?.[field] || {}
	const shown = shownValue(value, config)
	// A template writes the value inside its own words ("Nog {value}
	// bezoekersuren over", board ThemeOverview) in place of the label.
	if (hasValueTemplate(config)) {
		return config.template.replace('{value}', shown).trim()
	}
	return `${metaLabel(collection, field)} ${shown}`.trim()
}

/**
 * Whether a value is an amount in euros.
 *
 * @param {object} config The field's `fieldConfigs` entry.
 * @param {string} text The value as text.
 * @return {boolean} True for a finite number in an `eur` field.
 */
function isAmount(config, text) {
	return config?.format === 'eur' && text !== '' && Number.isFinite(Number(text))
}

/**
 * A field's value as the page writes it: a plate with its dashes, an
 * amount in euros ("€ 38,50"), anything else as it is.
 *
 * @param {unknown} value The value.
 * @param {object} config The field's `fieldConfigs` entry.
 * @param {string} [locale] The page language.
 * @return {string} The value to show.
 */
export function shownValue(value, config, locale = 'nl') {
	const text = String(value ?? '').trim()
	if (config?.format === 'nl-licence-plate') {
		return plateWithDashes(text)
	}
	if (isAmount(config, text)) {
		return new Intl.NumberFormat(formatTag(locale), {
			style: 'currency',
			currency: 'EUR',
		}).format(Number(text))
	}
	return text
}

/**
 * A product as the board draws it: title, tag, meta line and last day.
 *
 * @param {object} row The product row.
 * @param {{collection: object, today: string, format: (date: string) => string, t: (key: string, vars?: object) => string}} reading The products collection, today as `YYYY-MM-DD`, how a date is written for the reader, and the translator.
 * @return {{id: string, title: string, state: string, tag: string, meta: string, validUntil: string, validUntilDay: string}} The view; `validUntilDay` is the last day alone, for the card's right-hand column under its own label.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function productView(row, reading) {
	const { collection, today } = reading
	const state = productState(row, collection, today)
	const from = day(row?.[collection?.validFromField])
	const until = day(row?.[collection?.validUntilField])
	const meta = productMeta(row, { ...reading, state, from })
	const tag = productTag(state, { ...reading, from })
	return {
		...productIdentity(row, collection),
		state,
		tag,
		meta,
		validUntil: lastDayLine(until, reading),
		validUntilDay: until === '' ? '' : reading.format(until),
	}
}

/**
 * @param {object} row The product row.
 * @param {object} collection The products collection.
 * @return {{id: string, title: string}} The product's id and title.
 */
function productIdentity(row, collection) {
	const source = row ?? {}
	const title = firstDefined(
		source[collection?.titleField],
		source.title,
		source.name,
	)
	return { id: rowId(row), title }
}

/**
 * The first of some values that is neither null nor undefined, as text.
 *
 * @param {...unknown} values The values.
 * @return {string} The text, '' when none is set.
 */
function firstDefined(...values) {
	const found = values.find((value) => value !== undefined && value !== null)
	return String(found ?? '')
}

/**
 * The id of a row: its `id`, else its `uuid`.
 *
 * @param {object} row The row.
 * @return {string} The id, '' when none.
 */
function rowId(row) {
	return firstDefined(row?.id, row?.uuid)
}

/**
 * The meta line: the meta fields, and since when the product is in effect
 * once it is.
 *
 * @param {object} row The product row.
 * @param {{collection: object, format: (date: string) => string, t: (key: string, vars?: object) => string, state: string, from: string}} at The collection, the date format, the translator, the product's state and its first day.
 * @return {string} The line.
 */
function productMeta(row, at) {
	const parts = metaParts(row, at.collection)
	if (at.from !== '' && at.state !== 'upcoming') {
		parts.push(at.t('in effect since {date}', { date: at.format(at.from) }))
	}
	return parts.join(' · ')
}

/**
 * @param {string} state The product's state.
 * @param {{format: (date: string) => string, t: (key: string, vars?: object) => string, from: string}} at The date format, the translator and the product's first day.
 * @return {string} The tag the board draws for the state.
 */
function productTag(state, at) {
	const tags = {
		valid: at.t('Valid'),
		expired: at.t('Expired'),
		upcoming: at.t('Starts on {date}', { date: at.format(at.from) }),
	}
	return tags[state]
}

/**
 * @param {string} until The product's last day, or ''.
 * @param {{format: (date: string) => string, t: (key: string, vars?: object) => string}} reading The date format and the translator.
 * @return {string} The last-day line, or '' without a last day.
 */
function lastDayLine(until, reading) {
	return until === ''
		? ''
		: reading.t('Valid until {date}', { date: reading.format(until) })
}

/**
 * The products in the order the page shows them: valid first, then those that
 * have not started, expired last; each group in the order the app gave.
 *
 * @param {Array<object>} rows The product rows.
 * @param {object} collection The products collection.
 * @param {string} today Today as `YYYY-MM-DD`.
 * @return {Array<object>} A sorted copy.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
 */
export function sortedProducts(rows, collection, today) {
	const rank = { valid: 0, upcoming: 1, expired: 2 }
	return (Array.isArray(rows) ? rows : [])
		.map((row, index) => ({
			row,
			index,
			rank: rank[productState(row, collection, today)],
		}))
		.sort((a, b) => a.rank - b.rank || a.index - b.index)
		.map((entry) => entry.row)
}

/**
 * The "2 vergunningen" line.
 *
 * @param {number} count How many products.
 * @param {object} collection The products collection.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {string} The line.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
 */
export function countLine(count, collection, t) {
	const label = collection?.countLabel
	if (
		label
		&& typeof label.singular === 'string'
		&& typeof label.plural === 'string'
	) {
		return `${count} ${count === 1 ? label.singular : label.plural}`
	}
	return t('{count} in total', { count })
}

/**
 * How each `when` operator compares a row's value (as text) with the wanted one.
 *
 * @type {Object<string, function(string, unknown): boolean>}
 */
const WHEN_OPS = {
	eq: (value, wanted) => value === String(wanted),
	neq: (value, wanted) => value !== String(wanted),
	in: (value, wanted) =>
		Array.isArray(wanted) && wanted.map(String).includes(value),
}

/**
 * Whether an action's `when` holds for one row.
 *
 * @param {{field: string, op: string, value: *}|undefined} when The condition.
 * @param {object} row The row.
 * @return {boolean} True without a condition, or when the row satisfies it.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t06
 */
export function whenHolds(when, row) {
	if (!when || typeof when !== 'object') {
		return true
	}
	const value = String(row?.[when.field])
	const test = WHEN_OPS[when.op]
	return test ? test(value, when.value) : false
}

/**
 * The actions to offer: those without `when`, and those whose `when` holds for
 * at least one product the resident holds in the action's own collection.
 * A condition with no product to test against does not hold.
 *
 * @param {Array<{app: string, action: object}>} actions The theme's actions.
 * @param {Array<{app: string, collection: object, rows: Array<object>}>} products The theme's product collections with their rows.
 * @return {Array<{app: string, action: object}>} The actions to show.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t06
 */
export function offeredActions(actions, products) {
	return actions.filter(({ app, action }) => {
		if (!action.when) {
			return true
		}
		return products.some(
			(product) =>
				actsOn(app, action, product)
				&& product.rows.some((row) => whenHolds(action.when, row)),
		)
	})
}

/**
 * Whether an action acts on the rows of a product collection: an update of
 * the same register and schema, or a row action the collection names in its
 * `rowActions` (dossiq's "Kenteken wijzigen" is an endpoint row action).
 * Always of the collection's own app.
 *
 * @param {string} app The action's app.
 * @param {object} action The action.
 * @param {{app: string, collection: object}} product The product collection.
 * @return {boolean}
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function actsOn(app, action, product) {
	if (app !== product.app) {
		return false
	}
	const named =
		Array.isArray(product.collection?.rowActions)
		&& product.collection.rowActions.includes(action.id)
	return (
		named
		|| (action.register === product.collection?.register
			&& action.schema === product.collection?.schema)
	)
}

/**
 * The actions a product row offers: the theme's updates of the same app,
 * register and schema, and the endpoint row actions its collection names in
 * `rowActions`, each only where its `when` holds for the row.
 *
 * @param {object} row The product row.
 * @param {{app: string, collection: object}} product The product collection.
 * @param {Array<{app: string, action: object}>} actions The theme's actions.
 * @return {Array<object>} The actions.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
 */
export function rowActions(row, product, actions) {
	return actions
		.filter(
			({ app, action }) =>
				(action.type === 'update' || isEndpointRowAction(action))
				&& actsOn(app, action, product)
				&& whenHolds(action.when, row),
		)
		.map(({ action }) => action)
}

/**
 * The page the shell opens for a theme: a menu entry per theme with content.
 *
 * @param {Array<object>} themes The aggregate's `themes`.
 * @return {Array<{slug: string, title: string}>} The themes to list.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t04
 */
export function themesToList(themes) {
	return (Array.isArray(themes) ? themes : [])
		.filter(
			(theme) =>
				theme
				&& typeof theme.slug === 'string'
				&& typeof theme.title === 'string',
		)
		.map((theme) => ({ slug: theme.slug, title: theme.title }))
}

/**
 * The running cases of a cases collection as the ThemeOverview board draws
 * them: the title with a tag, one line under it with the case number and
 * whose turn it is, and on the right the day it is due by. When the case
 * waits on the resident (its turn value is one of `reading.yourTurn`) the
 * tag is the turn's words in the warning tone ("Wacht op u", the board's
 * amber pill) and the line leaves them out; otherwise the tag is the status
 * in the info tone, as the board card on "Mijn zaken" (`CaseCard.boardTag`).
 * When the collection's steps provider answered for the case, the line
 * names where it stands after its number ("Zaaknummer 2026-0061 · stap 2
 * van 4", board ThemeOverview).
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {object} collection The `cases` collection.
 * @param {{tr: (key: string, vars?: object) => string, locale: string, today: Date, yourTurn?: Array<string>, steps?: Record<string, Array<object>|null>}} reading The translator, the page language, today, the turn values at which the resident must act and the steps read per case id.
 * @return {Array<{id: string, title: string, status: string, tone: string, line: string, dueDay: string}>} The cases.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function themeCaseViews(rows, collection, reading) {
	return runningCaseRows(rows, collection).map((row) =>
		themeCaseView(row, { collection, reading }),
	)
}

/**
 * The line under a case's title: its number, where it stands, whose turn it is.
 *
 * @param {object} card The case card.
 * @param {{waits: boolean, tr: (key: string, vars?: object) => string}} turn Whether the case waits on the resident, and the translator.
 * @return {string} The line.
 */
function caseLine(card, turn) {
	const { waits, tr } = turn
	return [
		card.number ? `${card.numberLabel} ${card.number}` : '',
		card.position ? tr('step {current} of {total}', card.position) : '',
		waits ? '' : card.turn,
	]
		.filter((part) => typeof part === 'string' && part !== '')
		.join(' · ')
}

/**
 * The status and tone a case is drawn with.
 *
 * @param {object} card The case card.
 * @param {boolean} waits Whether the case waits on the resident.
 * @return {{status: string, tone: string}} The status and its tone.
 */
function turnShown(card, waits) {
	return waits
		? { status: card.turn, tone: 'warning' }
		: { status: card.status, tone: 'info' }
}

/**
 * One running case as the board draws it.
 *
 * @param {object} row The case row.
 * @param {{collection: object, reading: object}} context The `cases` collection and the reading, see `themeCaseViews`.
 * @return {object} The case view.
 */
function themeCaseView(row, context) {
	const { collection, reading } = context
	const id = rowId(row)
	const card = caseCard(row, collection, withSteps(reading, id))
	const waits = Boolean(card.yourTurn && card.turn)
	return {
		id,
		title: card.title,
		number: card.number || '',
		...turnShown(card, waits),
		line: caseLine(card, { waits, tr: reading.tr }),
		dueDay: card.dueDay,
	}
}

/**
 * The reading with the steps of one case in view.
 *
 * @param {object} reading The reading.
 * @param {string} id The case id.
 * @return {object} The reading, with `steps` for that case or null.
 */
function withSteps(reading, id) {
	return { ...reading, steps: reading?.steps?.[id] || null }
}

/**
 * Where each running case of the theme's cases collections stands: the
 * steps the collection's steps provider answers per case (board
 * ThemeOverview writes "stap 2 van 4" on the case line). Only running cases
 * of a collection that declares a provider are asked; a failed read is null.
 *
 * @param {{fetchSteps?: (collection: object, id: string) => Promise<object|null>}} api The portal api.
 * @param {Array<{collection: object, rows: Array<object>}>} entries The cases collections with their rows.
 * @return {Promise<Record<string, Array<object>|null>>} The steps per case id.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export async function themeCaseSteps(api, entries) {
	const steps = {}
	if (typeof api?.fetchSteps !== 'function') {
		return steps
	}
	const wanted = (entries || [])
		.filter((entry) => entry?.collection?.steps)
		.flatMap((entry) =>
			runningCaseRows(entry.rows, entry.collection)
				.map((row) => ({
					collection: entry.collection,
					id: String(row.id ?? row.uuid ?? ''),
				}))
				.filter(({ id }) => id !== ''),
		)
	await Promise.all(
		wanted.map(async ({ collection, id }) => {
			const answer = await Promise.resolve(
				api.fetchSteps(collection, id),
			).catch(() => null)
			steps[id] = Array.isArray(answer?.steps) ? answer.steps : null
		}),
	)
	return steps
}

/**
 * The heading of a theme's cases block: the label its cases collections
 * share, as the app declares it ("Mijn zaken over parkeren", board
 * ThemeOverview), or '' when they declare none or differ, so the page falls
 * back to its own "My cases".
 *
 * @param {Array<{collection: object}>} entries The gathered cases collections.
 * @return {string} The shared label, or ''.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function themeCasesHeading(entries) {
	const labels = new Set(
		(entries || []).map((entry) =>
			String(entry?.collection?.label ?? '').trim(),
		),
	)
	if (labels.size !== 1) {
		return ''
	}
	return [...labels][0]
}

/**
 * The first column of a render, or ''.
 *
 * @param {object} collection The collection.
 * @param {string} render The column render, such as `text` or `date`.
 * @return {string} Its field.
 */
function firstColumn(collection, render) {
	const column = (
		Array.isArray(collection?.columns) ? collection.columns : []
	).find((entry) => entry?.render === render && typeof entry.field === 'string')
	return column ? column.field : ''
}

/**
 * Which fields of a task collection name a task and give its day. A
 * collection that names no `titleFields` or `dueField` (the contract keeps
 * `dueField` on cases collections only) is read through its columns: the
 * first text column is the title, the first date column the day.
 *
 * @param {object} collection The task collection.
 * @return {{title: string, due: string}} The field names, '' for none.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function taskFields(collection) {
	const named = (key) =>
		Array.isArray(collection?.[key]) && typeof collection[key][0] === 'string'
			? collection[key][0]
			: ''
	return {
		title: named('titleFields') || firstColumn(collection, 'text') || 'title',
		due:
			(typeof collection?.dueField === 'string' && collection.dueField)
			|| firstColumn(collection, 'date'),
	}
}

/**
 * One task row's title, its line and its day value, as the theme page lists
 * it. The line is the values of the collection's `subtitleFields` that hold
 * text, joined by a comma, each inside its `fieldConfigs` template when it
 * has one and written by its `format`: dossiq names the case the request
 * belongs to and its number (`caseTitle`, `caseIdentifier`) and what a
 * payment asks (`amountDue`, format `eur`), so the row reads
 * "Parkeervergunning Lindelaan, zaak 2026-0061, € 38,50" under its title,
 * as board ThemeOverview draws the case under a task.
 *
 * @param {object} row The row.
 * @param {object} collection Its collection.
 * @param {string} [locale] The page language, for an amount.
 * @return {{title: string, sub: string, due: string}} The values; `due` is the raw date, '' when none.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function taskView(row, collection, locale = 'nl') {
	const fields = taskFields(collection)
	return {
		title: firstDefined(row?.[fields.title], row?.title, row?.name),
		sub: subtitleFieldsOf(collection)
			.map((field) => [field, row?.[field]])
			.filter(([, value]) => isSubtitleValue(value))
			.map(([field, value]) =>
				subtitlePart(value, { field, collection, locale }),
			)
			.join(', '),
		due: fields.due ? firstDefined(row?.[fields.due]) : '',
	}
}

/**
 * The subtitle fields a collection configures.
 *
 * @param {object} collection The collection.
 * @return {Array<string>} The fields.
 */
function subtitleFieldsOf(collection) {
	const fields = collection?.subtitleFields
	return Array.isArray(fields) ? fields : []
}

/**
 * Whether a subtitle field's value holds text or a number.
 *
 * @param {unknown} value The value.
 * @return {boolean} True when it can be written.
 */
function isSubtitleValue(value) {
	return (
		(typeof value === 'string' && value.trim() !== '')
		|| typeof value === 'number'
	)
}

/**
 * One subtitle value, inside its field's template when it has one.
 *
 * @param {unknown} value The value.
 * @param {{field: string, collection: object, locale: string}} subtitle The field, the collection and the page language.
 * @return {string} The part.
 */
function subtitlePart(value, subtitle) {
	const { field, collection, locale } = subtitle
	const config = collection?.fieldConfigs?.[field]
	const shown = shownValue(value, config, locale)
	// A template writes the value inside its own words: dossiq's case
	// number reads "zaak 2026-0061" (board ThemeOverview).
	return hasValueTemplate(config)
		? config.template.replace('{value}', shown).trim()
		: shown
}

/**
 * The in-site route of the page that starts an action: the page of the same
 * app whose blocks hold that action, as the overview's tiles open it. ''
 * when the app has no such page (an endpoint action that works on a product
 * row, such as "Kenteken wijzigen").
 *
 * @param {{app: string, action: object}} entry An offered action.
 * @param {Array<object>} contributions The aggregate's contributions.
 * @return {string} The route, such as `/mijn/dossiq/startParkeervergunningBewoners`.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function actionRoute(entry, contributions) {
	const id = String(entry?.action?.id || '')
	if (id === '') {
		return ''
	}
	const contribution = (Array.isArray(contributions) ? contributions : []).find(
		(candidate) => candidate?.app === entry.app,
	)
	const page = (contribution?.pages || []).find((candidate) =>
		(candidate?.blocks || []).some(
			(block) => block?.type === 'action' && block.action === id,
		),
	)
	return page?.id ? routeForNav({ contribution: { app: entry.app }, page }) : ''
}

/**
 * The one product an offered action without a start page works on: dossiq's
 * "Kenteken wijzigen" applies to the resident permit only (its `when`), so
 * its card can open the same form the permit's own button opens. null when
 * the action has a start page, or applies to none or to more than one row.
 *
 * @param {{app: string, action: object}} entry An offered action.
 * @param {Array<{app: string, collection: object, rows: Array<object>}>} products The theme's product collections with their rows.
 * @param {Array<object>} contributions The aggregate's contributions.
 * @return {{product: object, row: object, id: string}|null} The product collection, its row and the row's id.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function offerTarget(entry, products, contributions) {
	if (!entry?.action || actionRoute(entry, contributions) !== '') {
		return null
	}
	const held = (Array.isArray(products) ? products : []).flatMap((product) =>
		(product.rows || [])
			.filter((row) => rowActions(row, product, [entry]).length > 0)
			.map((row) => ({
				product,
				row,
				id: String(row?.id ?? row?.uuid ?? ''),
			})),
	)
	return held.length === 1 && held[0].id !== '' ? held[0] : null
}

/**
 * The offered actions in the board's order: those that start something new
 * (with a start page) before those that change what the resident holds,
 * each group in the order the apps declared them (board ThemeOverview:
 * "Parkeervergunning aanvragen" first, "Kenteken wijzigen" after).
 *
 * @param {Array<{app: string, action: object}>} offered The offered actions.
 * @param {Array<object>} contributions The aggregate's contributions.
 * @return {Array<{app: string, action: object}>} The same actions, reordered.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function startsFirst(offered, contributions) {
	const starts = (entry) => actionRoute(entry, contributions) !== ''
	return [
		...offered.filter((entry) => starts(entry)),
		...offered.filter((entry) => !starts(entry)),
	]
}

/**
 * The turn values at which a theme's case waits on the resident: those the
 * same app's `cases` blocks declare (`yourTurn`) over a collection that reads
 * the same register and schema as the theme collection. A theme collection
 * is the app's case list narrowed to the theme ("Mijn zaken over parkeren"
 * is "Mijn zaken" for Parkeren), so the app said it once already, on the
 * block that lists those cases.
 *
 * @param {{app: string, collection: object}} entry The theme collection.
 * @param {Array<object>} contributions The aggregate's contributions.
 * @return {Array<string>} The turn values, or [] when no block names any.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function themeYourTurn(entry, contributions) {
	if (!entry?.collection) {
		return []
	}
	const contribution = (Array.isArray(contributions) ? contributions : []).find(
		(candidate) => candidate?.app === entry.app,
	)
	const collections = contribution?.collections || []
	const sameData = (name) =>
		readsSameData(
			collections.find((candidate) => candidate?.id === name),
			entry.collection,
		)
	const pages = contribution?.pages || []
	return [...new Set(pages.flatMap((page) => turnValuesIn(page, sameData)))]
}

/**
 * The turn values the `cases` blocks of a page declare over the same data.
 *
 * @param {object} page The page.
 * @param {function(string): boolean} sameData Whether a collection reads the same data.
 * @return {Array<string>} The turn values.
 */
function turnValuesIn(page, sameData) {
	return (page?.blocks || [])
		.filter((block) => isTurnBlock(block, sameData))
		.flatMap((block) => block.yourTurn.map(String))
}

/**
 * Whether a collection reads the same register and schema as another.
 *
 * @param {object|undefined} target The collection to test.
 * @param {object} collection The theme collection.
 * @return {boolean} True when both read the same data.
 */
function readsSameData(target, collection) {
	return (
		Boolean(target)
		&& target.register === collection.register
		&& target.schema === collection.schema
	)
}

/**
 * Whether a block is a `cases` block with turn values over the same data.
 *
 * @param {object} block The block.
 * @param {function(string): boolean} sameData Whether a collection reads the same data.
 * @return {boolean} True when its `yourTurn` applies.
 */
function isTurnBlock(block, sameData) {
	return (
		block?.type === 'cases'
		&& Array.isArray(block.yourTurn)
		&& sameData(block.collection)
	)
}

/**
 * Whether a task belongs to a listed case and is not done.
 *
 * @param {object} task The task.
 * @param {Map<string, string>} titles The listed cases' lines by id.
 * @return {boolean} True for an open task of a listed case.
 */
function isOpenTaskOf(task, titles) {
	const object = firstDefined(task?.objectUuid, task?.object)
	return Boolean(task?.uuid) && titles.has(object) && !isDoneTask(task)
}

/**
 * Whether a portal task is in a state that leaves nothing to do.
 *
 * @param {object} task The task.
 * @return {boolean} True for a finished task.
 */
function isDoneTask(task) {
	return DONE_TASK_STATES.includes(String(task.state || '').toLowerCase())
}

/**
 * The in-site route of one row's own page: the record page of the same app
 * whose collection reads the same register and schema as the row's
 * collection (a theme's cases open on "Mijn zaken"'s case page). '' when
 * the app has no such page.
 *
 * @param {{app: string, collection: object}} entry The theme collection.
 * @param {string} id The row's id.
 * @param {Array<object>} contributions The aggregate's contributions.
 * @return {string} The route, such as `/mijn/dossiq/mijnZaken/<id>`.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function recordRoute(entry, id, contributions) {
	if (!id || !entry?.collection) {
		return ''
	}
	const contribution = (Array.isArray(contributions) ? contributions : []).find(
		(candidate) => candidate?.app === entry.app,
	)
	const collections = contribution?.collections || []
	const sameData = (name) => {
		const target = collections.find((candidate) => candidate?.id === name)
		return (
			Boolean(target)
			&& target.register === entry.collection.register
			&& target.schema === entry.collection.schema
		)
	}
	const page = (contribution?.pages || []).find((candidate) => {
		const record = candidate?.record || candidate?.records
		return typeof record?.collection === 'string' && sameData(record.collection)
	})
	return page?.id
		? `${routeForNav({ contribution: { app: entry.app }, page })}/${encodeURIComponent(id)}`
		: ''
}

/**
 * The resident's open portal tasks on the theme's running cases, as task
 * rows: a portal task (such as "Stuur een kopie van uw ID-bewijs") belongs to
 * a case by its `objectUuid`, not to a tagged collection, so the page lists it
 * under "Wat moet ik regelen" when its case is one of the theme's (board
 * ThemeOverview draws three tasks on the parking case, one of them that
 * upload). Its line is the case's title, as the app's own task rows show.
 *
 * @param {Array<object>|null} tasks The portal tasks (`fetchTasks().results`).
 * @param {Array<{id: string, title: string, number?: string}>} cases The theme's running cases.
 * @param {((key: string, vars?: object) => string)|null} tr The reader's translator; with it, a case number joins the line.
 * @return {Array<{key: string, uuid: string, title: string, sub: string, due: string}>} The rows; `due` is the raw date, '' when none.
 *
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function themePortalTasks(tasks, cases, tr = null) {
	// The case's title, and its number when the case has one and a translator
	// is given: "Parkeervergunning Lindelaan, zaak 2026-0061", the line the
	// apps' own task rows carry (board ThemeOverview).
	const line = (item) => {
		const title = String(item.title || '')
		const number = String(item.number || '')
		return number !== '' && typeof tr === 'function'
			? tr('{title}, case {number}', { title, number })
			: title
	}
	const titles = new Map(
		(Array.isArray(cases) ? cases : [])
			.filter((item) => item && item.id)
			.map((item) => [String(item.id), line(item)]),
	)
	return (Array.isArray(tasks) ? tasks : [])
		.filter((task) => isOpenTaskOf(task, titles))
		.map((task) => ({
			key: `portal-task:${task.uuid}`,
			uuid: String(task.uuid),
			title: String(task.displayTitle || task.title || ''),
			sub: titles.get(String(task.objectUuid ?? task.object)),
			due: typeof task.dueAt === 'string' ? task.dueAt.slice(0, 10) : '',
		}))
}
