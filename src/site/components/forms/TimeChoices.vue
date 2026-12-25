<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div class="pq-time-choices" data-testid="time-choices">
		<p v-if="days.length === 0" class="utrecht-paragraph pq-time-choices__none">
			{{ noneLabel }}
		</p>
		<fieldset
			v-for="(day, d) in days"
			:key="day.key || 'other'"
			class="pq-time-choices__day">
			<legend v-if="day.label" class="pq-time-choices__legend">
				{{ day.label }}
			</legend>
			<div class="pq-time-choices__grid">
				<label
					v-for="(time, t) in day.times"
					:key="time.value"
					class="pq-choice-card pq-time-choices__card"
					:class="{
						'pq-choice-card--checked': modelValue === time.value,
					}">
					<input
						:id="d === 0 && t === 0 ? id : `${id}-${d}-${t}`"
						class="utrecht-radio-button utrecht-radio-button--html-input"
						:class="{ 'utrecht-radio-button--invalid': invalid }"
						type="radio"
						:name="id"
						:value="time.value"
						:checked="modelValue === time.value"
						:disabled="disabled"
						:aria-required="required ? 'true' : undefined"
						:aria-invalid="invalid ? 'true' : undefined"
						:aria-label="
							day.label ? `${day.label}, ${time.label}` : time.label
						"
						:data-testid="`${id}-time-${time.value}`"
						@change="$emit('update:modelValue', time.value)" />
					<span class="pq-choice-card__text">
						<span class="pq-choice-card__label">{{ time.label }}</span>
						<span
							v-if="time.description"
							class="pq-choice-card__description"
							>{{ time.description }}</span
						>
					</span>
				</label>
			</div>
		</fieldset>
	</div>
</template>

<script>
import { timeDays } from './fields.js'

import '@utrecht/radio-button-css/dist/index.css'

/**
 * A time asked as radio cards under the day each falls on (board
 * vaartveld/Berichten: "Dinsdag 13 oktober" over 16:10, 16:30, 16:50 uur).
 * It sends the same value the select it replaces would; only options that
 * carry their moment (`startsAt`, from the provider's `startsField`) get a
 * day, the rest follow without one.
 *
 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t3
 */
export default {
	name: 'TimeChoices',

	props: {
		/** The field's id: the radio group's name and the first radio's id. */
		id: { type: String, required: true },
		/** The field's options, `[{value, label, startsAt?, description?}]`. */
		options: { type: Array, default: () => [] },
		/** The value. */
		modelValue: { type: String, default: '' },
		/** The site's language, for the day and time words. */
		locale: { type: String, default: 'nl' },
		/** The line shown when there is no time to choose. */
		noneLabel: { type: String, default: 'Er zijn geen tijden meer vrij.' },
		/** Whether an answer is required. */
		required: { type: Boolean, default: false },
		/** Whether the field has an error. */
		invalid: { type: Boolean, default: false },
		/** Whether the cards are disabled. */
		disabled: { type: Boolean, default: false },
	},

	emits: ['update:modelValue'],

	computed: {
		/**
		 * The options by day.
		 *
		 * @return {Array<object>} The days.
		 */
		days() {
			return timeDays(this.options, this.locale)
		},
	},
}
</script>

<style scoped src="./choiceCard.css"></style>

<style scoped>
.pq-time-choices {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-md, 1.125rem);
}

.pq-time-choices__day {
	border: 0;
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-sm, 0.625rem);
	margin: 0;
	padding: 0;
}

.pq-time-choices__legend {
	font-weight: var(--utrecht-form-label-font-weight, 700);
	margin-block-end: var(--utrecht-space-block-sm, 0.625rem);
	padding: 0;
}

.pq-time-choices__grid {
	display: grid;
	gap: var(--utrecht-space-inline-sm, 0.75rem);
	grid-template-columns: repeat(auto-fit, minmax(min(150px, 100%), 1fr));
}

.pq-time-choices__card {
	max-inline-size: none;
	min-block-size: 56px;
	box-sizing: border-box;
}
</style>
