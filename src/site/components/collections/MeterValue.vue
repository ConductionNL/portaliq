<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `meter` field (meter-render): how far something has run, as a bar and its
	words ("55%", "55%, gepauzeerd"). Board conduction/PtTicket 'Afspraak' and
	the agreement bar on PtTickets. A paused meter and one past its state
	(`breached`, `at-risk`) draw in the warning colour; the words carry the
	same, so the colour is never the only sign. A value that is no meter draws
	nothing.
-->
<template>
	<span
		v-if="meter"
		class="pq-meter"
		:class="{
			'pq-meter--compact': compact,
			[`pq-meter--${tone}`]: tone !== '',
		}"
		data-testid="meter-value">
		<span
			class="pq-meter__track"
			role="meter"
			aria-valuemin="0"
			aria-valuemax="100"
			:aria-valuenow="meter.progress"
			:aria-valuetext="text">
			<span
				class="pq-meter__fill"
				:style="{ inlineSize: `${meter.progress}%` }" />
		</span>
		<span class="pq-meter__text" data-testid="meter-text">{{ text }}</span>
	</span>
</template>

<script>
import { meterOf, meterText } from './cells.js'

export default {
	name: 'MeterValue',

	props: {
		/** The value: a number (0-100) or {progress, paused?, state?}. */
		value: { type: [Number, String, Object], default: null },
		/** The reading language. */
		locale: { type: String, default: '' },
		/** A smaller bar, for a table cell. */
		compact: { type: Boolean, default: false },
	},

	computed: {
		/** @return {{progress: number, paused: boolean, state: string}|null} */
		meter() {
			return meterOf(this.value)
		},

		/** @return {string} */
		text() {
			return meterText(this.value, {
				locale:
					this.locale
					|| globalThis.document?.documentElement?.lang
					|| 'nl',
			})
		},

		/**
		 * The colour the bar takes: `warning` while paused or at risk,
		 * `error` past its term, `done` when met, '' while on track.
		 *
		 * @return {string}
		 */
		tone() {
			if (!this.meter) {
				return ''
			}
			if (this.meter.state === 'breached') {
				return 'error'
			}
			if (this.meter.paused || this.meter.state === 'at-risk') {
				return 'warning'
			}
			return this.meter.state === 'met' ? 'done' : ''
		},
	},
}
</script>

<style scoped>
.pq-meter {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-xs, 0.25rem);
	min-inline-size: 6rem;
}

.pq-meter__track {
	display: flex;
	block-size: 6px;
	background: var(--nldesign-color-primary-light, #dce3f0);
}

.pq-meter--compact .pq-meter__track {
	block-size: 4px;
}

.pq-meter__fill {
	background: var(--nldesign-color-primary, #21468b);
}

.pq-meter--warning .pq-meter__fill {
	background: var(--nldesign-color-warning, #c64e0b);
}

.pq-meter--error .pq-meter__fill {
	background: var(--nldesign-color-error, #b3261e);
}

.pq-meter--done .pq-meter__fill {
	background: var(--nldesign-color-success, #2e7d32);
}

.pq-meter__text {
	font-size: 0.8125rem;
	color: var(--nldesign-color-text-muted, inherit);
}
</style>
