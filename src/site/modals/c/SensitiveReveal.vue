<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div class="pq-reveal" data-testid="sensitive-reveal">
		<template v-if="shown.length > 0">
			<p
				class="utrecht-paragraph pq-reveal__warning"
				role="status"
				aria-live="polite">
				<strong>{{ translate('Shown once') }}.</strong>
				{{ translate('Hides in {time}', { time: left }) }}
			</p>
			<dl class="pq-reveal__values">
				<div
					v-for="(field, index) in shown"
					:key="index"
					class="pq-reveal__row">
					<dt class="pq-reveal__label">
						{{ field.label }}
					</dt>
					<dd class="pq-reveal__value">
						<code data-testid="sensitive-reveal-value">{{
							field.value
						}}</code>
						<button
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							:aria-label="
								translate('Copy {label}', { label: field.label })
							"
							@click="copy(index)">
							{{
								copied === index
									? translate('Copied')
									: translate('Copy')
							}}
						</button>
					</dd>
				</div>
			</dl>
			<button
				type="button"
				class="utrecht-button utrecht-button--primary-action"
				data-testid="sensitive-reveal-hide"
				@click="hide">
				{{ translate('Hide now') }}
			</button>
		</template>
		<p
			v-else
			class="utrecht-paragraph"
			role="status"
			data-testid="sensitive-reveal-hidden">
			{{ translate('Hidden. It is not shown again here.') }}
		</p>
	</div>
</template>

<script>
import { timeLeft } from '../../../shared/sensitiveReveal.js'
import { translatorOr } from '../../components/c/forms.js'

/**
 * Shows the values a sensitive action answered, once (keepiq portal-handover;
 * boards conduction/PtCredentialReveal, commonground/PtCredentialReveal).
 * Each value stands in a monospace face with its own copy button. The block
 * counts down and hides at zero, on "Hide now" and when it leaves the page,
 * and then drops the values: they live in this component only, never in a
 * store, a draft or browser storage.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
export default {
	name: 'SensitiveReveal',

	props: {
		/** The values, `[{label, value}]`. Read once into the component. */
		fields: { type: Array, required: true },
		/** Seconds before the values hide. */
		seconds: { type: Number, default: 60 },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
	},

	emits: ['hidden'],

	data() {
		return {
			shown: this.fields.map((field) => ({
				label: field.label,
				value: field.value,
			})),

			remaining: this.seconds,
			copied: -1,
			timer: null,
		}
	},

	computed: {
		translate() {
			return translatorOr(this.t)
		},

		left() {
			return timeLeft(this.remaining)
		},
	},

	mounted() {
		this.timer = setInterval(this.tick, 1000)
	},

	beforeUnmount() {
		this.hide()
	},

	methods: {
		tick() {
			this.remaining -= 1
			if (this.remaining <= 0) {
				this.hide()
			}
		},

		/**
		 * Drop the values and stop the clock. Once hidden, the block never
		 * shows them again.
		 */
		hide() {
			if (this.timer !== null) {
				clearInterval(this.timer)
				this.timer = null
			}
			if (this.shown.length > 0) {
				this.shown = []
				this.$emit('hidden')
			}
		},

		/**
		 * @param {number} index The value to copy.
		 */
		copy(index) {
			const field = this.shown[index]
			if (field && typeof navigator !== 'undefined' && navigator.clipboard) {
				navigator.clipboard.writeText(field.value)
				this.copied = index
			}
		},
	},
}
</script>

<style scoped>
.pq-reveal__warning {
	padding: var(--utrecht-space-block-sm, 0.5rem)
		var(--utrecht-space-inline-md, 0.75rem);
	border-inline-start: 4px solid
		var(--utrecht-alert-warning-border-color, var(--color-warning, #a36a00));
	background: var(
		--utrecht-alert-warning-background-color,
		var(--color-background-hover, transparent)
	);
}

.pq-reveal__values {
	display: grid;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	margin: var(--utrecht-space-block-md, 1rem) 0;
}

.pq-reveal__label {
	font-weight: var(--utrecht-heading-font-weight, 600);
}

.pq-reveal__value {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	margin: 0;
}

.pq-reveal__value code {
	font-family: var(--utrecht-code-font-family, ui-monospace, monospace);
	word-break: break-all;
	padding: 0.25rem 0.5rem;
	border: 1px solid var(--utrecht-textbox-border-color, currentColor);
	border-radius: var(--utrecht-textbox-border-radius, 4px);
}
</style>
