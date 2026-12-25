<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Facts about a record as a description list in the Utrecht data list
	look: a <dl>, each fact a key and its value, on --utrecht-* tokens so the
	theme bridge colours it. Values are text.
-->
<template>
	<dl
		class="utrecht-data-list pq-description-list"
		:class="{ 'pq-description-list--pairs': pairs }"
		data-testid="mijn-description-list">
		<div
			v-for="item in items"
			:key="item.key"
			class="utrecht-data-list__item pq-description-list__item"
			:data-testid="itemTestid || undefined">
			<dt class="utrecht-data-list__item-key pq-description-list__key">
				{{ item.label }}
			</dt>
			<dd
				v-if="item.slot"
				class="utrecht-data-list__item-value pq-description-list__value">
				<slot :name="`value-${item.key}`" :item="item" />
			</dd>
			<dd
				v-else
				class="utrecht-data-list__item-value pq-description-list__value">
				{{ item.value }}
			</dd>
		</div>
	</dl>
</template>

<script>
/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export default {
	name: 'DescriptionList',

	props: {
		/** The facts: `{key, label, value}`. */
		items: { type: Array, required: true },
		/** A test id for each fact, or ''. */
		itemTestid: { type: String, default: '' },
		/** Whether the facts draw as label-over-value pairs in two columns, without row rules (detail-facts-as-pairs). */
		pairs: { type: Boolean, default: false },
	},
}
</script>

<style scoped>
.pq-description-list {
	display: grid;
	grid-template-columns: minmax(0, 1fr);
	margin: 0;
}

.pq-description-list__item {
	display: grid;
	grid-template-columns: minmax(8rem, 1fr) minmax(0, 2fr);
	gap: var(--utrecht-space-inline-md, 1rem);
	padding-block: var(--utrecht-space-block-sm, 0.5rem);
	border-block-end: 1px solid var(--utrecht-color-grey-90, #e6e6e6);
}

/* Rows: a set may draw the facts as its boards do (record-rows-tokens, board
   conduction/PtTicket "Details": a 120px label column, rows 10 apart with 12
   between label and value, no rule, the label 11px mono in capitals with
   0.88px between letters, the value 14px of weight 500). Without the tokens
   the rows keep the look above. */
.pq-description-list:not(.pq-description-list--pairs) {
	.pq-description-list__item {
		grid-template-columns:
			minmax(
				var(--nldesign-website-record-rows-key-min-width, 8rem),
				var(--nldesign-website-record-rows-key-max-width, 1fr)
			)
			minmax(0, 2fr);
		gap: var(
			--nldesign-website-record-rows-gap,
			var(--utrecht-space-inline-md, 1rem)
		);
		padding-block: var(
			--nldesign-website-record-rows-padding-block,
			var(--utrecht-space-block-sm, 0.5rem)
		);
		border-block-end-width: var(--nldesign-website-record-rows-rule-width, 1px);
	}

	.pq-description-list__key {
		font-family: var(--nldesign-website-record-rows-key-font-family, inherit);
		font-size: var(--nldesign-website-record-rows-key-font-size, inherit);
		text-transform: var(--nldesign-website-record-rows-key-text-transform, none);
		letter-spacing: var(
			--nldesign-website-record-rows-key-letter-spacing,
			normal
		);
		font-weight: var(
			--nldesign-website-record-rows-key-font-weight,
			var(--utrecht-data-list-item-key-font-weight, bold)
		);
		color: var(
			--nldesign-website-record-rows-key-color,
			var(
				--utrecht-data-list-item-key-color,
				var(--utrecht-document-color, inherit)
			)
		);
	}

	.pq-description-list__value {
		font-size: var(--nldesign-website-record-rows-value-font-size, inherit);
		font-weight: var(--nldesign-website-record-rows-value-font-weight, inherit);
	}
}

/* Pairs: the label small over its value, two to a row, a light rule under
   each fact (detail-facts-as-pairs, board kvk/PtStatus: 16 under the
   heading, rows 12 apart, 10 above each rule of #efefef, label 13 over a
   15 value of weight 500 with 3 between). */
.pq-description-list--pairs {
	grid-template-columns: repeat(2, minmax(0, 1fr));
	gap: var(--nldesign-website-record-pairs-row-gap, 12px)
		var(--nldesign-website-record-pairs-column-gap, 24px);
	margin-block-start: var(--nldesign-website-record-pairs-heading-gap, 16px);
}

.pq-description-list--pairs .pq-description-list__item {
	grid-template-columns: minmax(0, 1fr);
	gap: var(--nldesign-website-record-pairs-item-gap, 3px);
	padding-block: 0 var(--nldesign-website-record-pairs-rule-padding, 10px);
	border-block-end: 1px solid
		var(
			--nldesign-website-record-pairs-rule-color,
			color-mix(in srgb, CanvasText 6%, Canvas)
		);
}

.pq-description-list--pairs .pq-description-list__key {
	font-size: var(--nldesign-website-record-pairs-key-font-size, 0.8125rem);
	font-weight: var(--nldesign-website-record-pairs-key-font-weight, normal);
	color: var(
		--nldesign-website-record-pairs-key-color,
		var(--color-text-maxcontrast, #757575)
	);
}

.pq-description-list--pairs .pq-description-list__value {
	font-size: var(--nldesign-website-record-pairs-value-font-size, 0.9375rem);
	font-weight: var(--nldesign-website-record-pairs-value-font-weight, 500);
	white-space: pre-line;
}

@media (width < 36em) {
	.pq-description-list--pairs {
		grid-template-columns: minmax(0, 1fr);
	}

	.pq-description-list__item {
		grid-template-columns: minmax(0, 1fr);
		gap: 0.125rem;
	}
}

/* A long one-word term ("Verwerkersovereenkomst") breaks inside its
   column instead of running into the value. */
.pq-description-list__key {
	overflow-wrap: anywhere;
	hyphens: auto;
	font-weight: var(--utrecht-data-list-item-key-font-weight, bold);
	color: var(
		--utrecht-data-list-item-key-color,
		var(--utrecht-document-color, inherit)
	);
}

/* A long value with no space (an e-mail address, a url) breaks inside its
   column rather than running past the card (board commonground/PtInvoices
   "Factuuradres"). */
.pq-description-list__value {
	margin: 0;
	min-inline-size: 0;
	overflow-wrap: anywhere;
	color: var(
		--utrecht-data-list-item-value-color,
		var(--utrecht-document-color, inherit)
	);
}
</style>
