/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Register the portal's own renderer for the `payment` journey steps of the
 * providers it proxies (decision 7 Dec 2026 10:36:31Z, option (b)). The
 * registry is the page global nextcloud-vue keeps; the journey that renders
 * the step is mounted by this bundle, so a component of this bundle is right
 * (a provider's own mount pair would call the provider from the browser).
 * Imported from the library's source module, not its barrel, so the site
 * bundle stays small.
 *
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */

import { registerJourneyPaymentRenderer } from '@conduction/nextcloud-vue/src/utils/journeyPaymentRenderers.js'
import { defineAsyncComponent } from 'vue'
import { PORTAL_PAYMENT_PROVIDERS } from './paymentStep.js'

/**
 * The renderer, loaded as its own chunk when a journey reaches the step.
 */
export const portalPaymentStep = defineAsyncComponent(
	() => import('./PortalPaymentStep.vue'),
)

/**
 * Register the portal's renderer for every provider it proxies.
 *
 * @param {(provider: string, renderer: object) => (() => void)} register `registerJourneyPaymentRenderer`, replaceable in tests.
 * @param {object} renderer The renderer to register.
 * @return {Array<() => void>} One unregister per provider.
 *
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export function registerPortalPaymentSteps(
	register = registerJourneyPaymentRenderer,
	renderer = portalPaymentStep,
) {
	return PORTAL_PAYMENT_PROVIDERS.map((provider) => register(provider, renderer))
}
