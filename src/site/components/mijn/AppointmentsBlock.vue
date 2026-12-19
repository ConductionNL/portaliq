<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	An `appointments` block on a record's page: the appointments the
	organisation marked for the person the record is about, from its
	collection's appointments provider, under the provider's label. Each one is
	a date tile (the month over the day), its title, one line of when and
	where, and a badge saying whether it is still to come. Loading shows a
	skeleton, a failed read an alert with "Opnieuw proberen", and an answer
	without appointments nothing at all: a card that would say "no
	appointments" is noise in a side column (board kvk/PtStatus "Afspraak").
-->
<template>
	<section
		v-if="recordId && !empty"
		class="pq-appointments-block"
		:aria-labelledby="heading ? headingId : undefined"
		data-testid="mijn-appointments-block">
		<component
			:is="`h${level}`"
			v-if="heading"
			:id="headingId"
			class="utrecht-heading-3">
			{{ heading }}
		</component>
		<Skeleton
			v-if="answer === null && !failed"
			:label="tr('Loading')"
			:rows="2" />
		<LoadError
			v-else-if="failed"
			:text="tr('Your appointments could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="load" />
		<ul v-else class="pq-appointments-block__list">
			<li
				v-for="row in rows"
				:key="row.key"
				class="pq-appointments-block__row"
				data-testid="mijn-appointment-row">
				<span
					v-if="row.tile"
					class="pq-appointments-block__tile"
					data-testid="mijn-appointment-tile">
					<span class="pq-appointments-block__month" aria-hidden="true">{{
						row.tile.month
					}}</span>
					<span class="pq-appointments-block__day" aria-hidden="true">{{
						row.tile.day
					}}</span>
				</span>
				<span class="pq-appointments-block__words">
					<strong class="pq-appointments-block__title">{{
						row.title
					}}</strong>
					<span v-if="row.line" class="pq-appointments-block__line">{{
						row.line
					}}</span>
					<span
						v-if="row.badge"
						class="pq-appointments-block__badge"
						:class="`pq-appointments-block__badge--${row.badge.tone}`"
						data-testid="mijn-appointment-badge">
						{{ row.badge.label }}
					</span>
				</span>
			</li>
		</ul>
	</section>
</template>

<script>
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { appointmentRows } from './appointmentRows.js'
import { loadRecordAnswer, recordIdOf } from './recordAnswer.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-an-appointments-block-draws-an-appointment-as-a-date-tile-a-title-a-line-and-a-badge
 */
