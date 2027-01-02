// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/**
 * A form step's own button words (binding setting `stepButtons`): `next` for
 * "Volgende stap" and a `back` link out of the form. Imports nothing, so
 * tests/intake-step-buttons.spec.mjs runs it as node.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
 */

/** Where a `back` link may lead: a site path, a web address, a query or an anchor. */
const BACK_HREF = /^(\/|https?:\/\/|\?|#)/u

/**
 * The words one step sets, each only when usable.
 *
 * @param {unknown} own The step's entry in `stepButtons`.
 * @param {(href: string) => string} address Turns a link into its address on this site.
 * @return {{next?: string, back?: {label: string, href: string}}} The words.
 */
export function stepButtonWords(own, address) {
	if (!own || typeof own !== 'object') {
		return {}
	}
	const next = typeof own.next === 'string' ? own.next.trim() : ''
	const back = backLink(own.back, address)

	return { ...(next === '' ? {} : { next }), ...(back ? { back } : {}) }
}

/**
 * The `back` link, or null without a label or with an address it may not lead to.
 *
 * @param {unknown} back The step's `back`.
 * @param {(href: string) => string} address Turns a link into its address on this site.
 * @return {{label: string, href: string}|null} The link.
 */
function backLink(back, address) {
	const { label, href } =
		typeof back === 'object' ? backParts(back) : { label: '', href: '' }

	return label !== '' && BACK_HREF.test(href)
		? { label, href: address(href) }
		: null
}

/**
 * The label and address a `back` names, each '' when missing.
 *
 * @param {object|null} back The step's `back`.
 * @return {{label: string, href: string}} The parts.
 */
function backParts(back) {
	return {
		label: String(back?.label || '').trim(),
		href: String(back?.href || ''),
	}
}
