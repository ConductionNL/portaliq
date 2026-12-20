<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The cards beside a form (binding setting `aside`), as board
	rijkshuisstijl/PtForm draws them: "Dit heeft u nodig", "En dan?" as a
	numbered list, "Al eerder openbaar?" on a tint, "Hulp nodig?".
-->
<template>
	<aside class="pq-form-aside" :aria-label="label" data-testid="intake-form-cards">
		<section
			v-for="(card, index) in cards"
			:key="index"
			class="pq-form-aside__card"
			:class="`pq-form-aside__card--${card.tone}`"
			data-testid="intake-form-card">
			<h2 v-if="card.title" class="utrecht-heading-3 pq-form-aside__title">
				{{ card.title }}
			</h2>
			<p v-if="card.text" class="utrecht-paragraph pq-form-aside__text">
				<LinkedText :text="card.text" :links="card.links" />
			</p>
			<component
				:is="card.ordered ? 'ol' : 'ul'"
				v-if="card.items.length"
				class="pq-form-aside__items">
				<li v-for="item in card.items" :key="item">
					<LinkedText :text="item" :links="card.links" />
				</li>
			</component>
		</section>
	</aside>
</template>

<script>
import LinkedText from './LinkedText.vue'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
 */
export default {
	name: 'FormAside',

	components: { LinkedText },

	props: {
		/** The cleaned cards (asideCards()). */
		cards: { type: Array, default: () => [] },
		/** The landmark's name. */
		label: { type: String, default: '' },
	},
}
</script>

<style scoped>
.pq-form-aside {
	display: flex;
	flex-direction: column;
	gap: 20px;
}

.pq-form-aside__card {
	background: var(--utrecht-document-background-color, #fff);
	border: 1px solid var(--nldesign-color-border, #d7dbe0);
	border-radius: var(--nldesign-website-border-radius, 0);
	padding: 24px;
}

.pq-form-aside__card--tint {
	background: var(
		--nldesign-website-tint-background-color,
		var(--thematiq-website-tint, #e8eef6)
	);
	border-color: transparent;
}

.pq-form-aside__title {
	font-size: 1.25rem;
	margin-block: 0 12px;
}

.pq-form-aside__text {
	margin-block: 0;
}

.pq-form-aside__items {
	display: flex;
	flex-direction: column;
	gap: 8px;
	margin-block: 0;
	padding-inline-start: 1.125rem;
}

ul.pq-form-aside__items {
	list-style: disc;
}

ol.pq-form-aside__items {
	list-style: decimal;
}
</style>