export default {
	name: 'AppointmentsBlock',

	components: { LoadError, Skeleton },

	props: {
		/** The normalised block: `collection`, `label?`. */
		block: { type: Object, required: true },
		/** The collection, with its `appointments` declaration. */
		collection: { type: Object, default: null },
		/** The open record (the case). */
		record: { type: Object, default: null },
		/** The shared portal api (`fetchAppointments`). */
		api: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Now; a test passes a fixed moment. */
		today: { type: Date, default: null },
		/** An answer to start from, for a test. */
		initialAnswer: { type: Object, default: null },
	},

	data() {
		return { answer: this.initialAnswer, failed: false }
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The open record's id, or ''.
		 */
		recordId() {
			return recordIdOf(this.record)
		},

		/**
		 * @return {string} The block's label, else the provider's.
		 */
		heading() {
			return (
				this.block?.label
				|| this.answer?.label
				|| this.collection?.appointments?.label
				|| ''
			)
		},

		/**
		 * @return {string} The heading's id.
		 */
		headingId() {
			return `pq-appointments-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * The rows: every appointment with its tile, line and badge.
		 *
		 * @return {Array<object>} The rows.
		 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-an-appointments-block-draws-an-appointment-as-a-date-tile-a-title-a-line-and-a-badge
		 */
		rows() {
			return appointmentRows(this.answer?.appointments, {
				tr: this.tr,
				locale: this.locale,
				today: this.today || new Date(),
			})
		},

		/**
		 * Whether the card draws nothing: a record with no appointments.
		 *
		 * @return {boolean} True when the answer holds none.
		 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-record-without-appointments-draws-no-card
		 */
		empty() {
			return this.answer !== null && !this.failed && this.rows.length === 0
		},
	},

	watch: {
		/**
		 * Another record opened: read its appointments.
		 *
		 * @return {void}
		 */
		recordId() {
			this.load()
		},
	},

	/**
	 * Read the open record's appointments on arrival.
	 */
	created() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the appointments; a read that fails says so, it is not "none".
		 *
		 * @return {Promise<void>}
		 */
		load() {
			return loadRecordAnswer(this, {
				api: this.api,
				fetch: 'fetchAppointments',
				list: 'appointments',
			})
		},
	},
}
</script>

<style scoped>
/* The appointments, as board kvk/PtStatus draws them: a bordered date tile
   with the month on the set's own strip over the day, the title, the line and
   the badge. Tokens only; the defaults are the board's values. */
.pq-appointments-block__list {
	display: flex;
	flex-direction: column;
	gap: var(--nldesign-website-appointment-gap, 14px);
	margin: var(--nldesign-website-appointment-list-margin, 12px) 0 0;
	padding: 0;
	list-style: none;
}

.pq-appointments-block__row {
	display: flex;
	align-items: flex-start;
	gap: var(--nldesign-website-appointment-row-gap, 14px);
}

.pq-appointments-block__tile {
	flex: none;
	display: flex;
	flex-direction: column;
	inline-size: var(--nldesign-website-appointment-tile-width, 56px);
	border: var(--nldesign-website-appointment-tile-border-width, 1px) solid
		var(
			--nldesign-website-appointment-tile-border-color,
			var(--nldesign-website-account-panel-border-color, currentcolor)
		);
	border-radius: var(--nldesign-website-appointment-tile-radius, 0);
	text-align: center;
}

.pq-appointments-block__month {
	display: block;
	padding: var(--nldesign-website-appointment-month-padding, 3px) 0;
	background: var(
		--nldesign-website-appointment-month-background,
		var(
			--nldesign-website-account-checklist-done-background,
			var(--nldesign-color-primary, currentcolor)
		)
	);
	color: var(--nldesign-website-appointment-month-color, Canvas);
	font-size: var(--nldesign-website-appointment-month-font-size, 11px);
	font-weight: var(--nldesign-website-appointment-month-font-weight, 700);
	text-transform: uppercase;
}

.pq-appointments-block__day {
	display: block;
	padding: var(--nldesign-website-appointment-day-padding, 4px) 0;
	color: var(
		--nldesign-website-appointment-day-color,
		var(
			--nldesign-website-heading-color,
			var(--utrecht-heading-color, CanvasText)
		)
	);
	font-size: var(--nldesign-website-appointment-day-font-size, 24px);
	font-weight: var(--nldesign-website-appointment-day-font-weight, 700);
}

.pq-appointments-block__words {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: var(--nldesign-website-appointment-words-gap, 4px);
	min-inline-size: 0;
	font-size: var(--nldesign-website-appointment-font-size, 15px);
}

.pq-appointments-block__title {
	font-weight: var(--nldesign-website-appointment-title-font-weight, 500);
}

.pq-appointments-block__line {
	color: var(
		--nldesign-website-appointment-line-color,
		var(
			--nldesign-website-account-task-meta-color,
			var(--nldesign-website-color-text-muted, inherit)
		)
	);
	font-size: var(--nldesign-website-appointment-line-font-size, 14px);
	font-weight: var(--nldesign-website-appointment-line-font-weight, 300);
}

.pq-appointments-block__badge {
	padding: var(--nldesign-website-appointment-badge-padding, 4px 10px);
	border-radius: var(--nldesign-website-appointment-badge-radius, 0);
	font-size: var(--nldesign-website-appointment-badge-font-size, 13px);
	font-weight: var(--nldesign-website-appointment-badge-font-weight, 500);
	line-height: var(--nldesign-website-appointment-badge-line-height, 16px);
}

.pq-appointments-block__badge--past {
	background: var(
		--nldesign-website-appointment-badge-past-background,
		var(
			--nldesign-website-account-task-badge-success-background,
			var(--nldesign-color-primary-light, transparent)
		)
	);
	color: var(
		--nldesign-website-appointment-badge-past-color,
		var(--nldesign-website-account-task-badge-success-color, inherit)
	);
}

.pq-appointments-block__badge--planned {
	background: var(
		--nldesign-website-appointment-badge-planned-background,
		var(--nldesign-color-primary-light, transparent)
	);
	color: var(--nldesign-website-appointment-badge-planned-color, inherit);
}
</style>
