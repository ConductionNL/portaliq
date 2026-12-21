// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The "next step" card of the overview (board conduction/PtHome, "Volgende
 * stap"): a collection block with `display: "nextStep"` draws its first row
 * as one card with the block's label as eyebrow, the row's title and sub
 * line from the block's `rows` templates, and a link that opens the row
 * (`more`, "Bekijk het plan").
 */

import { subtitleOf, titled } from './displays.js'

/**
 * The block's word for a language: `<plural>[lang]`, else `<plural>[base]`,
 * else the plain field, '' without one.
 *
 * @param {object} block The block.
 * @param {string} field The field (`more`).
 * @param {string} locale The page language.
 * @return {string} The word.
 */
function wordOf(block, field, locale) {
	const lang = String(locale || '')
	const base = lang.split('-')[0]
	const per = block?.[`${field}s`]
	const own = per && typeof per === 'object' ? per[lang] || per[base] : undefined
	return String(
		(typeof own === 'string' && own.trim()) || block?.[field] || '',
	).trim()
}

/**
 * What the next-step card shows, or null without a row to show.
 *
 * @param {Array<object>} rows The block's rows, already kept by its `where`.
 * @param {object} block The block (`label`, `more`, `mores`).
 * @param {object} context `{layout, collection, locale, now}`: the block's rows layout (titleTemplate, subtitleTemplate), the collection, the page language and today.
 * @return {{row: object, eyebrow: string, title: string, text: string, more: string}|null} The card.
 * @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card
 */
export function nextStepOf(rows, block, context = {}) {
	const {
		layout = null,
		collection = null,
		locale = '',
		now = new Date(),
	} = context
	const row = (Array.isArray(rows) ? rows : []).find(
		(candidate) => candidate && typeof candidate === 'object',
	)
	if (!row) {
		return null
	}
	const rowsBlock = layout || {}
	return {
		row,
		eyebrow: String(block?.label || '').trim(),
		title: titled(row, rowsBlock, collection, locale),
		text: subtitleOf(row, rowsBlock, collection, locale, now),
		more: wordOf(block, 'more', locale),
	}
}
