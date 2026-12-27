<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A field's error message under its label: the icon and the words, so the
	error never rests on colour alone. FieldShell styles the row.
-->
<template>
	<div
		:id="id"
		class="utrecht-form-field-error-message pq-field-shell__error"
		:data-testid="testid || undefined">
		<ErrorIcon />
		{{ text }}
	</div>
</template>

<script>
import ErrorIcon from './ErrorIcon.vue'

/**
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
 */
export default {
	name: 'FieldError',
	components: { ErrorIcon },
	props: {
		/** The message's id, for the input's `aria-describedby`. */
		id: { type: String, required: true },
		/** The message. */
		text: { type: String, default: '' },
		/** A test id, when the form gives one. */
		testid: { type: String, default: '' },
	},
}
</script>

<style scoped>
.pq-error-icon {
	block-size: 1.125rem;
	flex: none;
	inline-size: 1.125rem;
}
</style>
