// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of the case cards and process steps: which cases a `cases`
// block shows, where a case stands ("Stap 2 van 4"), its answer date and
// whose turn it is. No Vue, so tests/mijn-cases.spec.mjs runs it as node.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002

import { dueValueOf } from '../../../shared/casePage.js'
import { caseStatus, caseTitle } from '../../../shared/myCases.js'
import { formatTag } from '../../../shared/readingLanguage.js'
import { isClosedCase } from './closedCase.js'
import { MIJN_LANGUAGES as CARRIED } from './languages.js'

export { isClosedCase }

/** How many cases a `cases` block shows when it declares no limit (design D4). */
export const DEFAULT_CASE_LIMIT = 4

/**
 * The cases a `cases` block shows: open ones only when it says `open`, else
 * the open ones before the closed ones (each in the order read), at most its
 * limit, and whether there are more.
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {object} block The block (`open`, `limit`).
 * @param {object} collection The collection.
 * @return {{rows: Array<object>, more: boolean}}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export function casesOnScreen(rows, block, collection) {
	const limit =
		Number.isInteger(block?.limit) && block.limit >= 1
			? block.limit
			: DEFAULT_CASE_LIMIT
	const all = (Array.isArray(rows) ? rows : []).filter(Boolean)
	const open = all.filter((row) => !isClosedCase(row, collection))
	const wanted =
		block?.open === true
			? open
			: [...open, ...all.filter((row) => isClosedCase(row, collection))]
	return { rows: wanted.slice(0, limit), more: wanted.length > limit }
}

/**
 * Where a case stands, from its steps: the current step's position, else
 * the step after the last done one, out of all steps. Null without steps.
 *
 * @param {Array<{state: string}>|null} steps The steps provider's answer.
 * @return {{current: number, total: number}|null}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export function stepPosition(steps) {
	const list = Array.isArray(steps) ? steps : []
	if (list.length === 0) {
		return null
	}
	const current = list.findIndex((step) => step?.state === 'current')
	if (current >= 0) {
		return { current: current + 1, total: list.length }
	}
	const done = list.filter((step) => step?.state === 'done').length
	return { current: Math.min(done + 1, list.length), total: list.length }
}

/**
 * @param {string} value An ISO date.
 * @return {Date|null} The day, null when it is empty or not a date.
 */
function validDay(value) {
	const date = value ? new Date(value) : null
	return date && !Number.isNaN(date.getTime()) ? date : null
}

/**
 * @param {Date} date A day.
 * @param {Date|undefined} today Today, the current moment when absent.
 * @return {boolean} Whether the day is in today's year.
 */
function isThisYear(date, today) {
	return date.getFullYear() === (today || new Date()).getFullYear()
}

/**
 * A day in words: "30 oktober", with the year when it is not this year's or
 * when `withYear` asks for it.
 *
 * @param {string} value An ISO date.
 * @param {Date} today Today.
 * @param {string} locale The page language.
 * @param {boolean} [withYear] Always name the year.
 * @return {string} The words, or '' for no date.
 */
export function dayInWords(value, today, locale, withYear = false) {
	const date = validDay(value)
	if (!date) {
		return ''
	}
	const options = { day: 'numeric', month: 'long' }
	if (withYear || !isThisYear(date, today)) {
		options.year = 'numeric'
	}
	return date.toLocaleDateString(formatTag(locale, CARRIED), options)
}

/**
 * Whose turn it is, in the words the collection gives the turn field's
 * value (`fieldConfigs.<turnField>.valueLabels`). '' when there are none:
 * a raw value is a code, not a sentence.
 *
 * @param {object} row The case row.
 * @param {object} collection The `cases` collection.
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export function turnSentence(row, collection) {
	const field = collection?.turnField
	if (!field) {
		return ''
	}
	return wordsFor(row?.[field], collection?.fieldConfigs?.[field]?.valueLabels)
}

/**
 * The words the labels give a value, or '' without them.
 *
 * @param {unknown} value The turn field's value.
 * @param {Record<string, string>|undefined} labels The field's value labels.
 * @return {string}
 */
function wordsFor(value, labels) {
	if (value === undefined || value === null || !labels) {
		return ''
	}
	const words = labels[String(value)]
	return typeof words === 'string' ? words : ''
}

/**
 * What a case card shows for one row.
 *
 * @param {object} row The case row.
 * @param {object} collection The `cases` collection, or null on "Mijn zaken".
 * @param {object} context The context.
 * @param {(key: string, vars?: object) => string} context.tr The translator.
 * @param {string} context.locale The page language.
 * @param {Date} context.today Today.
 * @param {Array<object>|null} [context.steps] The case's steps, when read.
 * @param {Array<string>} [context.yourTurn] The turn values at which the resident must act (the board card's tag).
 * @return {object} `{title, typeName, status, reference, number, numberLabel, due, dueDay, readyBy, turn, yourTurn, position, closed, outcome}`.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
 */
export function caseCard(
	row,
	collection,
	{ tr, locale, today, steps = null, yourTurn = [] },
) {
	const title = caseTitle(row)
	const closed = isClosedCase(row, collection)
	return {
		title,
		typeName: typeof row?._caseTypeName === 'string' ? row._caseTypeName : '',
		status: caseStatus(row),
		...referenceWords(referenceOf(row, title), tr),
		...dueWords(row, { collection, tr, locale, today }),
		turn: turnSentence(row, collection),
		yourTurn: isYourTurn(row, { collection, yourTurn }),
		position: positionWords(stepPosition(steps), tr),
		closed,
		outcome: closed ? outcomeLine(row, { tr, locale, today }) : '',
	}
}

