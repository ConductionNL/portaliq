<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A choice card that opens more of the form when chosen ("Een andere dag",
	"Iets anders"): one label, the part it controls and whether that part
	is open. Every other attribute and listener (id, value, data-testid,
	@change) lands on the radio, as on ChoiceCard.
-->
<template>
	<ChoiceCard
		v-bind="$attrs"
		:name="name"
		:checked="checked"
		:required="required"
		:invalid="invalid"
		:disabled="disabled"
		:aria-labelledby="textId"
		:aria-controls="controls"
		:aria-expanded="checked ? 'true' : 'false'">
		<span :id="textId" class="pq-choice-card__label">{{ label }}</span>
	</ChoiceCard>
</template>

<script>
import ChoiceCard from './ChoiceCard.vue'

/**
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
export default {
	name: 'ChoiceOpener',

	components: { ChoiceCard },

	inheritAttrs: false,

	props: {
		/** The radio group's name. */
		name: { type: String, required: true },
		/** Whether this card is chosen, and so the part it opens is open. */
		checked: { type: Boolean, default: false },
		/** Whether the group needs an answer. */
		required: { type: Boolean, default: false },
		/** Whether the group's answer is invalid. */
		invalid: { type: Boolean, default: false },
		/** Whether the group is disabled. */
		disabled: { type: Boolean, default: false },
		/** The id of the card's text, which names the radio. */
		textId: { type: String, required: true },
		/** The id of the part the card opens. */
		controls: { type: String, required: true },
		/** The card's text. */
		label: { type: String, default: '' },
	},
}
</script>
