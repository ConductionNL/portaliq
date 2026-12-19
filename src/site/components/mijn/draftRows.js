// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The resident's unfinished forms as rows of a `tasks` block whose portal
// layout says `drafts: true` (board frankendesk/PtOverview, Vraagt uw actie:
// "Maak uw aanvraag Uittreksel bevolkingsregister af", "Concept, opgeslagen op
// 30 november · 2 van 4 onderdelen ingevuld", the tag Concept).
//
// @spec openspec/specs/site-forms/spec.md#requirement-an-unfinished-form-says-how-far-it-got-req-fsr-006

import { formRoute } from '../forms/unfinished.js'
import { fullDay } from './documents.js'

/**
 * One row per live draft, oldest save first.
 *
 * @param {Array<object>} drafts The live drafts (`listDrafts()`).
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page language.
 * @return {Array<{id: string, title: string, meta: string, route: string, badge: {text: string, state: string}, buttonLabel: string}>}
 */
export function draftRows(drafts, tr, locale = 'nl') {
	if (!Array.isArray(drafts)) {
		return []
	}
	return drafts
		.filter((draft) => draft && draft.app && draft.action)
		.sort((a, b) =>
			String(a.updatedAt || '').localeCompare(String(b.updatedAt || '')),
		)
		.map((draft) => draftRow(draft, tr, locale))
}

/**
 * Whether a draft knows how many of its parts are filled in.
 *
 * @param {object} draft The draft.
 * @return {boolean} True with a positive part count and a done count.
 */
function knowsParts(draft) {
	return (
		Number.isInteger(draft.parts)
		&& draft.parts > 0
		&& Number.isInteger(draft.partsDone)
	)
}

/**
 * The meta line of one draft: when it was saved, and how far it got.
 *
 * @param {object} draft The draft.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {string} The meta text.
 */
function draftMeta(draft, tr, locale) {
	const day = fullDay(draft.updatedAt, locale).replace(/ \d{4}$/, '')
	const meta = [day ? tr('Draft, saved on {date}', { date: day }) : tr('Draft')]
	if (knowsParts(draft)) {
		meta.push(
			tr('{done} of {total} parts filled in', {
				done: draft.partsDone,
				total: draft.parts,
			}),
		)
	}
	return meta.join(' · ')
}

/**
 * The row of one draft.
 *
 * @param {object} draft The draft.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {object} The row.
 */
function draftRow(draft, tr, locale) {
	return {
		id: `draft:${draft.app}:${draft.action}`,
		title: tr('Finish your application {name}', {
			name: draft.label || draft.action,
		}),
		meta: draftMeta(draft, tr, locale),
		route: formRoute(draft),
		badge: { text: tr('Draft'), state: 'info' },
		buttonLabel: tr('Continue'),
	}
}
