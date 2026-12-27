<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	An ended case's outcome: its label and the organisation's explanation
	(case-outcome-on-the-case-page), on the case page or as a block of its own.
-->
<template>
	<div
		class="pq-case-outcome"
		:class="{ 'pq-case-outcome--block': block }"
		data-testid="case-outcome">
		<h3 class="utrecht-heading-3">
			{{ heading }}
		</h3>
		<p
			class="utrecht-paragraph pq-case-outcome-label"
			data-testid="case-outcome-label">
			<strong>{{ outcome.label }}</strong>
		</p>
		<p
			v-if="outcome.description"
			class="utrecht-paragraph"
			data-testid="case-outcome-description">
			{{ outcome.description }}
		</p>
	</div>
</template>

<script>
/**
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-page-may-place-the-outcome-as-its-own-block-req-coc-003
 */
export default {
	name: 'CaseOutcome',
	props: {
		/** The outcome, `{label, description?}`. */
		outcome: { type: Object, required: true },
		/** The heading above it, "Outcome" in the page's language. */
		heading: { type: String, default: '' },
		/** Whether it stands as a block of its own on a split page. */
		block: { type: Boolean, default: false },
	},
}
</script>
