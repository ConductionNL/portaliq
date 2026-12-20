// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The translator of the ways in (waysInTranslator.js, with its strings) loads
// with the sign-in screens that use it, never on a public first visit
// (public-bundle-budget, site-content S18). `waysInTranslatorLib` is a shallow
// ref, so the shell's `waysInT` computed follows it.

import { shallowRef } from 'vue'

/** The loaded module, or null until it is loaded. */
export const waysInTranslatorLib = shallowRef(null)

let pending = null

/**
 * Load the translator module once; later calls share the same request. A
 * failed load is forgotten, so the next call tries again.
 *
 * @return {Promise<object>} The module (`waysInTranslator`).
 */
export function loadWaysInTranslator() {
	if (waysInTranslatorLib.value) {
		return Promise.resolve(waysInTranslatorLib.value)
	}
	if (pending === null) {
		pending = import(
			/* webpackChunkName: "ways-in-text" */ './waysInTranslator.js'
		)
			.then((module) => {
				waysInTranslatorLib.value = module
				return module
			})
			.catch((error) => {
				pending = null
				throw error
			})
	}
	return pending
}
