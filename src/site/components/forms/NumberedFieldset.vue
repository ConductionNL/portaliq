<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<fieldset
		class="utrecht-form-fieldset pq-numbered-fieldset"
		data-testid="numbered-fieldset">
		<legend
			v-if="legend !== '' || number > 0"
			class="utrecht-form-fieldset__legend pq-numbered-fieldset__legend">
			<span
				v-if="number > 0"
				class="pq-numbered-fieldset__number"
				aria-hidden="true"
				data-testid="numbered-fieldset-number"
				>{{ number }}</span
			>
			<span v-if="number > 0" class="pq-numbered-fieldset__sr">{{
				numberLabel
			}}</span>
			{{ legend }}
		</legend>
		<slot />
	</fieldset>
</template>

<script>
/**
 * A numbered block of questions (PtForm "Eén pagina", design-system#1593):
 * a fieldset whose legend carries the block's number in the house mark and its title.
 * A screen reader hears "Deel 2: Je omgeving"; the hex itself is decoration.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
 */
export default {
	name: 'NumberedFieldset',

	props: {
		/** The block's number from 1; 0 draws no number. */
		number: { type: Number, default: 0 },
		/** The block's title. */
		legend: { type: String, default: '' },
		/** The spoken number, e.g. "Deel 2:"; the bare number when empty. */
		numberText: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {string} The words a screen reader hears before the title.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		numberLabel() {
			return this.numberText !== '' ? this.numberText : `${this.number}.`
		},
	},
}
</script>

<style scoped>
.pq-numbered-fieldset {
	margin-block-end: var(--utrecht-space-block-lg, 24px);
}

.pq-numbered-fieldset__legend {
	display: flex;
	align-items: center;
	gap: 12px;
	font-weight: var(--utrecht-heading-3-font-weight, bold);
}

/* The number in the portal's house mark (Conduction: a hexagon, commonground:
   its diamond, any other portal a plain block), on the set's primary colour. */
.pq-numbered-fieldset__number {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	inline-size: 32px;
	block-size: 36px;
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	background: var(--utrecht-button-primary-action-background-color, Highlight);
	color: var(--utrecht-button-primary-action-color, HighlightText);
}

.pq-numbered-fieldset__sr {
	position: absolute;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}
</style>
