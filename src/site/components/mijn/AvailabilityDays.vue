<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A collection's day rows as availability over a period (`display:
	availability`, board conduction/PtEnvironment "Beschikbaarheid, laatste 30
	dagen"): the figure over the last `block.days` days, one mark per day and
	each incident written out. The rows are the block's own, so on a record
	page they are the open environment's only (`recordField`).
-->
<template>
	<section
		class="pq-availability-days"
		:aria-labelledby="label ? headingId : undefined"
		data-testid="mijn-availability">
		<component
			:is="`h${level}`"
			v-if="label"
			:id="headingId"
			class="utrecht-heading-3">
			{{ label }}
		</component>
		<Skeleton v-if="loading && figure === null" :label="tr('Loading')" />
		<EmptyState v-else-if="figure === null" :text="tr('Nothing here yet.')" />
		<div v-else class="pq-availability-days__card">
			<AvailabilityMarks
				:figure="percent(figure)"
				:marks="marks"
				:incidents="incidentItems"
				:marksLabel="tr('Availability per day')" />
		</div>
	</section>
</template>

<script>
import AvailabilityMarks from './AvailabilityMarks.vue'
import EmptyState from './EmptyState.vue'
import Skeleton from './Skeleton.vue'
import {
	dayMarks,
	percentFormat,
	periodDays,
	periodIncidents,
	periodUptime,
	rowsByDay,
} from '../../widgets/nlOwnAvailability/availability.js'
import { dateLocale, longDate } from './dates.js'
import { mijnTranslator } from './translator.js'

let counter = 0

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 */
export default {
	name: 'AvailabilityDays',

	components: { AvailabilityMarks, EmptyState, Skeleton },

	props: {
		/** The block's rows: one per environment and day. */
		rows: { type: Array, required: true },
		/** The block (`days`, the period in days, 30 by default). */
		block: { type: Object, required: true },
		/** The collection the rows come from. */
		collection: { type: Object, default: null },
		/** The block's heading. */
		label: { type: String, default: '' },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** Whether the rows are still being read. */
		loading: { type: Boolean, default: false },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	data() {
		counter += 1
		return { headingId: `pq-availability-days-${counter}` }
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
		 * @return {Array<string>} The period's days, oldest first.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		period() {
			// Taken again whenever the rows are read again.
			void this.rows
			const days = Number(this.block?.days)
			return periodDays(
				Number.isInteger(days) && days >= 1 ? days : 30,
				new Date(),
			)
		},

		/**
		 * @return {Map<string, object>} The rows by day.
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
				(day) => longDate(day, this.locale),
				this.tr,
			)
		},

		/**
		 * @return {Array<{key: string, day: string, text: string}>} Each incident as a line.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		incidentItems() {
			return periodIncidents(this.period, this.byDay).map((incident) => {
				const date = longDate(incident.day, this.locale)
				const line =
					incident.minutes === null
						? this.tr('Outage on {date}', { date })
						: this.tr('{minutes} min. down on {date}', {
								minutes: incident.minutes,
								date,
							})
				return {
					key: incident.key,
					day: incident.day,
					text: incident.text !== '' ? `${line}: ${incident.text}` : line,
				}
			})
		},
	},
}
</script>

<style scoped>
.pq-availability-days {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-availability-days__card {
	padding: 1.5rem;
	border: 1px solid
		var(--nldesign-color-border-dark, var(--utrecht-color-grey-80, currentcolor));
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
}
</style>
