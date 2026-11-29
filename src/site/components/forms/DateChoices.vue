<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div class="pq-date-choices" data-testid="date-choices">
		<label
			v-for="(day, index) in days"
			:key="day.value"
			class="pq-choice-card"
			:class="{
				'pq-choice-card--checked': dayChecked(day.value),
			}">
			<input
				:id="index === 0 ? id : `${id}-${index}`"
				:aria-labelledby="`${id}-${index}-text`"
				class="utrecht-radio-button utrecht-radio-button--html-input"
				:class="{ 'utrecht-radio-button--invalid': invalid }"
				type="radio"
				:name="id"
				:value="day.value"
				:checked="dayChecked(day.value)"
				:disabled="disabled"
				:aria-required="required ? 'true' : undefined"
				:aria-invalid="invalid ? 'true' : undefined"
				:data-testid="`${id}-day-${index}`"
				@change="choose(day.value)" />
			<span :id="`${id}-${index}-text`" class="pq-choice-card__text">
				<span class="pq-choice-card__label">{{ day.label }}</span>
				<span v-if="day.description" class="pq-choice-card__description">{{
					day.description
				}}</span>
			</span>
		</label>
		<label
			v-if="offersOpenEnd"
			class="pq-choice-card"
			:class="{ 'pq-choice-card--checked': openEndOpen }">
			<input
				:id="`${id}-open-end`"
				:aria-labelledby="`${id}-open-end-text`"
				class="utrecht-radio-button utrecht-radio-button--html-input"
				:class="{ 'utrecht-radio-button--invalid': invalid }"
				type="radio"
				:name="id"
				value=""
				:checked="openEndOpen"
				:disabled="disabled"
				:aria-required="required ? 'true' : undefined"
				:aria-invalid="invalid ? 'true' : undefined"
				:data-testid="`${id}-day-open-end`"
				@change="openEnd" />
			<span :id="`${id}-open-end-text`" class="pq-choice-card__label">{{
				openEndLabel
			}}</span>
		</label>
		<label
			class="pq-choice-card"
			:class="{ 'pq-choice-card--checked': otherOpen }">
			<input
				:id="`${id}-other`"
				:aria-labelledby="`${id}-other-text`"
				class="utrecht-radio-button utrecht-radio-button--html-input"
				:class="{ 'utrecht-radio-button--invalid': invalid }"
				type="radio"
				:name="id"
				value=""
				:checked="otherOpen"
				:disabled="disabled"
				:aria-required="required ? 'true' : undefined"
				:aria-invalid="invalid ? 'true' : undefined"
				:aria-controls="`${id}-date`"
				:aria-expanded="otherOpen ? 'true' : 'false'"
				:data-testid="`${id}-day-other`"
				@change="openOther" />
			<span :id="`${id}-other-text`" class="pq-choice-card__label">{{
				otherDayLabel
			}}</span>
		</label>
		<div v-if="otherOpen" class="pq-date-choices__other">
			<p :id="`${id}-date-hint`" class="utrecht-form-field-description">
				{{ hint }}
			</p>
			<!-- With a range, the first and the last day are each a group
			     named by its own label, so each Dag box is told apart. -->
			<div
				:role="range ? 'group' : undefined"
				:aria-labelledby="range ? `${id}-date-first` : undefined">
				<p
					v-if="range"
					:id="`${id}-date-first`"
					class="utrecht-form-label pq-date-choices__part">
					{{ firstDayLabel }}
				</p>
				<DateInputGroup
					:id="`${id}-date`"
					:modelValue="modelValue"
					:required="required"
					:invalid="invalid"
					:disabled="disabled"
					:dayLabel="dayLabel"
					:monthLabel="monthLabel"
					:yearLabel="yearLabel"
					@update:modelValue="chooseFirst" />
			</div>
			<div v-if="range" role="group" :aria-labelledby="`${id}-date-last`">
				<p
					:id="`${id}-date-last`"
					class="utrecht-form-label pq-date-choices__part">
					{{ lastDayLabel }}
				</p>
				<DateInputGroup
					:id="`${id}-end`"
					:modelValue="endValue"
					:invalid="invalid"
					:disabled="disabled"
					:dayLabel="dayLabel"
					:monthLabel="monthLabel"
					:yearLabel="yearLabel"
					@update:modelValue="(value) => $emit('update:endValue', value)" />
			</div>
		</div>
	</div>
</template>

<script>
import DateInputGroup from './DateInputGroup.vue'
import { namedDays } from './fields.js'

import '@utrecht/radio-button-css/dist/index.css'

