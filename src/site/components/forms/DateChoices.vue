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
				'pq-choice-card--checked': namedOpen && modelValue === day.value,
			}">
			<input
				:id="index === 0 ? id : `${id}-${index}`"
				:aria-labelledby="`${id}-${index}-text`"
				class="utrecht-radio-button utrecht-radio-button--html-input"
				:class="{ 'utrecht-radio-button--invalid': invalid }"
				type="radio"
				:name="id"
				:value="day.value"
				:checked="namedOpen && modelValue === day.value"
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
		<label
			v-if="range"
			class="pq-choice-card"
			:class="{ 'pq-choice-card--checked': severalOpen }">
			<input
				:id="`${id}-several`"
				:aria-labelledby="`${id}-several-text`"
				class="utrecht-radio-button utrecht-radio-button--html-input"
				:class="{ 'utrecht-radio-button--invalid': invalid }"
				type="radio"
				:name="id"
				value="several"
				:checked="severalOpen"
				:disabled="disabled"
				:aria-required="required ? 'true' : undefined"
				:aria-invalid="invalid ? 'true' : undefined"
				:aria-controls="`${id}-from`"
				:aria-expanded="severalOpen ? 'true' : 'false'"
				data-testid="date-choices-several"
				@change="openSeveral" />
			<span :id="`${id}-several-text`" class="pq-choice-card__label">{{
				severalDaysLabel
			}}</span>
		</label>
		<div
			v-if="severalOpen"
			class="pq-date-choices__other"
			data-testid="date-choices-range">
			<p :id="`${id}-range-hint`" class="utrecht-form-field-description">
				{{ hint }}
			</p>
			<span :id="`${id}-from-label`" class="pq-date-choices__day-label">{{
				firstDayLabel
			}}</span>
			<DateInputGroup
				:id="`${id}-from`"
				:modelValue="modelValue"
				:required="required"
				v-bind="boxes"
				@update:modelValue="(value) => $emit('update:modelValue', value)" />
			<span :id="`${id}-until-label`" class="pq-date-choices__day-label">{{
				lastDayLabel
			}}</span>
			<DateInputGroup
				:id="`${id}-until`"
				:modelValue="endValue"
				v-bind="boxes"
				@update:modelValue="(value) => $emit('update:endValue', value)" />
		</div>
		<div v-if="otherOpen" class="pq-date-choices__other">
			<p :id="`${id}-date-hint`" class="utrecht-form-field-description">
				{{ hint }}
			</p>
			<DateInputGroup
				:id="`${id}-date`"
				:modelValue="modelValue"
				:required="required"
				v-bind="boxes"
				@update:modelValue="(value) => $emit('update:modelValue', value)" />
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
 * group. The value is the same `yyyy-mm-dd` the date group sends. With
 * `range`, "Meerdere dagen" asks a first and a last day; the last day comes
 * back as `update:endValue` (REQ-SDR-001).
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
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
		/** Whether the question also fills a last day (REQ-SDR-001). */
		range: { type: Boolean, default: false },
		/** The last day of a range: '', `yyyy-mm-dd`, or a date being typed. */
		endValue: { type: String, default: '' },
		/** The card that asks a first and a last day. */
		severalDaysLabel: { type: String, default: 'Meerdere dagen' },
		/** The label over the first day. */
		firstDayLabel: { type: String, default: 'Eerste dag' },
		/** The label over the last day. */
		lastDayLabel: { type: String, default: 'Laatste dag' },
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
	},

	emits: ['update:modelValue', 'update:endValue'],

	data() {
		return { otherChosen: false, severalChosen: false }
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
			return (
				!this.severalOpen
				&& (this.otherChosen
					|| (this.modelValue !== ''
						&& !this.namedValues.includes(this.modelValue)))
			)
		},

		/**
		 * Whether "Meerdere dagen" is chosen: picked, or a last day that is
		 * another day than the first.
		 *
		 * @return {boolean} True when the first and the last day show.
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		severalOpen() {
			return (
				this.range
				&& (this.severalChosen
					|| (this.endValue !== '' && this.endValue !== this.modelValue))
			)
		},

		/**
		 * What every day, month and year group of this question shares.
		 *
		 * @return {object} The group's props.
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		boxes() {
			return {
				invalid: this.invalid,
				disabled: this.disabled,
				dayLabel: this.dayLabel,
				monthLabel: this.monthLabel,
				yearLabel: this.yearLabel,
			}
		},

		/**
		 * Whether a named day may show as chosen: neither group is open.
		 *
		 * @return {boolean} True when a named day card may be checked.
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		namedOpen() {
			return !this.otherOpen && !this.severalOpen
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
			this.severalChosen = false
			this.clearEnd()
			this.$emit('update:modelValue', value)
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
			this.severalChosen = false
			this.clearEnd()
			if (this.namedValues.includes(this.modelValue)) {
				this.$emit('update:modelValue', '')
			}
		},

		/**
		 * Choose "Meerdere dagen": the first and the last day open, the
		 * first day kept.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		openSeveral() {
			this.severalChosen = true
			this.otherChosen = false
		},

		/**
		 * A one-day answer empties a last day typed before.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		clearEnd() {
			if (this.range && this.endValue !== '') {
				this.$emit('update:endValue', '')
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

.pq-date-choices__day-label {
	font-weight: var(--utrecht-form-label-font-weight, bold);
}

.pq-date-choices__other {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-3xs, 0.25rem);
	margin-block-start: var(--utrecht-space-block-xs, 0.5rem);
}
</style>
