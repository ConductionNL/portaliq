<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `serviceLevels` block: how the operator did this month against the
	service levels of the organisation's agreement, from its collection's
	serviceLevels provider, under the provider's label. Each target reads its
	promise, this month's average and how far within (or over) the target it
	is. Loading shows a skeleton, a failed read an alert with "Opnieuw
	proberen", and an answer without targets nothing at all (board
	conduction/PtTickets "De maand tegen de afspraken").
-->
<template>
	<section
		v-if="recordId && !empty"
		class="pq-service-levels"
		:aria-labelledby="heading ? headingId : undefined"
		data-testid="mijn-service-levels-block">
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
			:text="tr('The service levels could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="load" />
		<ul v-else class="pq-service-levels__list">
			<li
				v-for="row in rows"
				:key="row.key"
				class="pq-service-levels__row"
				data-testid="mijn-service-level-row">
				<strong class="pq-service-levels__label">{{ row.label }}</strong>
				<span class="pq-service-levels__line">{{ row.target }}</span>
				<span class="pq-service-levels__line">{{ row.average }}</span>
				<span
					v-if="row.margin"
					class="pq-service-levels__margin"
					:class="`pq-service-levels__margin--${row.margin.tone}`"
					data-testid="mijn-service-level-margin">
					{{ row.margin.label }}
				</span>
			</li>
		</ul>
	</section>
</template>

<script>
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { loadRecordAnswer, recordIdOf } from './recordAnswer.js'
import { serviceLevelRows } from './serviceLevelRows.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
 */
export default {
	name: 'ServiceLevelsBlock',

	components: { LoadError, Skeleton },

	props: {
		/** The normalised block: `collection`, `label?`. */
		block: { type: Object, required: true },
		/** The collection, with its `serviceLevels` declaration. */
		collection: { type: Object, default: null },
		/** The open record (the client organisation). */
		record: { type: Object, default: null },
		/** The shared portal api (`fetchServiceLevels`). */
		api: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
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
				|| this.collection?.serviceLevels?.label
				|| ''
			)
		},

		/**
		 * @return {string} The heading's id.
		 */
		headingId() {
			return `pq-service-levels-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * @return {Array<object>} Every target with its average and margin.
		 */
		rows() {
			return serviceLevelRows(this.answer?.serviceLevels, this.tr)
		},

		/**
		 * @return {boolean} Whether the answer holds no target.
		 */
		empty() {
			return this.answer !== null && !this.failed && this.rows.length === 0
		},
	},

	watch: {
		/**
		 * Another record opened: read its service levels.
		 *
		 * @return {void}
		 */
		recordId() {
			this.load()
		},
	},

	/**
	 * Read the open record's service levels on arrival.
	 */
	created() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the service levels; a read that fails says so, it is not "none".
		 *
		 * @return {Promise<void>}
		 */
		load() {
			return loadRecordAnswer(this, {
				api: this.api,
				fetch: 'fetchServiceLevels',
				list: 'serviceLevels',
			})
		},
	},
}
</script>

<style scoped>
/* Tokens only; the defaults follow the appointments block's rows. */
.pq-service-levels__list {
	display: flex;
	flex-direction: column;
	gap: var(--nldesign-website-service-level-gap, 14px);
	margin: var(--nldesign-website-service-level-list-margin, 12px) 0 0;
	padding: 0;
	list-style: none;
}

.pq-service-levels__row {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: var(--nldesign-website-service-level-row-gap, 4px);
	font-size: var(--nldesign-website-service-level-font-size, 15px);
}

.pq-service-levels__label {
	font-weight: var(--nldesign-website-service-level-label-font-weight, 500);
}

.pq-service-levels__line {
	color: var(
		--nldesign-website-service-level-line-color,
		var(--nldesign-website-color-text-muted, inherit)
	);
	font-size: var(--nldesign-website-service-level-line-font-size, 14px);
}

.pq-service-levels__margin {
	padding: var(--nldesign-website-service-level-badge-padding, 4px 10px);
	border-radius: var(--nldesign-website-service-level-badge-radius, 0);
	font-size: var(--nldesign-website-service-level-badge-font-size, 13px);
	font-weight: var(--nldesign-website-service-level-badge-font-weight, 500);
}

.pq-service-levels__margin--success {
	background: var(
		--nldesign-website-account-task-badge-success-background,
		var(--nldesign-color-primary-light, transparent)
	);
	color: var(--nldesign-website-account-task-badge-success-color, inherit);
}

.pq-service-levels__margin--warning {
	background: var(
		--nldesign-website-account-task-badge-warning-background,
		var(--nldesign-color-warning-light, transparent)
	);
	color: var(--nldesign-website-account-task-badge-warning-color, inherit);
}
</style>
