// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * How a site form is laid out (PtForm, design-system#1593): the same form
 * schema in one of three presentations, chosen per block or per site.
 *
 * - `steps` (default): one step at a time, as the action declares its steps.
 * - `one-page`: every step at once, each as a numbered block, one submit.
 * - `compact`: only the required questions, the rest behind
 *   "More details, optional".
 *
 * Pure, so `node --test` asserts it on its own (tests/form-presentation.spec.mjs).
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
 */

export const PRESENTATIONS = Object.freeze(['steps', 'one-page', 'compact'])

/** The Dutch spellings the board names the setting with. */
const ALIASES = Object.freeze({
	stappen: 'steps',
	'een-pagina': 'one-page',
	'eén-pagina': 'one-page',
	'één-pagina': 'one-page',
	onepage: 'one-page',
})

/**
 * The presentation a block or site setting asks for; `steps` for anything
 * else, so an unknown value never breaks the form.
 *
 * @param {unknown} value The configured value.
 * @return {'steps'|'one-page'|'compact'} The presentation.
 */
export function formPresentation(value) {
	if (typeof value !== 'string') {
		return 'steps'
	}
	const key = value.trim().toLowerCase()
	const named = ALIASES[key] || key
	return PRESENTATIONS.includes(named) ? named : 'steps'
}

/**
 * The presentation a form block shows: its own when it names one, the
 * portal's `formPresentation` otherwise, `steps` when neither does
 * (PtForm: the setting is per client site, a block may still differ).
 *
 * @param {unknown} own The block's `presentation`.
 * @param {unknown} portal The portal's `formPresentation`.
 * @return {'steps'|'one-page'|'compact'} The presentation.
 */
export function chosenPresentation(own, portal) {
	const named = typeof own === 'string' && own.trim() !== '' ? own : portal
	return formPresentation(named)
}

/**
 * The fields split for a compact form: the required ones on screen, the
 * optional ones behind the disclosure. Order is kept within each part.
 *
 * @param {string[]} fields The fields on screen.
 * @param {(field: string) => boolean} isRequired Whether a field must be filled in.
 * @return {{required: string[], optional: string[]}} The two parts.
 */
export function splitOptional(fields, isRequired) {
	const required = []
	const optional = []
	for (const field of Array.isArray(fields) ? fields : []) {
		;(isRequired(field) ? required : optional).push(field)
	}
	return { required, optional }
}

/**
 * The numbered blocks of a one-page form: one per declared step that still
 * shows a field, numbered from 1 in order; the review step is left out, the
 * page itself is the review. Without steps, one unnumbered block holds every
 * shown field.
 *
 * @param {Array<object>|undefined} steps The steps the action declares.
 * @param {string[]} fields Every field of the form, in order.
 * @param {(field: string) => boolean} isShown Whether a field is on screen.
 * @param {string} otherTitle The legend of the block for loose fields.
 * @return {Array<{number: number, legend: string, fields: string[]}>} The blocks.
 */
export function numberedBlocks(steps, fields, isShown, otherTitle) {
	const all = (Array.isArray(fields) ? fields : []).filter(isShown)
	const declared = (Array.isArray(steps) ? steps : []).filter(
		(step) =>
			step
			&& typeof step === 'object'
			&& step.review !== true
			&& Array.isArray(step.fields),
	)
	if (declared.length === 0) {
		return all.length === 0 ? [] : [{ number: 0, legend: '', fields: all }]
	}
	const placed = new Set()
	const blocks = []
	for (const step of declared) {
		const own = step.fields.filter(
			(field) => all.includes(field) && !placed.has(field),
		)
		own.forEach((field) => placed.add(field))
		if (own.length > 0) {
			blocks.push({
				legend: typeof step.title === 'string' ? step.title : '',
				fields: own,
			})
		}
	}
	const loose = all.filter((field) => !placed.has(field))
	if (loose.length > 0) {
		blocks.push({ legend: otherTitle, fields: loose })
	}
	return blocks.map((block, index) => ({ number: index + 1, ...block }))
}
