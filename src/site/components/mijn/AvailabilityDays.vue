<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A collection's day rows as availability over a period (`display:
	availability`, board conduction/PtEnvironment "Beschikbaarheid, laatste 30
	dagen"): one card with its heading inside, the figure over the last
	`block.days` days, one mark per day and each incident written out. The
	rows are the block's own, so on a record page they are the open
	environment's only (`recordField`).
-->
<template>
	<article class="pq-availability-days" data-testid="mijn-availability">
		<header v-if="label" class="pq-availability-days__head">
			<component :is="`h${level}`" class="utrecht-heading-3">
				{{ label }}
			</component>
		</header>
		<AvailabilityMarks
			v-if="figure !== null"
			:figure="percent(figure)"
			:marks="marks"
			:incidents="incidents"
			:marksLabel="tr('Availability per day')" />
		<Skeleton v-else-if="loading" :label="tr('Loading')" />
		<EmptyState v-else :text="tr('Nothing here yet.')" />
	</article>
</template>

<script>
import AvailabilityMarks from './AvailabilityMarks.vue'
import EmptyState from './EmptyState.vue'
import Skeleton from './Skeleton.vue'
import {
	dayMarks,
	incidentLines,
	percentFormat,
	periodDays,
	periodUptime,
	rowsByDay,
} from '../../widgets/nlOwnAvailability/availability.js'
import { dateLocale, longDate } from './dates.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 */
export default {
	name: 'AvailabilityDays',

	components: { AvailabilityMarks, EmptyState, Skeleton },

	props: {
		/** The block (`days`: the period, 30 by default). */
		block: { type: Object, required: true },
		/** One row per day of the open record. */
		rows: { type: Array, required: true },
		/** The heading inside the card. */
		label: { type: String, default: '' },
		/** Its level. */
		level: { type: Number, default: 2 },
		/** True while the rows are read. */
		loading: { type: Boolean, default: false },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The collection, accepted so it does not land on the card as an attribute. */
		collection: { type: Object, default: null },
	},

	computed: {
		/**
		 * @return {Function} The translator.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {(day: string) => string} Writes a day out in the page language.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		dayText() {
			return (day) => longDate(day, this.locale)
		},

		/**
		 * @return {Array<string>} The period's days, oldest first, taken again with the rows.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		period() {
			const days = Number(this.block?.days)
			const count = Number.isInteger(days) && days >= 1 ? days : 30
			return this.rows ? periodDays(count, new Date()) : []
		},

		/**
		 * @return {Map<string, object>} The rows by day; recordField already narrowed them.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		byDay() {
			return rowsByDay(this.rows, '')
		},

		/**
		 * @return {number|null} The availability over the period.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		figure() {
			return periodUptime(this.period, this.byDay)
		},

		/**
		 * @return {(value: number) => string} Formats a percentage.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		percent() {
			return percentFormat(dateLocale(this.locale))
		},

		/**
		 * @return {Array<object>} One mark per day.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		marks() {
			return dayMarks(
				this.period,
				this.byDay,
				this.percent,
				this.dayText,
				this.tr,
			)
		},

		/**
		 * @return {Array<{key: string, day: string, text: string}>} Each incident as a line.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		incidents() {
			return incidentLines(
				{ days: this.period, byDay: this.byDay },
				{ dayText: this.dayText, tr: this.tr },
			)
		},
	},
}
</script>

<style scoped>
.pq-availability-days {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
	padding: 1.5rem;
	border: 1px solid
		var(--nldesign-color-border-dark, var(--utrecht-color-grey-80, currentcolor));
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
}

.pq-availability-days__head > * {
	margin-block: 0 0.75rem;
}
</style>
