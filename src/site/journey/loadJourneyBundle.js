/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Load the journey bundle on demand: one script tag next to the site's own
 * script, the first time a resident opens a journey page (as the editor is
 * loaded, `loadSiteEditor.js`).
 *
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

let loading = null

/**
 * The URL of a file next to the site bundle.
 *
 * @param {string} file The file name.
 * @param {Document} doc The document.
 * @return {string} The URL.
 */
export function besideSiteBundle(file, doc = document) {
	const site = doc.querySelector('script[src*="portaliq-site.js"]')
	const base = site
		? site.src.replace(/portaliq-site\.js.*$/, '')
		: '/apps/portaliq/js/'
	return base + file
}

/**
 * The journey bundle's mount API, loading the bundle once.
 *
 * @return {Promise<{mount: (element: HTMLElement, options: object) => (() => void)}>} The journey bundle.
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
export function loadJourneyBundle() {
	if (window.PortaliqJourney) {
		return Promise.resolve(window.PortaliqJourney)
	}
	if (!loading) {
		loading = new Promise((resolve, reject) => {
			const script = document.createElement('script')
			script.src = besideSiteBundle('portaliq-journey.js')
			script.async = true
			script.onload = () =>
				window.PortaliqJourney
					? resolve(window.PortaliqJourney)
					: reject(new Error('The journey did not start.'))
			script.onerror = () => {
				loading = null
				reject(new Error('The journey could not be loaded.'))
			}
			document.head.appendChild(script)
		})
	}
	return loading
}
