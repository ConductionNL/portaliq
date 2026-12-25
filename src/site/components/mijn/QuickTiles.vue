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
			<h2
				:id="headingId"
				class="utrecht-heading-3 pq-quick-tiles-section__heading">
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
					<!-- The tile's own icon in a round ground, before the label
					     (board MyOverview); decorative, the label names the tile. -->
					<span
						v-if="iconOf(tile)"
						class="pq-quick-tiles__badge"
						:class="{
							'pq-quick-tiles__badge--filled': iconOf(tile).filled,
						}"
						aria-hidden="true"
						data-testid="mijn-quick-tile-icon">
						<svg viewBox="0 0 24 24" focusable="false">
							<path :d="iconOf(tile).d" />
						</svg>
					</span>
					<!-- With `text` the tile says in a line what it does under
					     its label (board kvk/PtHome, "Wat wil je regelen"). -->
					<span v-if="textOf(tile)" class="pq-quick-tiles__body">
						<span class="pq-quick-tiles__label"
							>{{ tile.label
							}}<span
								v-if="tile.count"
								class="pq-quick-tiles__count"
								data-testid="mijn-quick-tile-count"
								><span aria-hidden="true">{{ tile.count }}</span
								><span class="sr-only">{{
									tile.countLabel
								}}</span></span
							></span
						>
						<span
							class="pq-quick-tiles__text"
							data-testid="mijn-quick-tile-text"
							>{{ textOf(tile) }}</span
						>
					</span>
					<span v-else class="pq-quick-tiles__label">{{
						tile.label
					}}</span>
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
import { iconPathOf } from '../../widgets/nlQuickTasks/iconPath.js'
import { siteHref } from './siteHref.js'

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
		 * The icon a tile draws before its label: its own path on the 24 grid,
		 * drawn filled as board MyOverview draws its tiles, else a named icon
		 * of the task-tile family, drawn as a line. Null without either.
		 *
		 * @param {object} tile The tile, with its declared block.
		 * @return {{d: string, filled: boolean}|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-tile-under-a-heading-may-draw-an-icon-before-its-label
		 */
		iconOf(tile) {
			const block = tile?.block || {}
			const d = iconPathOf(block)
			if (d === '') {
				return null
			}
			return { d, filled: d === String(block.iconPath ?? '').trim() }
		},

		/**
		 * The line a tile says under its label, from its declared block.
		 *
		 * @param {object} tile The tile, with its declared block.
		 * @return {string} The line, or '' without one.
		 * @spec openspec/changes/cta-tile-text/specs/portal-contribution-contract/spec.md
		 */
		textOf(tile) {
			const text = tile?.block?.text
			return typeof text === 'string' ? text.trim() : ''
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
	grid-template-columns: repeat(
		auto-fill,
		minmax(min(100%, var(--nldesign-website-quick-tile-column-min, 22rem)), 1fr)
	);
	gap: var(--nldesign-website-quick-tile-gap, 0.75rem);
}

.pq-quick-tiles-section .pq-quick-tiles__link {
	align-items: var(--nldesign-website-quick-tile-align, center);
	gap: var(--nldesign-website-quick-tile-inner-gap, 0.875rem);
	min-block-size: var(--nldesign-website-quick-tile-min-height, 4rem);
	box-sizing: border-box;
	padding: var(--nldesign-website-quick-tile-padding, 0.875rem 1.125rem);
	border-color: var(
		--nldesign-website-quick-tile-border-color,
		var(--utrecht-color-grey-80, #ccc)
	);
	border-radius: var(--nldesign-website-border-radius, 0.25rem);
}

.pq-quick-tiles-section .pq-quick-tiles__label {
	flex: 1 1 auto;
	text-decoration: var(--nldesign-website-quick-tile-label-decoration, underline);
	color: var(--nldesign-website-quick-tile-label-color, inherit);
	font-size: var(--nldesign-website-quick-tile-label-font-size, inherit);
	line-height: var(--nldesign-website-quick-tile-label-line-height, inherit);
	font-family: var(--nldesign-website-quick-tile-label-font-family, inherit);
}

/* The label over its line, as one column between icon and chevron. */
.pq-quick-tiles__body {
	display: flex;
	flex: 1 1 auto;
	flex-direction: column;
	gap: var(--nldesign-website-quick-tile-text-gap, 0.25rem);
	min-inline-size: 0;
}

.pq-quick-tiles__body .pq-quick-tiles__label {
	flex: none;
}

/* A tile that opens the inbox carries its unread count beside the label
   (board kvk/PtHome, Berichten 2), in the set's action colour. */
.pq-quick-tiles__count {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	box-sizing: border-box;
	min-inline-size: 22px;
	block-size: 22px;
	margin-inline-start: 8px;
	padding: 0 6px;
	background-color: var(
		--nldesign-color-action,
		var(--nldesign-color-primary, currentcolor)
	);
	color: var(--nldesign-color-primary-text, Canvas);
	font-family: var(--nldesign-website-font-family, inherit);
	font-size: 12px;
	font-weight: 700;
	line-height: 1;
	text-decoration: none;
	vertical-align: middle;
}

.pq-quick-tiles__text {
	color: var(
		--nldesign-website-quick-tile-text-color,
		var(--nldesign-website-color-text, inherit)
	);
	font-size: var(--nldesign-website-quick-tile-text-font-size, 0.9375rem);
	font-weight: var(--nldesign-website-quick-tile-text-font-weight, normal);
	line-height: 1.5;
}

.pq-quick-tiles-section .pq-quick-tiles__icon {
	inline-size: var(--nldesign-website-quick-tile-chevron-size, 1.5rem);
	block-size: var(--nldesign-website-quick-tile-chevron-size, 1.5rem);
	color: var(--nldesign-website-quick-tile-chevron-color, currentcolor);
}

/* The tile's icon: 22px in a 40px round ground of the light primary, in the
   deep primary (board MyOverview, "Wat kan ik regelen"). */
.pq-quick-tiles__badge {
	flex: none;
	display: flex;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-quick-tile-badge-size, 2.5rem);
	block-size: var(--nldesign-website-quick-tile-badge-size, 2.5rem);
	border-radius: var(--nldesign-website-quick-tile-badge-radius, 50%);
	background: var(--nldesign-color-primary-light, transparent);
	color: var(
		--nldesign-color-primary-light-text,
		var(--nldesign-color-primary, currentcolor)
	);
}

.pq-quick-tiles__badge svg {
	inline-size: var(--nldesign-website-quick-tile-badge-icon-size, 1.375rem);
	block-size: var(--nldesign-website-quick-tile-badge-icon-size, 1.375rem);
	fill: none;
	stroke: currentcolor;
	stroke-width: 1.9;
	stroke-linecap: round;
	stroke-linejoin: round;
}

.pq-quick-tiles__badge--filled svg {
	fill: currentcolor;
	stroke: none;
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
