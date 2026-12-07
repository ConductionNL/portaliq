/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The journey bundle (leges-step-in-the-portal-journey task 4): nextcloud-vue's
 * CnJourney for one published journey on the portal, mounted in place by the
 * site's journey page (`src/site/journey/JourneyPage.vue`).
 *
 * Its own bundle, as the editor is: CnJourney renders with @nextcloud/vue, and
 * one of its modules alone (the l10n chunk, 504 KiB) is larger than the site's
 * lazy-chunk limit. The site loads this file with a script tag only when a
 * resident opens a journey page, so no other visitor pays for it.
 *
 * Everything that must share CnJourney's Vue lives here: the run store's
 * transport (the portal bearer to the portal's proxy, no Nextcloud request
 * token) and the portal's `payment` step renderer.
 *
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

import CnJourney from '@conduction/nextcloud-vue/dist/esm/components/CnJourney/CnJourney.vue.js'
import { configureCnFetch } from '@conduction/nextcloud-vue/dist/esm/utils/cnFetch.js'
import { createApp, h } from 'vue'
import { portalJourneyTransport } from '../site/journey/journeyPage.js'
import { registerPortalPaymentSteps } from '../site/journey/registerPaymentSteps.js'

/**
 * Mount CnJourney for one journey in place.
 *
 * @param {HTMLElement} element Where the journey renders.
 * @param {object} options The journey.
 * @param {object} options.journey The published journey (`{ id, title, steps[] }`).
 * @param {string} options.endpoint The run API base: the portal's proxy.
 * @param {() => (string|null)} options.readToken Reads the current portal bearer.
 * @param {string} [options.submitLabel] The final button's label.
 * @param {() => void} [options.onSubmitted] Called when the run is submitted.
 * @return {() => void} Unmounts the journey.
 */
function mount(
	element,
	{ journey, endpoint, readToken, submitLabel = '', onSubmitted = () => {} },
) {
	configureCnFetch(portalJourneyTransport(readToken))
	// The portal's renderer wins over any other registration of the provider,
	// and renders with this bundle's Vue (design D2).
	registerPortalPaymentSteps()
	const app = createApp({
		render: () => h(CnJourney, { journey, endpoint, submitLabel, onSubmitted }),
	})
	app.mount(element)
	return () => app.unmount()
}

window.PortaliqJourney = { mount }
