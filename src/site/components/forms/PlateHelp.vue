<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<details class="pq-plate-help" data-testid="plate-help">
		<summary class="pq-plate-help__summary">
			{{ title }}
		</summary>
		<p class="utrecht-paragraph pq-plate-help__text">
			{{ text }}
		</p>
	</details>
</template>

<script>
/**
 * "Waar vind ik mijn kenteken?" under a licence plate field (board
 * FormFields): a closed disclosure that says where the plate is written and
 * that dashes may be left out.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */
export default {
	name: 'PlateHelp',

	props: {
		/** The question that opens the help. */
		title: { type: String, default: 'Waar vind ik mijn kenteken?' },
		/** The answer. */
		text: {
			type: String,
			default:
				'Uw kenteken staat op de nummerplaat van uw auto en op uw kentekenbewijs. U mag het met of zonder streepjes invullen.',
		},
	},
}
</script>

<style scoped>
.pq-plate-help {
	border-inline-start: 4px solid
		var(
			--nldesign-color-primary-light,
			var(--utrecht-color-blue-300, currentcolor)
		);
	margin-block-start: 0.5rem;
	padding-block: 0.25rem;
	padding-inline-start: 1rem;
}

.pq-plate-help__summary {
	color: var(--utrecht-link-color, LinkText);
	cursor: pointer;
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, 600);
}

.pq-plate-help__text {
	margin-block: 0.625rem 0;
}
</style>
