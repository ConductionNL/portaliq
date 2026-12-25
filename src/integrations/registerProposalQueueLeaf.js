/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Portaliq's change-proposal review surface, as an OpenRegister leaf.
 *
 * The render half of ONE registration whose server half is
 * `lib/Listener/RegisterProposalLeavesListener.php`. Both halves carry the
 * same id, the same surfaces and the same render mode; a difference between
 * them is a leaf whose behaviour depends on which half the consumer read.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 */

import { translate as t } from '@nextcloud/l10n'

/**
 * The integration id a consuming app places.
 *
 * @type {string}
 */
export const PROPOSAL_QUEUE_INTEGRATION_ID = 'portaliq-change-proposal-queue'

/**
 * Every render surface this leaf targets. Duplicated verbatim by
 * `RegisterProposalLeavesListener::QUEUE_SURFACES`.
 *
 * @type {string[]}
 */
export const SURFACES = ['detail-page', 'single-entity']

/**
 * The mounting half (Vue + the widget), once loaded.
 *
 * @type {{mount: (el: Element, props: object) => void, unmount: (el: Element) => void}|null}
 */
let mounter = null

/**
 * The load of the mounting half in flight, shared by concurrent mounts.
 *
 * @type {Promise<object>|null}
 */
let mounterLoad = null

/**
 * Elements a host asked to mount on that are not mounted yet.
 *
 * @type {Set<Element>}
 */
const requested = new Set()

/**
 * Load the mounting half on first use. This bundle reaches every page of every
 * app that consumes OpenRegister, while a host mounts the leaf on few of them,
 * so Vue and the widget stay in their own chunk until then.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 * @return {Promise<object>} The mounting module.
 */
function loadMounter() {
	if (mounterLoad === null) {
		mounterLoad = import(
			/* webpackChunkName: "proposal-queue-leaf" */ './mountProposalQueue.js'
		).then(
			(module) => {
				mounter = module
				return module
			},
			(error) => {
				mounterLoad = null
				throw error
			},
		)
	}
	return mounterLoad
}

/**
 * Root the review surface at a host-owned element.
 *
 * Portaliq is Vue 3 and a host may be Vue 2.7, so the host hands over a bare
 * element and each side runs its own framework across it. Idempotent per
 * element. Renders once the mounting half has loaded; an `unmount` before
 * then cancels it.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 * @param {Element} el    Host-owned container element.
 * @param {object}  props Forwarded context: { register, schema, objectId }.
 * @return {Promise<void>|void} Settles once the surface is mounted.
 */
export function mount(el, props) {
	if (el === undefined || el === null || requested.has(el) === true) {
		return
	}
	if (mounter !== null) {
		mounter.mount(el, props)
		return
	}
	requested.add(el)
	return loadMounter().then(
		(module) => {
			if (requested.delete(el) === true) {
				module.mount(el, props)
			}
		},
		() => {
			// The leaf stays empty on someone else's page rather than failing it.
			requested.delete(el)
		},
	)
}

/**
 * Destroy the app rooted at `el`, or cancel a mount still loading.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 * @param {Element} el The element previously passed to `mount`.
 * @return {void}
 */
export function unmount(el) {
	requested.delete(el)
	if (mounter !== null) {
		mounter.unmount(el)
	}
}

/**
 * The integration descriptor for the review surface.
 *
 * @type {object}
 */
export const proposalQueueLeafDescriptor = {
	id: PROPOSAL_QUEUE_INTEGRATION_ID,
	label: t('portaliq', 'Change proposals'),
	icon: 'FileDocumentEditOutline',
	requiredApp: 'portaliq',
	order: 40,
	group: 'workflow',
	surfaces: SURFACES,
	renderMode: 'mount',
	// No card of its own: a detail page hosts it in the library card and hands
	// it `onHeader`; a "linked" card hands it `onSummary`.
	chrome: 'card',
	mount,
	unmount,
	defaultSize: { w: 6, h: 4 },
}

/**
 * Register the leaf on the shared OpenRegister integration registry.
 *
 * Installs a load-order-safe queue stub when OpenRegister's bundle has not
 * installed the registry yet, so a portaliq bundle that loads first is not
 * lost.
 *
 * @param {object} [globalRef] Global to attach to (defaults to `window`).
 * @return {void}
 */
export function registerProposalQueueLeaf(globalRef) {
	const target = globalRef || pageWindow()
	if (target === null) {
		return
	}

	const oca = ensured(target, { key: 'OCA', make: plainHolder })
	const openRegister = ensured(oca, { key: 'OpenRegister', make: plainHolder })
	const integrations = ensured(openRegister, {
		key: 'integrations',
		make: queueStub,
	})
	integrations.register(proposalQueueLeafDescriptor)
}

/**
 * The page's window, or null outside a browser.
 *
 * @return {object|null} The window.
 */
function pageWindow() {
	return typeof window !== 'undefined' ? window : null
}

/**
 * An empty holder.
 *
 * @return {object} The holder.
 */
function plainHolder() {
	return {}
}

/**
 * Keep a property of a holder, making it when it is not there.
 *
 * @param {object} holder The object to keep it on.
 * @param {{key: string, make: () => object}} slot The property and what makes its value when it is missing.
 * @return {object} The property's value.
 */
function ensured(holder, slot) {
	holder[slot.key] = holder[slot.key] || slot.make()
	return holder[slot.key]
}

/**
 * The load-order-safe stub that queues registrations until OpenRegister
 * installs the registry.
 *
 * @return {{_queue: Array<object>, register: (entry: object) => void}} The stub.
 */
function queueStub() {
	return {
		_queue: [],
		register(entry) {
			this._queue.push(entry)
		},
	}
}
