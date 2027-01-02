// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment usage block draws (client-environment-status
// task 2, REQ-CES-006): storage and users in use in one of the visitor's own
// environments, against what the contract holds. The in-use numbers come
// from stackiq's `clientEnvironments` row (`storageUsedBytes`, `usersTotal`);
// contracted storage and licences belong to the client's subscription
// (shillinq, design.md Q4), so the block reads them from a second, optional
// collection whose field names the placement gives. Without a contracted
// figure a line shows the number in use only: no share, no warning, never a
// made-up limit (REQ-CES-011). The rows come from the shell's subject-scoped
// read only (REQ-CES-001).

import { dateLocale } from '../../components/mijn/dates.js'
import { bigSize } from '../nlOwnBackups/backups.js'

/** Above this share of the contract a line takes the warning tone (REQ-CES-006). */
export const WARNING_SHARE = 0.9

/**
 * A row's id-like value as a string.
 *
 * @param {object} row The row.
 * @return {string} The id, or ''.
 */
function idOf(row) {
	return String(row?.id ?? row?.uuid ?? row?.['@self']?.id ?? '')
}

/**
 * The environment the block shows: the one the route names, else the first
 * row. A route naming an environment that is not the visitor's finds nothing.
 *
 * @param {Array<object>|null} rows The visitor's environment rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {object|null} The environment row.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
 */
export function usageEnvironment(rows, routeParam) {
	if (!Array.isArray(rows)) {
		return null
	}
	const own = rows.filter((row) => row && typeof row === 'object')
	const wanted = String(routeParam || '')
	const found = wanted === '' ? own[0] : own.find((row) => idOf(row) === wanted)
	return found ?? null
}

/**
 * A positive finite number, or null.
 *
 * @param {unknown} value The value.
 * @return {number|null} The number.
 */
