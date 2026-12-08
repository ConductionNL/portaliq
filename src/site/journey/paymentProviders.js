/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The providers whose journey payment steps the portal renders, in a module
 * of its own. `registerPaymentSteps.js` runs at boot in the visitor's entry
 * and needs only this list; reading it from `paymentStep.js` pulled the step's
 * code, the resident row-action forward and the portal API client into the
 * entry (site-content S18: first load 446,886 B against 409,600 B). The step
 * itself loads with its renderer, when a journey reaches it.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */

/** The providers whose payment steps this bundle renders. */
export const PORTAL_PAYMENT_PROVIDERS = Object.freeze(['shillinq'])