/**
 * A date asked as a few named days: today and the next working days, each
 * a name over its date in the site's language ("Vandaag" over "Maandag 5
 * oktober"), plus "Een andere dag", which opens the day, month and year
 * group. The value is the same `yyyy-mm-dd` the date group sends.
 *
 * With `range` the question also answers the last day (`endValue`): a named
 * day is both the first and the last day, "Een andere dag" opens a first and
 * a last day, and `openEndLabel` adds a card that starts today and leaves the
 * last day empty ("Tot hij weer beter is").
 *
 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
export default {
	name: 'DateChoices',

	components: { DateInputGroup },

	props: {
		/** The field's id: the radio group's name and the first radio's id. */
		id: { type: String, required: true },
		/** The value: '', `yyyy-mm-dd`, or a date being typed. */
		modelValue: { type: String, default: '' },
		/** How many named days, 1 to 5. */
		count: { type: Number, default: 2 },
		/** The site's language, for the day names. */
		locale: { type: String, default: 'nl' },
		/** The moment the form opened; a test pins it. */
		now: { type: Date, default: () => new Date() },
		/** The word for today. */
		todayWord: { type: String, default: 'Vandaag' },
		/** The word for tomorrow. */
		tomorrowWord: { type: String, default: 'Morgen' },
		/** The words after today's date, that the absence is the whole day. */
		wholeDayWords: { type: String, default: 'de hele dag' },
		/** The card that opens the date group. */
		otherDayLabel: { type: String, default: 'Een andere dag' },
		/** The example under the date group. */
		hint: { type: String, default: 'Bijvoorbeeld 1 3 2026' },
		/** Whether an answer is required. */
		required: { type: Boolean, default: false },
		/** Whether the field has an error. */
		invalid: { type: Boolean, default: false },
		/** Whether the field is disabled. */
		disabled: { type: Boolean, default: false },
		/** The Dag box's label. */
		dayLabel: { type: String, default: 'Dag' },
		/** The Maand box's label. */
		monthLabel: { type: String, default: 'Maand' },
		/** The Jaar box's label. */
		yearLabel: { type: String, default: 'Jaar' },
		/** Whether the question also answers the last day. */
		range: { type: Boolean, default: false },
		/** The last day: '', `yyyy-mm-dd`, or a date being typed. */
		endValue: { type: String, default: '' },
		/** The card that starts today with no last day yet; none when ''. */
		openEndLabel: { type: String, default: '' },
		/** The label over the first day's date group. */
		firstDayLabel: { type: String, default: 'Eerste dag' },
		/** The label over the last day's date group. */
		lastDayLabel: { type: String, default: 'Laatste dag' },
	},

	emits: ['update:modelValue', 'update:endValue'],

	data() {
		return { otherChosen: false, openEndChosen: false }
	},

	computed: {
		/**
		 * The named days, today first.
		 *
		 * @return {Array<{value: string, label: string}>} The days.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
		 */
		days() {
			return namedDays(this.now, {
				count: this.count,
				locale: this.locale,
				todayWord: this.todayWord,
				tomorrowWord: this.tomorrowWord,
				wholeDayWords: this.wholeDayWords,
			})
		},

		/**
		 * The values of the named days.
		 *
		 * @return {string[]} The ISO dates.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
		 */
		namedValues() {
			return this.days.map((day) => day.value)
		},

		/**
		 * Whether "Een andere dag" is chosen: picked, or a value that is no
		 * named day.
		 *
		 * @return {boolean} True when the date group shows.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
		 */
		otherOpen() {
			if (this.otherChosen) {
				return true
			}
			if (this.modelValue === '' || this.openEndOpen) {
				return false
			}
			return (
				!this.namedValues.includes(this.modelValue)
				|| (this.range && this.endValue !== '' && this.endValue !== this.modelValue)
			)
		},

		/**
		 * Whether the open-end card is offered.
		 *
		 * @return {boolean} True with `range` and an `openEndLabel`.
		 *
		 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
		 */
		offersOpenEnd() {
			return this.range && this.openEndLabel !== ''
		},

		/**
		 * Whether the open-end card is chosen: picked, or a first day with no
		 * last day (a draft that comes back).
		 *
		 * @return {boolean} True when the answer starts and has no end.
		 *
		 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
		 */
		openEndOpen() {
			if (!this.offersOpenEnd || this.otherChosen) {
				return false
			}
			return this.openEndChosen || (this.modelValue !== '' && this.endValue === '')
		},
	},

	methods: {
		/**
		 * Choose a named day.
		 *
		 * @param {string} value The day's ISO date.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
		 */
		choose(value) {
			this.otherChosen = false
			this.openEndChosen = false
			this.$emit('update:modelValue', value)
			if (this.range) {
				this.$emit('update:endValue', value)
			}
		},

		/**
		 * Whether a named day's card is the chosen answer.
		 *
		 * @param {string} value The day's ISO date.
		 * @return {boolean} True when it is.
		 *
		 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
		 */
		dayChecked(value) {
			return !this.otherOpen && !this.openEndOpen && this.modelValue === value
		},

		/**
		 * Choose the open-end card: today is the first day, no last day yet.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
		 */
		openEnd() {
			this.otherChosen = false
			this.openEndChosen = true
			this.$emit('update:modelValue', this.namedValues[0])
			this.$emit('update:endValue', '')
		},

		/**
		 * The first day typed in the date group; with `range`, a last day that
		 * is empty or before it follows it.
		 *
		 * @param {string} value The first day, whole or being typed.
		 * @return {void}
		 *
		 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
		 */
		chooseFirst(value) {
			this.$emit('update:modelValue', value)
			const whole = /^\d{4}-\d{2}-\d{2}$/.test(value)
			if (this.range && whole && (this.endValue === '' || this.endValue < value)) {
				this.$emit('update:endValue', value)
			}
		},

		/**
		 * Choose "Een andere dag": the date group opens, empty.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
		 */
		openOther() {
			this.otherChosen = true
			this.openEndChosen = false
			if (this.namedValues.includes(this.modelValue)) {
				this.$emit('update:modelValue', '')
				if (this.range) {
					this.$emit('update:endValue', '')
				}
			}
		},
	},
}
</script>

<style scoped src="./choiceCard.css"></style>

<style scoped>
.pq-date-choices {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-xs, 0.5rem);
}

.pq-date-choices__part {
	margin-block: var(--utrecht-space-block-xs, 0.5rem) 0;
}

.pq-date-choices__other {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-3xs, 0.25rem);
	margin-block-start: var(--utrecht-space-block-xs, 0.5rem);
}
</style>
