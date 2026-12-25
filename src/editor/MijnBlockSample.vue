<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="pq-mijn-block-sample"
		:data-block-type="blockType"
		data-testid="mijn-block-sample">
		<h3 v-if="label" class="utrecht-heading-3 pq-mijn-block-sample__heading">
			{{ label }}
		</h3>
		<ul v-if="items.length > 0" class="pq-mijn-block-sample__items">
			<li
				v-for="(item, index) in items"
				:key="index"
				class="pq-mijn-block-sample__item">
				{{ item }}
			</li>
		</ul>
	</section>
</template>

<script>
/**
 * What a `mijn<Type>` block widget draws in the editor while no preview
 * account is chosen: the block's heading and the sample rows of its type
 * (mijn-pages-on-grid REQ-MPG-001, REQ-MPG-006). The resident's own rows are
 * drawn by the contribution page, never here, so the editor reads no
 * resident data.
 */
export default {
	name: 'MijnBlockSample',

	props: {
		/** The contribution block this widget shows: `{app, page, type, collection}`. */
		block: { type: Object, default: () => ({}) },
		/** The block's heading. */
		label: { type: String, default: '' },
		/** The sample rows of the block's type. */
		sample: { type: Array, default: () => [] },
	},

	computed: {
		/** @return {string} The block type. */
		blockType() {
			return String(this.block?.type || '')
		},

		/** @return {Array<string>} The rows to draw, as text. */
		items() {
			return this.sample.map((item) => String(item)).slice(0, 5)
		},
	},
}
</script>

<style scoped>
.pq-mijn-block-sample {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline, 4px);
	color: var(--color-main-text);
}

.pq-mijn-block-sample__heading {
	margin: 0;
}

.pq-mijn-block-sample__items {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-mijn-block-sample__item {
	padding: calc(2 * var(--default-grid-baseline, 4px)) 0;
	border-block-end: 1px solid var(--color-border);
}
</style>
