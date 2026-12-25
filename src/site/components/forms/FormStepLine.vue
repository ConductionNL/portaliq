<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The parts of a form on one line, each a number in a square and its title
	(binding setting `progress: line`, board rijkshuisstijl/PtForm:
	"0 Voordat u begint › 1 Uw verzoek › 2 Uw gegevens › 3 Controleren en
	versturen"). The current part's square is filled; the numbers start at
	`progressFrom` (1 unless the binding says 0).
-->
<template>
	<nav
		class="pq-step-line"
		:aria-label="label"
		data-testid="intake-form-step-line">
		<ol class="pq-step-line__list">
			<li
				v-for="(step, index) in steps"
				:key="step.id || index"
				class="pq-step-line__item"
				:class="{ 'pq-step-line__item--current': index === current }"
				:aria-current="index === current ? 'step' : undefined">
				<span class="pq-step-line__number" aria-hidden="true">{{
					index + from
				}}</span>
				<span class="pq-step-line__title">{{ step.title }}</span>
				<span
					v-if="index < steps.length - 1"
					class="pq-step-line__next"
					aria-hidden="true"
					>›</span
				>
			</li>
		</ol>
	</nav>
</template>

<script>
/**
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
 */
export default {
	name: 'FormStepLine',

	props: {
		/** The form's parts, each with a title. */
		steps: { type: Array, default: () => [] },
		/** The current part's index. */
		current: { type: Number, default: 0 },
		/** The first part's number: 0 or 1. */
		from: { type: Number, default: 1 },
		/** The list's name. */
		label: { type: String, default: '' },
	},
}
</script>

<style scoped>
.pq-step-line__list {
	align-items: center;
	display: flex;
	flex-wrap: wrap;
	gap: 8px 10px;
	list-style: none;
	margin: 0 0 16px;
	padding: 0;
}

.pq-step-line__item {
	align-items: center;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, #535353)
	);
	display: inline-flex;
	font-size: 0.875rem;
	gap: 8px;
}

.pq-step-line__number {
	align-items: center;
	background: var(--nldesign-website-tint-background-color, #e8eef6);
	color: var(--utrecht-document-color, #154273);
	display: inline-flex;
	font-size: 0.75rem;
	font-weight: var(--utrecht-typography-weight-scale-bold, 700);
	block-size: 28px;
	inline-size: 28px;
	justify-content: center;
}

.pq-step-line__item--current {
	color: var(--utrecht-document-color, inherit);
}

.pq-step-line__item--current .pq-step-line__number {
	background: var(--utrecht-button-primary-action-background-color, #154273);
	color: var(--utrecht-button-primary-action-color, #fff);
}

.pq-step-line__next {
	color: var(--thematiq-website-text-muted, #535353);
}
</style>
