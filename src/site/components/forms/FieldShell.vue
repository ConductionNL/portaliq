<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<fieldset
		v-if="group"
		class="utrecht-form-fieldset utrecht-form-field pq-field-shell pq-field-shell--group"
		:class="{ 'utrecht-form-field--invalid': error !== '' }"
		:aria-describedby="describedBy">
		<legend
			:id="`${id}-label`"
			class="utrecht-form-label pq-field-shell__legend">
			{{ label }}<LabelSuffix v-if="!required" :text="optionalLabel" />
		</legend>
		<div
			v-if="help !== ''"
			:id="`${id}-help`"
			class="utrecht-form-field-description">
			{{ help }}
		</div>
		<div
			v-if="error !== ''"
			:id="`${id}-error`"
			class="utrecht-form-field-error-message pq-field-shell__error"
			:data-testid="errorTestid || undefined">
			<ErrorIcon />
			{{ error }}
		</div>
		<div class="utrecht-form-field__input">
			<slot :describedBy="describedBy" :invalid="error !== ''" />
		</div>
	</fieldset>
	<div
		v-else-if="checkbox"
		class="utrecht-form-field utrecht-form-field--checkbox pq-field-shell pq-field-shell--checkbox"
		:class="{ 'utrecht-form-field--invalid': error !== '' }">
		<div
			v-if="error !== ''"
			:id="`${id}-error`"
			class="utrecht-form-field-error-message pq-field-shell__error"
			:data-testid="errorTestid || undefined">
			<ErrorIcon />
			{{ error }}
		</div>
		<div class="pq-field-shell__tick">
			<slot :describedBy="describedBy" :invalid="error !== ''" />
			<label
				:id="`${id}-label`"
				:for="id"
				class="utrecht-form-label utrecht-form-label--checkbox">
				{{ label }}
			</label>
		</div>
		<div
			v-if="help !== ''"
			:id="`${id}-help`"
			class="utrecht-form-field-description pq-field-shell__tick-help">
			{{ help }}
		</div>
	</div>
	<div
		v-else
		class="utrecht-form-field pq-field-shell"
		:class="{ 'utrecht-form-field--invalid': error !== '' }">
		<div class="utrecht-form-field__label">
			<label :id="`${id}-label`" :for="id" class="utrecht-form-label">
				{{ label }}<LabelSuffix v-if="!required" :text="optionalLabel" />
			</label>
		</div>
		<div
			v-if="help !== ''"
			:id="`${id}-help`"
			class="utrecht-form-field-description">
			{{ help }}
		</div>
		<div
			v-if="error !== ''"
			:id="`${id}-error`"
			class="utrecht-form-field-error-message pq-field-shell__error"
			:data-testid="errorTestid || undefined">
			<ErrorIcon />
			{{ error }}
		</div>
		<div class="utrecht-form-field__input">
			<slot :describedBy="describedBy" :invalid="error !== ''" />
		</div>
	</div>
</template>

<script>
import ErrorIcon from './ErrorIcon.vue'
import LabelSuffix from './LabelSuffix.vue'

import '@utrecht/form-field-css/dist/index.css'
import '@utrecht/form-field-description-css/dist/index.css'
import '@utrecht/form-field-error-message-css/dist/index.css'

/**
 * One field of a site form, in the NL Design System order: the label (or the
 * legend of a group), the description, the error message, then the input in
 * the default slot. A field the resident may leave empty carries
 * "(niet verplicht)" inside its label; a required one carries nothing. The
 * slot receives `describedBy`, the ids of the description and the error, for
 * the input's `aria-describedby`, and `invalid`.
 *
 * With `group` the field is a fieldset whose legend is the question, for an
 * answer of several inputs such as a date's day, month and year. The fieldset
 * then carries the `aria-describedby` itself.
 *
 * With `checkbox` the field is one tick: the box first and its sentence as
 * the label beside it, without "(niet verplicht)", since leaving a tick
 * empty is an answer (board zuidwaard/PtQuote).
 *
 * The label (or legend) has the id `${id}-label`. An input in the slot names
 * it in `aria-labelledby` as well as through `for`, so a static label check
 * that reads one file at a time sees the association too.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-site-form-must-mark-the-fields-that-are-not-required-req-smf-001
 */
export default {
	name: 'FieldShell',

	components: { ErrorIcon, LabelSuffix },

	props: {
		/** The input's id; the label points at it, and the help and error ids derive from it. */
		id: { type: String, required: true },
		/** The question. */
		label: { type: String, required: true },
		/** Whether the field must be filled in. */
		required: { type: Boolean, default: false },
		/** The suffix of an optional field, in the site's language. */
		optionalLabel: { type: String, default: '(niet verplicht)' },
		/** The description under the label, '' for none. */
		help: { type: String, default: '' },
		/** The error message, '' when none. */
		error: { type: String, default: '' },
		/** Render a fieldset with a legend instead of a label. */
		group: { type: Boolean, default: false },
		/** Render one tick: the box, then its sentence as the label beside it. */
		checkbox: { type: Boolean, default: false },
		/** The error message's `data-testid`. */
		errorTestid: { type: String, default: '' },
	},

	computed: {
		/**
		 * The ids that describe the input: its description, then its error.
		 *
		 * @return {string|undefined} The ids, or undefined when there are none.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		describedBy() {
			const ids = []
			if (this.help !== '') {
				ids.push(`${this.id}-help`)
			}
			if (this.error !== '') {
				ids.push(`${this.id}-error`)
			}
			return ids.length > 0 ? ids.join(' ') : undefined
		},
	},
}
</script>

<style scoped>
.pq-field-shell__tick {
	display: flex;
	align-items: flex-start;
	gap: 12px;
}

.pq-field-shell--checkbox .pq-field-shell__tick .utrecht-form-label--checkbox {
	font-weight: normal;
	font-size: var(--utrecht-paragraph-font-size, 1rem);
}

.pq-field-shell__tick-help {
	margin-inline-start: 32px;
}

.pq-field-shell--group {
	border: 0;
	margin-inline: 0;
	min-inline-size: 0;
	padding: 0;
}

.pq-field-shell__legend {
	padding: 0;
}

/* Board FormFields: the question larger than the text, the description under
   it smaller and muted. */
.pq-field-shell .utrecht-form-label {
	font-size: var(--pq-form-label-font-size, 1.1875rem);
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, 600);
}

.pq-field-shell .utrecht-form-field-description {
	color: var(
		--nldesign-color-text-muted,
		var(--utrecht-form-field-description-color, inherit)
	);
	font-size: var(--utrecht-form-field-description-font-size, 1rem);
	line-height: 1.5;
}

/* A field with an error: a red bar along its start, the message in dark red
   with its icon, so the error never rests on colour alone. */
.pq-field-shell.utrecht-form-field--invalid {
	border-inline-start: 4px solid var(--nldesign-color-error, #c0210f);
	padding-inline-start: var(--utrecht-space-inline-md, 1rem);
}

.pq-field-shell__error {
	align-items: center;
	color: var(
		--nldesign-color-accent-text,
		var(--utrecht-form-field-error-message-color, #a30000)
	);
	display: flex;
	font-weight: var(--utrecht-typography-weight-scale-bold, 600);
	gap: 0.5rem;
}

.pq-error-icon {
	block-size: 1.125rem;
	flex: none;
	inline-size: 1.125rem;
}
</style>
