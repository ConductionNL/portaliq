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
		v-if="shown"
		data-testid="mijn-service-levels-block"
		class="pq-service-levels"
		:aria-labelledby="heading ? headingId : undefined">
		<component
			:is="`h${level}`"
			v-if="heading"
			:id="headingId"
			data-testid="mijn-service-levels-heading"
			class="utrecht-heading-3">
			{{ heading }}
		</component>
		<ul v-if="rows.length" class="pq-service-levels__list">
			<li
				v-for="row in rows"
				:key="row.key"
				data-testid="mijn-service-level-row"
				class="pq-service-levels__row">
				<strong class="pq-service-levels__label">{{ row.label }}</strong>
				<span class="pq-service-levels__line">{{ row.target }}</span>
				<span class="pq-service-levels__line">{{ row.average }}</span>
				<span
					v-if="row.margin"
					data-testid="mijn-service-level-margin"
					class="pq-service-levels__margin"
					:class="[`pq-service-levels__margin--${row.margin.tone}`]">
					{{ row.margin.label }}
				</span>
			</li>
		</ul>
		<LoadError
			v-else-if="failed"
			:retryLabel="tr('Try again')"
			:text="tr('The service levels could not be loaded.')"
			@retry="load" />
		<Skeleton v-else :rows="2" :label="tr('Loading')" />
	</section>
</template>

<script>
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { loadRecordAnswer, recordIdOf } from './recordAnswer.js'
import { serviceLevelRows } from './serviceLevelRows.js'
import { serviceLevelsReader } from './serviceLevelsApi.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
 */
export default {
	name: 'ServiceLevelsBlock',

	components: { LoadError, Skeleton },

	props: {
		/** The shared portal api; its `request` reads the figures. */
		api: { type: Object, default: null },
		/** The normalised block: `collection`, `label?`, `eachRecord?`. */
		block: { type: Object, required: true },
		/** The collection, with its `serviceLevels` declaration. */
		collection: { type: Object, default: null },
		/** An answer to start from, for a test. */
		initialAnswer: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** The record the figures are about (the client organisation). */
		record: { type: Object, default: null },
		/** The site translator. */
		t: { type: Function, default: null },
	},

	data() {
		return { failed: false, answer: this.initialAnswer }
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {Array<object>} Every target with its average and margin.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		rows() {
			return serviceLevelRows(this.answer?.serviceLevels, this.tr)
		},

		/**
		 * Drawn while it loads, fails or has targets; an answer without
		 * targets draws nothing.
		 *
		 * @return {boolean} Whether the card is drawn.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		shown() {
			const answered = this.answer !== null && !this.failed
			return this.recordId !== '' && !(answered && this.rows.length === 0)
		},

		/**
		 * @return {string} The record's id, or ''.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		recordId() {
			return recordIdOf(this.record)
		},

		/**
		 * @return {string} The block's label, else the served one, else the declared one.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		heading() {
			return (
				[
					this.block?.label,
					this.answer?.label,
					this.collection?.serviceLevels?.label,
				].find((text) => typeof text === 'string' && text !== '') || ''
			)
		},

		/**
		 * @return {string} The heading's id, one per record when the block draws each.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		headingId() {
			const own = this.block?.eachRecord === true ? `-${this.recordId}` : ''
			return `pq-service-levels-${this.block?.collection || ''}${own}`.replace(
				/[^A-Za-z0-9_-]/g,
				'',
			)
		},
	},

	watch: {
		/**
		 * Another record: read its figures.
		 *
		 * @return {void}
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		recordId() {
			this.load()
		},
	},

	/**
	 * Read the figures on arrival, unless a test handed an answer.
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
	 */
	created() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the figures; a read that fails says so, it is not "none".
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
		 */
		load() {
			return loadRecordAnswer(this, {
				api: serviceLevelsReader(this.api),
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
