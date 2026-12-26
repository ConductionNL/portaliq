<!--
	SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
	SPDX-License-Identifier: EUPL-1.2

	The overview's next step as one card (board conduction/PtHome, "Volgende
	stap"): a badge over the card's corner, the block's label as eyebrow, the
	row's title and sub line, and a link that opens the row. Without a row it
	says the block's empty sentence.
-->
<template>
	<section
		class="pq-next-step"
		:aria-labelledby="headingId"
		data-testid="mijn-next-step">
		<span class="pq-next-step__badge" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="16" height="16" focusable="false">
				<path
					d="M5 4h14v16H5z M8.5 12.5l2.5 2.5 4.5-5"
					fill="none"
					stroke="currentColor"
					stroke-width="2"
					stroke-linecap="round"
					stroke-linejoin="round" />
			</svg>
		</span>
		<component :is="`h${level}`" :id="headingId" class="pq-next-step__eyebrow">
			{{ eyebrow }}
		</component>
		<template v-if="card">
			<p class="pq-next-step__title" data-testid="mijn-next-step-title">
				{{ card.title }}
			</p>
			<p
				v-if="card.text"
				class="utrecht-paragraph pq-next-step__text"
				data-testid="mijn-next-step-text">
				{{ card.text }}
			</p>
			<button
				v-if="card.more"
				type="button"
				class="pq-next-step__more"
				data-testid="mijn-next-step-more"
				@click="$emit('open', card.row)">
				{{ card.more }}
			</button>
		</template>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph pq-next-step__text"
			data-testid="mijn-next-step-empty">
			{{ emptyText }}
		</p>
	</section>
</template>

<script>
import { nextStepOf } from './nextStep.js'

export default {
	name: 'NextStepCard',

	props: {
		/** The block's rows, kept by its `where`. */
		rows: { type: Array, default: () => [] },
		/** The overview block (`label`, `more`). */
		block: { type: Object, default: () => ({}) },
		/** The block's rows layout (`titleTemplate`, `subtitleTemplate`). */
		layout: { type: Object, default: null },
		/** The collection, for its value labels. */
		collection: { type: Object, default: null },
		/** The id of the eyebrow, which names the card. */
		headingId: { type: String, required: true },
		/** What the card says without a row. */
		emptyText: { type: String, default: '' },
		/** Whether the rows are still loading. */
		loading: { type: Boolean, default: false },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** The heading level of the eyebrow, as the page's sections take it. */
		level: { type: Number, default: 2 },
	},

	emits: ['open'],

	computed: {
		/**
		 * @return {object|null} What the card shows.
		 * @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card
		 */
		card() {
			return nextStepOf(this.block, {
				rows: this.rows,
				layout: this.layout,
				collection: this.collection,
				locale: this.locale,
			})
		},

		/**
		 * @return {string} The eyebrow: the block's label.
		 * @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card
		 */
		eyebrow() {
			return String(this.block?.label || '').trim()
		},
	},
}
</script>

<style scoped>
.pq-next-step {
	position: relative;
	padding: var(--nldesign-website-account-next-step-padding, 24px 24px 20px);
	background: var(--nldesign-website-account-card-background, #fff);
	border: 1px solid var(--nldesign-website-account-card-border-color, #e3e7ee);
	border-radius: var(--nldesign-website-account-card-border-radius, 4px);
}

/* The badge over the card's top-left corner: the house mark, a plain block without the token. */
.pq-next-step__badge {
	position: absolute;
	inset-block-start: -18px;
	inset-inline-start: -18px;
	display: grid;
	place-items: center;
	inline-size: 36px;
	block-size: 40px;
	color: var(--nldesign-website-account-next-step-badge-color, #fff);
	background: var(--nldesign-website-account-next-step-badge-background, #14213d);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
}

/* On a narrow screen the page may have no side gutter: keep the badge on the card. */
@media (max-width: 480px) {
	.pq-next-step {
		margin-block-start: 18px;
	}

	.pq-next-step__badge {
		inset-inline-start: 12px;
	}
}

.pq-next-step__eyebrow {
	display: flex;
	align-items: center;
	gap: 6px;
	margin: 0 0 8px;
	font-family: var(--nldesign-website-account-eyebrow-font-family, inherit);
	font-size: var(--nldesign-website-account-eyebrow-font-size, 0.6875rem);
	font-weight: 500;
	letter-spacing: 0.08em;
	text-transform: uppercase;
}

/* The house dot before the eyebrow. */
.pq-next-step__eyebrow::before {
	content: '';
	inline-size: 7px;
	block-size: 7px;
	border-radius: 50%;
	background: var(--nldesign-website-account-next-step-dot-color, #f77f00);
}

.pq-next-step__title {
	margin: 0 0 8px;
	font-size: var(--nldesign-website-account-next-step-title-font-size, 1.125rem);
	font-weight: 600;
}

.pq-next-step__text {
	margin: 0 0 12px;
}

.pq-next-step__more {
	padding: 0;
	font: inherit;
	font-weight: 600;
	color: var(--utrecht-link-color, #1a4d8f);
	background: none;
	border: 0;
	cursor: pointer;
}

.pq-next-step__more:hover,
.pq-next-step__more:focus-visible {
	text-decoration: underline;
}

.pq-next-step__more:focus-visible {
	outline: 2px solid currentColor;
	outline-offset: 2px;
}
</style>