function amount(value) {
	if (isBlank(value)) {
		return null
	}
	const number = Number(value)
	return Number.isFinite(number) && number >= 0 ? number : null
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is null, undefined or ''.
 */
function isBlank(value) {
	return value === null || value === undefined || value === ''
}

/**
 * @param {Array<object>} contractRows The visitor's subscription rows.
 * @param {object|null} environment The environment row.
 * @return {object|undefined} The environment's subscription row, else the only row.
 */
function contractRowOf(contractRows, environment) {
	const wanted = String(environment?.subscription ?? '')
	const rows = contractRows.filter((row) => row && typeof row === 'object')
	if (wanted !== '') {
		return rows.find((candidate) => idOf(candidate) === wanted)
	}
	return rows.length === 1 ? rows[0] : undefined
}

/**
 * The contracted figures: the subscription row whose `subscriptionField`
 * equals the environment's `subscription`, else the only row there is.
 *
 * @param {Array<object>|null} contractRows The visitor's subscription rows, or null when none is configured.
 * @param {object|null} environment The environment row.
 * @param {{storageField?: string, licencesField?: string}} fields The field names of the contracted figures.
 * @return {{storage: number|null, licences: number|null}} The contracted storage in bytes and licences.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
 */
export function contractedFigures(contractRows, environment, fields = {}) {
	const none = { storage: null, licences: null }
	if (!Array.isArray(contractRows) || contractRows.length === 0) {
		return none
	}
	const row = contractRowOf(contractRows, environment)
	if (!row) {
		return none
	}
	return {
		storage: figureIn(row, fields.storageField),
		licences: figureIn(row, fields.licencesField),
	}
}

/**
 * @param {object} row The subscription row.
 * @param {string|undefined} field The field's name.
 * @return {number|null} The contracted figure, null without a field.
 */
function figureIn(row, field) {
	return field ? amount(row[field]) : null
}

/**
 * A count in words with the grouping of the page language.
 *
 * @param {number} value The count.
 * @param {string} locale The page language.
 * @return {string} The words.
 */
function countText(value, locale) {
	return new Intl.NumberFormat(dateLocale(locale), {
		maximumFractionDigits: 0,
	}).format(value)
}

/**
 * One line of the block: in use against contracted, the share and the tone.
 *
 * @param {object} spec The line.
 * @param {string} spec.key The line's key.
 * @param {string} spec.title The line's title, translated.
 * @param {number|null} spec.used In use.
 * @param {number|null} spec.contracted Contracted.
 * @param {(value: number) => string} spec.text Writes a figure.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {object|null} The line, or null without an in-use figure.
 */
function line(spec, tr) {
	if (spec.used === null) {
		return null
	}
	if (spec.contracted === null || spec.contracted <= 0) {
		return bareLine(spec, tr)
	}
	return contractedLine(spec, tr)
}

/**
 * A line without a contracted figure: the number in use only (REQ-CES-011).
 *
 * @param {object} spec The line, as line() takes it.
 * @param {string} spec.key The line's key.
 * @param {string} spec.title The line's title, translated.
 * @param {number} spec.used In use.
 * @param {(value: number) => string} spec.text Writes a figure.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {object} The line.
 */
function bareLine({ key, title, used, text }, tr) {
	return {
		key,
		title,
		figure: tr('{used} in use', { used: text(used) }),
		share: null,
		percent: '',
		warning: false,
		words: { used: text(used) },
	}
}

/**
 * A contracted line's figures in words, for its figure and its note.
 *
 * @param {{used: number, contracted: number, text: (value: number) => string}} spec The figures and their writer.
 * @param {number} share In use as a share of the contract.
 * @return {{used: string, contracted: string, left: string, percent: string}} The words.
 */
function figuresIn({ used, contracted, text }, share) {
	return {
		used: text(used),
		contracted: text(contracted),
		left: text(Math.max(0, contracted - used)),
		percent: `${Math.round(share * 100)}%`,
	}
}

/**
 * A line against its contracted figure: the share, the percentage and the tone.
 *
 * @param {object} spec The line, as line() takes it.
 * @param {string} spec.key The line's key.
 * @param {string} spec.title The line's title, translated.
 * @param {number} spec.used In use.
 * @param {number} spec.contracted Contracted.
 * @param {(value: number) => string} spec.text Writes a figure.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {object} The line.
 */
function contractedLine({ key, title, used, contracted, text }, tr) {
	const share = used / contracted
	const words = figuresIn({ used, contracted, text }, share)
	return {
		key,
		title,
		figure: tr('{used} of {contracted}', words),
		share: Math.min(1, share),
		percent: words.percent,
		warning: share > WARNING_SHARE,
		words,
	}
}

/**
 * One contracted figure, null when there is none.
 *
 * @param {object|null} contracted The contracted figures.
 * @param {string} key The figure's key.
 * @return {number|null} The figure, or null.
 */
function contractedOf(contracted, key) {
	return contracted ? (contracted[key] ?? null) : null
}

/**
 * The block's lines: storage and users, each in use against the contract.
 *
 * @param {object|null} environment The environment row.
 * @param {{storage: number|null, licences: number|null}} contracted The contracted figures.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page language.
 * @return {Array<object>} The lines, storage first; a line without an in-use figure is left out.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
 */
export function usageLines(environment, contracted, tr, locale = 'nl') {
	if (!environment || typeof environment !== 'object') {
		return []
	}
	const users = line(
		{
			key: 'users',
			title: tr('Users'),
			used: amount(environment.usersTotal),
			contracted: contractedOf(contracted, 'licences'),
			text: (value) => countText(value, locale),
		},
		tr,
	)
	return [
		line(
			{
				key: 'storage',
				title: tr('Storage'),
				used: amount(environment.storageUsedBytes),
				contracted: contractedOf(contracted, 'storage'),
				text: (value) => bigSize(value, locale) || '0 GB',
			},
			tr,
		),
		users && {
			...users,
			words: { ...users.words, ...activeTodayWords(environment, locale) },
		},
	].filter((item) => item !== null)
}

/**
 * Today's active users as a figure of the users line, for its note ("{active} actief vandaag").
 *
 * @param {object} environment The environment row (`usersActiveToday`).
 * @param {string} locale The page language.
 * @return {{active?: string}} The figure; empty when the row has no count of today's active users.
 * @spec openspec/changes/usage-active-today/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
 */
function activeTodayWords(environment, locale) {
	const active = amount(environment.usersActiveToday)
	return active === null ? {} : { active: countText(active, locale) }
}

/**
 * The address the extend link opens: a path on this site or an http(s) address, else ''.
 *
 * @param {unknown} href The authored address.
 * @return {string} The address.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
 */
export function extendHref(href) {
	const value = typeof href === 'string' ? href.trim() : ''
	if (/^\/(?!\/)/.test(value) || /^https?:\/\//i.test(value)) {
		return value
	}
	return ''
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is a plain object.
 */
function isPlain(value) {
	return !!value && typeof value === 'object' && !Array.isArray(value)
}

/**
 * @param {unknown} value A value.
 * @return {string} The trimmed string, or ''.
 */
function words(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * An authored text in the page language: `texts[language]` before `text`.
 *
 * @param {{text: unknown, texts: unknown}} authored The text and its texts per language.
 * @param {string} language The page language.
 * @return {string} The text, or ''.
 */
function textIn({ text, texts }, language) {
	const own = isPlain(texts) ? words(texts[language]) : ''
	return own || words(text)
}

/**
 * One line's notes in the page language: `{quiet, note, warning}` from the
 * placement's `{note, notes?, warning?, warnings?, warns?, figure?, figures?}`.
 *
 * @param {unknown} spec The placement's notes of the line.
 * @param {string} language The page language.
 * @return {{quiet: boolean, note: string, warning: string, figure: string}} The notes.
 */
function lineTexts(spec, language) {
	if (!isPlain(spec)) {
		return { quiet: false, note: '', warning: '', figure: '' }
	}
	return {
		quiet: spec.warns === false,
		note: textIn({ text: spec.note, texts: spec.notes }, language),
		warning: textIn({ text: spec.warning, texts: spec.warnings }, language),
		figure: textIn({ text: spec.figure, texts: spec.figures }, language),
	}
}

/**
 * A note with the line's figures filled in; '' when it names a figure the
 * line does not have, never a made-up number (REQ-CES-011).
 *
 * @param {string} template The note.
 * @param {object} figures The line's figures in words.
 * @return {string} The note, or ''.
 */
function filled(template, figures) {
	const names = template.match(/\{(used|contracted|left|percent|active)\}/g) || []
	if (names.some((name) => figures[name.slice(1, -1)] === undefined)) {
		return ''
	}
	return names.reduce(
		(text, name) => text.split(name).join(figures[name.slice(1, -1)]),
		template,
	)
}

/**
 * The line's figure in the placement's own words (board conduction/PtEnvironment,
 * "212 van 250 licenties"), else the figure the line has.
 *
 * @param {object} line The line, as usageLines gives it.
 * @param {string|undefined} template The figure text, or '' / undefined.
 * @return {string} The figure.
 * @spec openspec/changes/usage-line-columns/specs/client-environment-status/spec.md#requirement-the-usage-widget-may-draw-its-lines-side-by-side
 */
function ownFigure(line, template) {
	return filled(template || '', line.words || {}) || line.figure
}

/**
 * One line with its note (board commonground/PtStart, "8 licenties vrij"):
 * the warning text while the line is almost full, which then stands in for
 * the chip (`warningNoted`), else the plain note. `warns: false` keeps the
 * line out of the warning tone. A `figure` text replaces the line's figure
 * (board conduction/PtEnvironment, "212 van 250 licenties"), filled the same
 * way; one that names a figure the line does not have leaves the figure as is.
 *
 * @param {object} line The line, as usageLines gives it.
 * @param {{quiet: boolean, note: string, warning: string, figure?: string}} texts The line's notes.
 * @return {object} The line with `note` and `warningNoted`.
 * @spec openspec/changes/archive/2026-12-26-usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
 * @spec openspec/changes/usage-line-columns/specs/client-environment-status/spec.md#requirement-the-usage-widget-may-draw-its-lines-side-by-side
 */
export function notedLine(line, texts) {
	const warning = line.warning && !texts.quiet
	const figures = line.words || {}
	const warned = warning ? filled(texts.warning, figures) : ''
	return {
		...line,
		figure: ownFigure(line, texts.figure),
		warning,
		note: warned || filled(texts.note, figures),
		warningNoted: warned !== '',
	}
}

/**
 * How the widget lays out its lines: `columns` side by side, each with its
 * figure beside its title and no percentage (board conduction/PtEnvironment),
 * else `list`, one line under the other (board commonground/PtStart).
 *
 * @param {unknown} display The placement's display.
 * @return {'list'|'columns'} The layout.
 * @spec openspec/changes/usage-line-columns/specs/client-environment-status/spec.md#requirement-the-usage-widget-may-draw-its-lines-side-by-side
 */
export function usageDisplay(display) {
	return display === 'columns' ? 'columns' : 'list'
}

/**
 * The lines with their notes, from the placement's `notes` per line key.
 *
 * @param {Array<object>} lines The lines, as usageLines gives them.
 * @param {{notes: unknown, language: string}} placement The placement's notes and the page language.
 * @return {Array<object>} The lines with `note` and `warningNoted`.
 * @spec openspec/changes/archive/2026-12-26-usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
 */
export function notedLines(lines, { notes, language }) {
	const table = isPlain(notes) ? notes : {}
	return lines.map((item) => notedLine(item, lineTexts(table[item.key], language)))
}
