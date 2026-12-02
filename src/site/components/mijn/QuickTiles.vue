<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Quick action tiles: consecutive `cta` blocks that open a page or a route,
	as links in one list ("Vera ziek melden", "Cijfers", "Bericht sturen").
	Each tile is one link with a real address; its icon is decorative.
-->
<template>
	<!-- With a heading the tiles are a section named by it (board MyOverview,
	     "Wat kan ik regelen"); without one, the bare list as before. -->
	<section
		v-if="heading"
		class="pq-quick-tiles-section"
		:aria-labelledby="headingId"
		data-testid="mijn-quick-tiles-section">
		<div class="pq-quick-tiles-section__head">
			<h2 :id="headingId" class="utrecht-heading-3 pq-quick-tiles-section__heading">
				{{ heading }}
			</h2>
			<p v-if="lead" class="utrecht-paragraph pq-quick-tiles-section__lead">
				{{ lead }}
			</p>
		</div>
		<ul class="pq-quick-tiles" data-testid="mijn-quick-tiles">
			<li v-for="tile in tiles" :key="tile.key" class="pq-quick-tiles__item">
				<a
					class="pq-quick-tiles__link"
					:href="hrefOf(tile.route)"
					data-testid="mijn-quick-tile"
					@click="open($event, tile)">
					<svg
						class="pq-quick-tiles__icon"
						viewBox="0 0 24 24"
						aria-hidden="true"
						focusable="false">
						<path
							d="M9 6l6 6-6 6"
							fill="none"
							stroke="currentColor"
							stroke-width="2" />
					</svg>
					<span>{{ tile.label }}</span>
				</a>
			</li>
		</ul>
	</section>
	<ul v-else class="pq-quick-tiles" data-testid="mijn-quick-tiles">
		<li v-for="tile in tiles" :key="tile.key" class="pq-quick-tiles__item">
			<a
				class="pq-quick-tiles__link"
				:href="hrefOf(tile.route)"
				data-testid="mijn-quick-tile"
				@click="open($event, tile)">
				<svg
					class="pq-quick-tiles__icon"
					viewBox="0 0 24 24"
					aria-hidden="true"
					focusable="false">
					<path
						d="M9 6l6 6-6 6"
						fill="none"
						stroke="currentColor"
						stroke-width="2" />
				</svg>
				<span>{{ tile.label }}</span>
			</a>
		</li>
	</ul>
</template>

<script>
import { siteHref } from './rows.js'

/** A number per mounted list, so every heading id on the page is unique. */
let instances = 0

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
 */
export default {
	name: 'QuickTiles',

	props: {
		/** The tiles: `{key, label, route}`. */
		tiles: { type: Array, required: true },
		/** A heading the tiles stand under; without one they are a bare list. */
		heading: { type: String, default: '' },
		/** A line under the heading. */
		lead: { type: String, default: '' },
	},

	emits: ['open'],

	data() {
		instances += 1
		return { headingId: `pq-quick-tiles-${instances}` }
	},

	methods: {
		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its real address.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * A plain click stays in the site; a click for a new tab is the browser's.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} tile The tile.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		open(event, tile) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('open', tile)
		},
	},
}
</script>

<style scoped>
.pq-quick-tiles-section {
	display: flex;
	flex-direction: column;
	gap: 1rem;
	margin: 0 0 var(--utrecht-space-block-lg, 1.5rem);
}

.pq-quick-tiles-section__head {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
}

.pq-quick-tiles-section__head > * {
	margin: 0;
}

.pq-quick-tiles-section__lead {
	color: var(--nldesign-color-text-muted, var(--utrecht-color-grey-30, inherit));
}

.pq-quick-tiles-section .pq-quick-tiles {
	margin: 0;
}

/* Under a heading the tiles are wide rows, two to a line, the label as a link
   and the chevron at the end (board MyOverview, "Wat kan ik regelen"). */
.pq-quick-tiles-section .pq-quick-tiles {
	grid-template-columns: repeat(auto-fill, minmax(min(100%, 22rem), 1fr));
	gap: 0.75rem;
}

.pq-quick-tiles-section .pq-quick-tiles__link {
	flex-direction: row-reverse;
	justify-content: space-between;
	padding: 0.875rem 1rem;
	border-radius: var(--nldesign-website-border-radius, 0.25rem);
	text-decoration: underline;
}

.pq-quick-tiles {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(min(100%, 12rem), 1fr));
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	margin: 0 0 var(--utrecht-space-block-lg, 1.5rem);
	padding: 0;
	list-style: none;
}

.pq-quick-tiles__link {
	display: flex;
	align-items: center;
	gap: 0.5rem;
	block-size: 100%;
	padding: var(--utrecht-space-block-md, 1rem);
	border: 1px solid var(--utrecht-color-grey-80, #ccc);
	border-radius: 0.5rem;
	background-color: var(--utrecht-document-background-color, #fff);
	color: var(--utrecht-link-color, LinkText);
	font-weight: bold;
	text-decoration: none;
}

.pq-quick-tiles__link:hover {
	text-decoration: underline;
}

.pq-quick-tiles__link:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}

.pq-quick-tiles__icon {
	flex-shrink: 0;
	inline-size: 1.25rem;
	block-size: 1.25rem;
}
</style>
