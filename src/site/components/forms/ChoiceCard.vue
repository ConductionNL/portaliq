<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	One radio as a card (NL Design System "Radio Group" as cards): the
	label is the card, the radio its first child, the slot its text. Every
	attribute and listener the caller adds (id, value, aria-*, data-testid,
	@change) lands on the radio itself.
-->
<template>
	<label
		class="pq-choice-card"
		:class="[cardClass, { 'pq-choice-card--checked': checked }]">
		<input
			class="utrecht-radio-button utrecht-radio-button--html-input"
			:class="{ 'utrecht-radio-button--invalid': invalid }"
			type="radio"
			:name="name"
			v-bind="$attrs"
			:checked="checked"
			:disabled="disabled"
			:aria-required="required ? 'true' : undefined"
			:aria-invalid="invalid ? 'true' : undefined" />
		<slot />
	</label>
</template>

<script>
import '@utrecht/radio-button-css/dist/index.css'

/**
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
export default {
	name: 'ChoiceCard',
	inheritAttrs: false,
	props: {
		/** The radio group's name. */
		name: { type: String, required: true },
		/** Whether this card is the chosen one. */
		checked: { type: Boolean, default: false },
		/** Whether an answer is required. */
		required: { type: Boolean, default: false },
		/** Whether the field has an error. */
		invalid: { type: Boolean, default: false },
		/** Whether the card is disabled. */
		disabled: { type: Boolean, default: false },
		/** An extra class for the card. */
		cardClass: { type: String, default: '' },
	},
}
</script>

<style scoped src="./choiceCard.css"></style>
