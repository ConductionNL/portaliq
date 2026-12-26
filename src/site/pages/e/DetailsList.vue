<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The label and value rows a register holds about the resident or their
	company, one row per detail.
-->
<template>
	<dl class="pq-details__list">
		<div v-for="row in rows" :key="row.label" class="pq-details__row">
			<dt>{{ row.label }}</dt>
			<dd>{{ row.value }}</dd>
		</div>
	</dl>
</template>

<script>
/**
 * Shared by the person and the company part of RegisteredDetailsPage.
 *
 * @spec openspec/specs/registered-details/spec.md
 */
export default {
	name: 'DetailsList',

	props: {
		/** The rows, each `{label, value}`. */
		rows: { type: Array, default: () => [] },
	},
}
</script>

<style scoped>
.pq-details__row {
	display: grid;
	grid-template-columns: minmax(8rem, 1fr) 2fr;
	gap: var(--utrecht-space-inline-md, 1rem);
}

.pq-details__row dt {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-details__row dd {
	margin: 0;
}
</style>
