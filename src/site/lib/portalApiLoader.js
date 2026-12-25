// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The shared portal API (src/shared/portalApi.js) loads on demand
// (public-bundle-budget, site-content S18). Everything it does needs a
// signed-in resident, the sign-in screen, a mailed link or a kept invitation,
// so a public first visit never asks for it. It was about 19 KB of the site
// entry.
//
// `portalApiLib` is a shallow ref, so the shell's `api` computed follows it
// and becomes the bound API as soon as the module arrives.

import { shallowRef } from 'vue'

/** The loaded module, or null until it is loaded. */
export const portalApiLib = shallowRef(null)

let pending = null

/**
 * Load the portal API module once; later calls share the same request.
 * A failed load is forgotten, so the next call tries again.
 *
 * @return {Promise<object>} The module (`createPortalApi` and the rest).
 */
export function loadPortalApi() {
	if (portalApiLib.value) {
		return Promise.resolve(portalApiLib.value)
	}
	if (pending === null) {
		pending = import(
			/* webpackChunkName: "portal-api" */ '../../shared/portalApi.js'
		)
			.then((module) => {
				portalApiLib.value = module
				return module
			})
			.catch((error) => {
				pending = null
				throw error
			})
	}
	return pending
}