/**
 * @param {string|undefined} reference The case's reference, when it has one.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{reference: string, number: string, numberLabel: string}} The words; `number` is the bare number for the board card, where "Zaak" is not repeated.
 */
function referenceWords(reference, tr) {
	return {
		reference: reference ? tr('Case {reference}', { reference }) : '',
		number: reference || '',
		numberLabel: reference ? tr('Case number') : '',
	}
}

/**
 * @param {{current: number, total: number}|null} position The step position.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {object|null} The position with its words, null without one.
 */
function positionWords(position, tr) {
	return position
		? { ...position, text: tr('Step {current} of {total}', position) }
		: null
}

/**
 * @param {object} row The case row.
 * @return {string} The result's public label, '' when unwritten.
 */
function resultOf(row) {
	return typeof row?.resultPublicLabel === 'string'
		? row.resultPublicLabel.trim()
		: ''
}

/**
 * How a closed case ended, for the line under a row's tag: its result in
 * words on the day it closed ("Verleend op 21 november"), the result alone
 * without a day, "Afgerond op 21 november" without a result, else ''.
 *
 * @param {object} row The case row.
 * @param {{tr: (key: string, vars?: object) => string, locale: string, today: Date}} context The translator, the page language and today.
 * @return {string} The line.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export function outcomeLine(row, { tr, locale, today }) {
	const result = resultOf(row)
	const date = dayInWords(row?.endDate, today, locale)
	if (result !== '' && date !== '') {
		return tr('{result} on {date}', { result, date })
	}
	if (result !== '') {
		return result
	}
	return date !== '' ? tr('Closed on {date}', { date }) : ''
}

/**
 * A case's reference or identifier, when it is not its title.
 *
 * @param {object} row The case row.
 * @param {string} title The case's title.
 * @return {string|undefined} The reference.
 */
function referenceOf(row, title) {
	return ['reference', 'identifier']
		.map((field) => row?.[field])
		.find(
			(value) =>
				typeof value === 'string' && value.trim() !== '' && value !== title,
		)
}

/**
 * The due day of a case in words, and the sentences that carry it. The legal
 * decision date is the due day when the case has one
 * (case-page-tasks-decision-dates-and-next-step).
 *
 * @param {object} row The case row.
 * @param {{collection: object|null, tr: (key: string, vars?: object) => string, locale: string, today: Date}} context The collection, the translator, the page language and today.
 * @return {{due: string, dueDay: string, readyBy: string}} The words.
 */
function dueWords(row, { collection, tr, locale, today }) {
	const dueDay = dayInWords(dueValueOf(row, collection), today, locale)
	return {
		due: dueDay ? tr('Answer by {date}', { date: dueDay }) : '',
		dueDay,
		readyBy: dueDay ? tr('ready by {date}', { date: dueDay }) : '',
	}
}

/**
 * Whether the case waits on the resident: its turn value is one of the
 * board card's turn values.
 *
 * @param {object} row The case row.
 * @param {{collection: object|null, yourTurn: Array<string>}} context The collection and the turn values at which the resident must act.
 * @return {boolean}
 */
function isYourTurn(row, { collection, yourTurn }) {
	const turnValue = collection?.turnField ? row?.[collection.turnField] : undefined
	return (
		Array.isArray(yourTurn)
		&& turnValue !== undefined
		&& turnValue !== null
		&& yourTurn.map(String).includes(String(turnValue))
	)
}

/**
 * The segments of a tile's step bar (case-tile-display): one per step, the
 * steps before the current one done; the current one `turn` when the
 * resident must act, else `current`; a closed case all done. None without a
 * position.
 *
 * @param {{position: ({current: number, total: number}|null), closed: boolean, yourTurn: boolean}} card The case card.
 * @return {Array<string>} The segment states (`done`, `current`, `turn`, `todo`).
 * @spec openspec/changes/archive/2026-12-06-case-tile-display/specs/portal-contribution-contract/spec.md#requirement-a-cases-block-may-draw-its-cases-as-tiles
 */
export function caseSegments(card) {
	const total = Number(card?.position?.total) || 0
	if (!isSegmentCount(total)) {
		return []
	}
	if (card.closed) {
		return Array.from({ length: total }, () => 'done')
	}
	const current = Math.min(Math.max(Number(card.position.current) || 1, 1), total)
	return Array.from({ length: total }, (unused, index) =>
		segmentState(index, current, card.yourTurn),
	)
}

/**
 * @param {number} total The number of steps.
 * @return {boolean} Whether a step bar is drawn for that many.
 */
function isSegmentCount(total) {
	return total > 0 && total <= 50
}

/**
 * @param {number} index The segment's place, from 0.
 * @param {number} current The current step, from 1.
 * @param {boolean} yourTurn Whether the resident must act.
 * @return {string} `done`, `turn`, `current` or `todo`.
 */
function segmentState(index, current, yourTurn) {
	if (index < current - 1) {
		return 'done'
	}
	if (index === current - 1) {
		return yourTurn ? 'turn' : 'current'
	}
	return 'todo'
}
