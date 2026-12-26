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
 * A trimmed text, '' for anything else.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function textOf(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The link under the card in the page language: `mores[lang]`, else
 * `mores[base]`, else `more`, '' without one.
 *
 * @param {object} block The block (`more`, `mores`).
 * @param {string} locale The page language.
 * @return {string} The link text.
 */
function moreOf(block, locale) {
	const lang = String(locale || '')
	const per = block?.mores && typeof block.mores === 'object' ? block.mores : {}
	return (
		textOf(per[lang]) || textOf(per[lang.split('-')[0]]) || textOf(block?.more)
	)
}

/**
 * The first row that is an object, or null.
 *
 * @param {unknown} rows The rows.
 * @return {object|null} The row.
 */
function firstRowOf(rows) {
	const list = Array.isArray(rows) ? rows : []
	return list.find((row) => row && typeof row === 'object') || null
}

/**
 * The card's title and sentence, filled from the row by the block's rows
 * layout. A value left out of the context takes the helpers' own default.
 *
 * @param {object} row The row.
 * @param {object} context `{layout, collection, locale, now}`.
 * @return {{title: string, text: string}} The lines.
 */
function linesOf(row, context) {
	const { layout, collection, locale, now } = context
	return {
		title: titled(row, layout || {}, collection, locale),
		text: subtitleOf(row, layout || {}, collection, locale, now),
	}
}

/**
 * What the next-step card shows, or null without a row to show.
 *
 * @param {object} block The block (`label`, `more`, `mores`).
 * @param {object} context `{rows, layout, collection, locale, now}`: the block's rows, already kept by its `where`; its rows layout (titleTemplate, subtitleTemplate); the collection; the page language; today.
 * @return {{row: object, eyebrow: string, title: string, text: string, more: string}|null} The card.
 * @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card
 */
export function nextStepOf(block, context = {}) {
	const row = firstRowOf(context.rows)
	if (!row) {
		return null
	}
	return {
		row,
		eyebrow: textOf(block?.label),
		...linesOf(row, context),
		more: moreOf(block, context.locale),
	}
}
