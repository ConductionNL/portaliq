/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The mounting half of the change-proposal leaf: Vue and the review widget.
 *
 * `registerProposalQueueLeaf.js` loads this module on the first mount only, so
 * the `leaves` bundle OpenRegister adds to every page of every consuming app
 * carries the registration alone and not a Vue copy plus the widget.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 */

import { createApp } from 'vue'
import ProposalQueueWidget from './ProposalQueueWidget.vue'

/**
 * Vue apps this leaf has mounted, keyed by the host-owned element.
 *
 * @type {Map<Element, import('vue').App>}
 */
const mountedApps = new Map()

/**
 * @param {Element|null|undefined} el A host element.
 * @return {boolean} Whether there is no element or it already has the surface.
 */
function isMounted(el) {
	return el === undefined || el === null || mountedApps.has(el) === true
}

/**
 * @param {object} context The forwarded context.
 * @return {{register: string, schema: string, objectId: string}} The record's words.
 */
function recordWords(context) {
	return {
		register: String(context.register || ''),
		schema: String(context.schema || ''),
		objectId: String(context.objectId || ''),
	}
}

/**
 * Root the review surface at a host-owned element. Idempotent per element.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 * @param {Element} el    Host-owned container element.
 * @param {object}  props Forwarded context: { register, schema, objectId }.
 * @return {void}
 */
export function mount(el, props) {
	if (isMounted(el)) {
		return
	}
	const context = props || {}
	const app = createApp(ProposalQueueWidget, {
		...recordWords(context),
		onHeader: typeof context.onHeader === 'function' ? context.onHeader : null,
		onSummary:
			typeof context.onSummary === 'function' ? context.onSummary : null,
	})
	app.mount(el)
	mountedApps.set(el, app)
}

/**
 * Destroy the app rooted at `el`.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 * @param {Element} el The element previously passed to `mount`.
 * @return {void}
 */
export function unmount(el) {
	const app = mountedApps.get(el)
	if (app === undefined) {
		return
	}
	mountedApps.delete(el)
	app.unmount()
}
