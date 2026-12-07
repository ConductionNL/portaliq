<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The portal's renderer of a `payment` journey step (ADR-085 Decision 8,
	shillinq leges-at-intake 2.2). CnJourney hands it the step and the object an
	earlier step wrote; it asks the portal's row-action forward for the fee on
	that object (never the provider directly), shows what is owed and reports
	the outcome in the journey's vocabulary. A refusal or a failure is no
	outcome: the resident stays on the step and can try again.
-->
<template>
	<div class="pq-payment-step" data-testid="journey-payment-step">
		<div role="status" aria-live="polite">
			<p
				v-if="busy"
				class="utrecht-paragraph"
				data-testid="journey-payment-step-busy">
				{{ words.lookingUp }}
			</p>
			<template v-else-if="problem">
				<p
					class="utrecht-paragraph"
					data-testid="journey-payment-step-failed">
					{{ problem }}
				</p>
			</template>
			<template v-else-if="view">
				<p
					v-if="view.amount"
					class="utrecht-paragraph pq-payment-step__amount"
					data-testid="journey-payment-step-amount">
					{{ words.amount.replace('{amount}', view.amount) }}
				</p>
				<p
					v-if="view.description"
					class="utrecht-paragraph"
					data-testid="journey-payment-step-description">
					{{ view.description }}
				</p>
				<p
					class="utrecht-paragraph"
					:data-testid="`journey-payment-step-${view.key}`">
					{{ words[view.key] }}
				</p>
			</template>
		</div>
		<button
			v-if="canRetry"
			type="button"
			class="utrecht-button utrecht-button--secondary-action"
			data-testid="journey-payment-step-again"
			@click="evaluate">
			{{ view && view.again ? words.checkAgain : words.tryAgain }}
		</button>
	</div>
</template>

<script>
import { residentAuthBase, residentToken } from '../lib/residentSession.js'
import {
	askPaymentStep,
	PAYMENT_STEP_WORDS,
	paymentOutcomeOf,
	paymentStepTarget,
	paymentStepView,
} from './paymentStep.js'

/**
 * The payment step on the portal site.
 *
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export default {
	name: 'PortalPaymentStep',

	props: {
		/** The journey step: `provider`, optional `action` and `collection`. */
		step: { type: Object, required: true },
		/** The object an earlier step wrote: `id`, `register`, `schema`. */
		subject: { type: Object, default: null },
		/** The journey run. */
		runId: { type: String, default: '' },
		/** What this run recorded for the step before: `{ outcome, requestId }`. */
		previous: { type: Object, default: null },
		/** The reader's language. */
		locale: { type: String, default: 'nl' },
		/** `fetch`, replaceable in tests. */
		fetchImpl: { type: Function, default: null },
	},

	emits: ['outcome'],

	data() {
		return { busy: false, answer: null, problem: '' }
	},

	computed: {
		/**
		 * The words.
		 *
		 * @return {object}
		 *
		 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
		 */
		words() {
			return PAYMENT_STEP_WORDS
		},

		/**
		 * What the answered outcome shows.
		 *
		 * @return {object|null}
		 *
		 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
		 */
		view() {
			return this.answer ? paymentStepView(this.answer, this.locale) : null
		},

		/**
		 * Whether the resident may ask again: after a failure, or while the fee holds them.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
		 */
		canRetry() {
			if (this.busy) {
				return false
			}
			return (
				this.problem === this.words.failed
				|| Boolean(this.view && this.view.again)
			)
		},
	},

	mounted() {
		this.evaluate()
	},

	methods: {
		/**
		 * Ask the portal for the step's outcome and report it.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
		 */
		async evaluate() {
			const target = paymentStepTarget(this.step, this.subject)
			if (target === null) {
				this.problem = this.words.unclear
				return
			}
			this.busy = true
			this.problem = ''
			const answer = await askPaymentStep(
				{
					authBase: residentAuthBase(),
					token: residentToken(),
					target,
					run: { runId: this.runId, previous: this.previous },
				},
				this.fetchImpl || fetch,
			)
			this.busy = false
			const outcome = paymentOutcomeOf(answer)
			if (outcome === null) {
				this.answer = null
				this.problem = this.words.failed
				return
			}
			this.answer = answer.body
			this.$emit('outcome', outcome)
		},
	},
}
</script>

<style scoped>
.pq-payment-step__amount {
	font-weight: var(--utrecht-heading-font-weight, bold);
}
</style>
