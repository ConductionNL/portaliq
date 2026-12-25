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
function line({ key, title, used, contracted, text }, tr) {
	if (used === null) {
		return null
	}
	if (contracted === null || contracted <= 0) {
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
	const share = used / contracted
	const percent = `${Math.round(share * 100)}%`
	return {
		key,
		title,
		figure: tr('{used} of {contracted}', {
			used: text(used),
			contracted: text(contracted),
		}),
		share: Math.min(1, share),
		percent,
		warning: share > WARNING_SHARE,
		words: {
			used: text(used),
			contracted: text(contracted),
			left: text(Math.max(0, contracted - used)),
			percent,
		},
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
		line(
			{
				key: 'users',
				title: tr('Users'),
				used: amount(environment.usersTotal),
				contracted: contractedOf(contracted, 'licences'),
				text: (value) => countText(value, locale),
			},
			tr,
		),
	].filter((item) => item !== null)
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
 * An authored text in the page language: `texts[language]` before `text`.
 *
 * @param {unknown} text The text in the site's own language.
 * @param {unknown} texts The texts per language.
 * @param {string} language The page language.
 * @return {string} The text, or ''.
 */
function textIn(text, texts, language) {
	const own =
		texts && typeof texts === 'object' && !Array.isArray(texts)
			? texts[language]
			: undefined
	const value = typeof own === 'string' && own.trim() !== '' ? own : text
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The note under one line (board commonground/PtStart, "8 licenties vrij"):
 * the placement's `notes[line.key]` as `{note, notes?, warning?, warnings?}`,
 * the warning text while the line is in the warning tone, else the note. The
 * placeholders `{used}`, `{contracted}`, `{left}` and `{percent}` take the
 * line's own figures; a note naming a figure the line does not have (no
 * contract, so nothing is left) is not drawn, never with a made-up number
 * (REQ-CES-011).
 *
 * @param {object} item The line, as usageLines gives it.
 * @param {unknown} notes The placement's notes per line key.
 * @param {string} language The page language.
 * @return {string} The note, or ''.
 * @spec openspec/changes/usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
 */
export function usageNote(item, notes, language) {
	const spec =
		notes && typeof notes === 'object' && !Array.isArray(notes)
			? notes[item?.key]
			: null
	if (!spec || typeof spec !== 'object') {
		return ''
	}
	const plain = textIn(spec.note, spec.notes, language)
	const warning = item.warning ? textIn(spec.warning, spec.warnings, language) : ''
	const template = warning || plain
	const words = item.words || {}
	let complete = true
	const note = template.replace(
		/\{(used|contracted|left|percent)\}/g,
		(match, name) => {
			if (words[name] === undefined) {
				complete = false
				return match
			}
			return words[name]
		},
	)
	return complete ? note : ''
}

/**
 * Whether a line's note says the warning itself, so the line draws no chip.
 *
 * @param {object} item The line.
 * @param {unknown} notes The placement's notes per line key.
 * @param {string} language The page language.
 * @return {boolean} Whether a warning note stands in for the chip.
 * @spec openspec/changes/usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
 */
export function warningNoted(item, notes, language) {
	if (!item?.warning) {
		return false
	}
	const spec =
		notes && typeof notes === 'object' && !Array.isArray(notes)
			? notes[item.key]
			: null
	return (
		!!spec
		&& typeof spec === 'object'
		&& textIn(spec.warning, spec.warnings, language) !== ''
		&& usageNote(item, notes, language) !== ''
	)
}

/**
 * The lines with their notes: `note`, and `warningNoted` when a warning note
 * stands in for the chip. A line whose notes say `warns: false` (licences that
 * may differ every month) never takes the warning tone.
 *
 * @param {Array<object>} lines The lines, as usageLines gives them.
 * @param {unknown} notes The placement's notes per line key.
 * @param {string} language The page language.
 * @return {Array<object>} The lines with `note` and `warningNoted`.
 * @spec openspec/changes/usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
 */
export function notedLines(lines, notes, language) {
	const table =
		notes && typeof notes === 'object' && !Array.isArray(notes) ? notes : {}
	return lines.map((line) => {
		const spec = table[line.key]
		const quiet = spec && typeof spec === 'object' && spec.warns === false
		const item = quiet ? { ...line, warning: false } : line
		return {
			...item,
			note: usageNote(item, notes, language),
			warningNoted: warningNoted(item, notes, language),
		}
	})
}
