<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div class="pq-choice-pills" data-testid="choice-pills">
		<label
			v-for="(option, index) in options"
			:key="String(option.value)"
			class="pq-choice-pill"
			:class="{
				'pq-choice-pill--checked': isChecked(option),
				'pq-choice-pill--disabled': option.disabled === true,
			}">
			<input
				:id="index === 0 ? id : `${id}-${index}`"
				:data-testid="`${id}-pill-${option.value}`"
				type="radio"
				class="pq-choice-pill__input"
				v-bind="radio(option)"
				@change="choose(option)" />
			<span class="pq-choice-pill__label">{{ option.label }}</span>
		</label>
	</div>
</template>

<script>
/**
 * Choice pills: a single choice drawn as a row of chips, one radio per option
 * inside the fieldset FieldShell draws (board conduction/PtTicketNew, "Waar
 * gebeurde het" and "In welke app"). It sends the same value the select it
 * replaces would; a list that ends with Anders and N.v.t. shows them as the
 * last two pills. The first radio carries the field's own id, so an error
 * summary link lands on it.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-pills
 */
export default {
	name: 'ChoicePills',

	props: {
		/** The field's id: the radio group's name and the first radio's id. */
		id: { type: String, required: true },
		/** The field's options, `[{value, label}]`. */
		options: { type: Array, default: () => [] },
		/** The value. */
		modelValue: { type: String, default: '' },
		/** Whether an answer is required. */
		required: { type: Boolean, default: false },
		/** Whether the field has an error. */
		invalid: { type: Boolean, default: false },
		/** Whether the pills are disabled. */
		disabled: { type: Boolean, default: false },
	},

	emits: ['update:modelValue'],

	methods: {
		/**
		 * Whether a pill's option is the value.
		 *
		 * @param {object} option The option.
		 * @return {boolean} True when chosen.
		 */
		isChecked(option) {
			return String(option.value) === this.modelValue
		},

		/**
		 * The radio's group, value and state.
		 *
		 * @param {object} option The option.
		 * @return {object} The attributes.
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-pills
		 */
		radio(option) {
			return {
				name: this.id,
				value: String(option.value),
				checked: this.isChecked(option),
				disabled: this.disabled || option.disabled === true,
				'aria-required': this.required ? 'true' : undefined,
				'aria-invalid': this.invalid ? 'true' : undefined,
			}
		},

		/**
		 * Choose a pill.
		 *
		 * @param {object} option The option.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-pills
		 */
		choose(option) {
			this.$emit('update:modelValue', String(option.value))
		},
	},
}
</script>

<style scoped>
.pq-choice-pills {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-xs, 0.5rem);
}

.pq-choice-pill {
	align-items: center;
	border: 1px solid
		var(--utrecht-form-control-border-color, var(--utrecht-document-color, #333));
	border-radius: 999px;
	cursor: pointer;
	display: inline-flex;
	padding-block: var(--utrecht-space-block-2xs, 0.25rem);
	padding-inline: var(--utrecht-space-inline-sm, 0.75rem);
	position: relative;
}

.pq-choice-pill--checked {
	background: var(--utrecht-focus-outline-color, currentColor);
	border-color: var(--utrecht-focus-outline-color, currentColor);
	color: var(--utrecht-button-primary-action-color, Canvas);
}

.pq-choice-pill--disabled {
	cursor: not-allowed;
	opacity: 0.5;
}

.pq-choice-pill:focus-within {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentColor);
	outline-offset: 2px;
}

/* The radio stays in the accessibility tree and takes the keyboard; the pill draws it. */
.pq-choice-pill__input {
	inset: 0;
	margin: 0;
	opacity: 0;
	position: absolute;
}
</style>
