<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A collection's rows as label and value pairs (`display: pairs`, board
	conduction/PtEnvironment: the environment's address, package, Nextcloud
	version, users and status as key/value lines rather than a one-row
	table). The columns and the words of each cell are the table's own.
-->
<template>
	<section class="pq-row-pairs" data-testid="mijn-row-pairs">
		<component :is="`h${level}`" v-if="label" class="utrecht-heading-3">
			{{ label }}
		</component>
		<dl v-for="(entry, index) in entries" :key="index" class="pq-row-pairs__row">
			<div v-for="pair in entry" :key="pair.label" class="pq-row-pairs__pair">
				<dt class="pq-row-pairs__label">{{ pair.label }}</dt>
				<dd class="pq-row-pairs__value">{{ pair.value }}</dd>
			</div>
		</dl>
		<p v-if="!loading && entries.length === 0" class="utrecht-paragraph">
			{{ translate('Nothing here yet.') }}
		</p>
	</section>
</template>

<script>
import { rowPairs } from '../../lib/rowPairs.js'
import { columnValue, deriveColumns, formatCell } from '../collections/cells.js'

/**
 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
 */
export default {
	name: 'RowPairs',

	props: {
		/** The block's rows. */
		rows: { type: Array, default: () => [] },
		/** The collection the rows come from, for its columns. */
		collection: { type: Object, default: null },
		/** The block's heading. */
		label: { type: String, default: '' },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** Whether the rows are still loading. */
		loading: { type: Boolean, default: false },
		/** The page translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	computed: {
		/**
		 * @return {Array<Array<{label: string, value: string}>>} Each row's pairs.
		 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
		 */
		entries() {
			const rows = Array.isArray(this.rows) ? this.rows : []
			const columns = deriveColumns(this.collection, rows)
			const options = { locale: this.locale, t: this.t || ((text) => text) }
			const cellText = (row, column) =>
				formatCell(columnValue(row, column), column.render, {
					...options,
					valueLabels: column.valueLabels,
				})
			return rows
				.map((row) => rowPairs(row, { columns, cellText }))
				.filter((pairs) => pairs.length > 0)
		},
	},

	methods: {
		/**
		 * @param {string} text The English text.
		 * @return {string} It in the page language.
		 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
		 */
		translate(text) {
			return this.t ? this.t(text) : text
		},
	},
}
</script>

<style scoped>
.pq-row-pairs__row {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
	gap: var(--nldesign-space-row-sm, 0.5rem) var(--nldesign-space-column, 1.5rem);
	margin: 0;
}

.pq-row-pairs__label {
	color: var(--nldesign-color-text-subtle, currentcolor);
	font-size: 0.875rem;
}

.pq-row-pairs__value {
	margin: 0;
	overflow-wrap: anywhere;
}
</style>
