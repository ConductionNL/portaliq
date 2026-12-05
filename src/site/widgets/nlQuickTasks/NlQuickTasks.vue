<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The tasks a portal is visited for, as one card of tiles
	(site-school-blocks, "Direct regelen").

	Each tile is ONE link: icon, label and arrow inside it, so the whole row
	is the target and a screen reader reads one name. The icons are
	decorative. With `overlap` the card is pulled up over the band above it,
	as the home boards draw it over the hero; a phone keeps the overlap
	smaller so the hero's buttons stay clear.
-->
<template>
	<section
		class="nl-quick-tasks"
		:class="{
			'nl-quick-tasks--overlap': overlap,
			'nl-quick-tasks--plain-icons': iconStyle === 'plain',
			'nl-quick-tasks--narrow-list': narrow === 'list',
			'nl-quick-tasks--tiles': look === 'tiles',
		}"
		:aria-labelledby="heading ? headingId : null"
		data-testid="nl-quick-tasks">
		<div class="nl-quick-tasks__card">
			<h2
				v-if="heading"
				:id="headingId"
				class="utrecht-heading-2 nl-quick-tasks__heading">
				<!-- A heading of its own on a phone list; otherwise the markup it had. -->
				<template v-if="narrow === 'list' && narrowHeading">
					<span class="nl-quick-tasks__heading-wide">{{ heading }}</span>
					<span class="nl-quick-tasks__heading-narrow">{{
						narrowHeading
					}}</span>
				</template>
				<template v-else>{{ heading }}</template>
			</h2>
			<ul
				class="nl-quick-tasks__list"
				:style="{ '--nl-quick-tasks-columns': columnCount }">
				<li
					v-for="(task, index) in tasks"
					:key="index"
					class="nl-quick-tasks__item"
					:class="{
						'nl-quick-tasks__item--beyond-narrow': index >= narrowCount,
					}">
					<a
						class="nl-quick-tasks__link"
						:href="task.link.href"
						data-testid="nl-quick-task"
						@click="open($event, task.link)">
						<span
							v-if="task.icon"
							class="nl-quick-tasks__icon"
							aria-hidden="true">
							<svg viewBox="0 0 24 24" focusable="false">
								<path :d="task.icon" />
							</svg>
						</span>
						<span v-if="look === 'tiles'" class="nl-quick-tasks__text">
							<span class="nl-quick-tasks__name">
								<span class="nl-quick-tasks__label">{{ task.label }}</span>
								<svg
									class="nl-quick-tasks__chevron"
									viewBox="0 0 24 24"
									aria-hidden="true"
									focusable="false">
									<path d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
								</svg>
							</span>
							<span v-if="task.text" class="nl-quick-tasks__line">{{
								task.text
							}}</span>
						</span>
						<span v-else class="nl-quick-tasks__label">{{ task.label }}</span>
						<svg
							v-if="look !== 'tiles'"
							class="nl-quick-tasks__arrow"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path d="M9 5l7 7-7 7" />
						</svg>
					</a>
				</li>
			</ul>
			<p v-if="more" class="utrecht-paragraph nl-quick-tasks__more">
				<a
					class="utrecht-link"
					:href="more.href"
					@click="open($event, more)"
					>{{ moreLabel }}</a
				>
			</p>
		</div>
	</section>
</template>

<script>
import { authoredLink, staysInSite } from '../../components/mijn/links.js'
import { iconPathOf } from './iconPath.js'

import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/** The most tiles one card shows. */
const MAX_TASKS = 12

export default {
	name: 'NlQuickTasks',

	props: {
		/** The card's heading. */
		heading: { type: String, default: '' },
		/** The tiles: `{label, href, icon?}`. */
		items: { type: Array, default: () => [] },
		/** Columns on a wide screen: 2, 3 or 4. */
		columns: { type: [Number, String], default: 3 },
		/** The link under the tiles. */
		moreLabel: { type: String, default: '' },
		/** Its address. */
		moreHref: { type: String, default: '' },
		/** Pull the card up over the band above it. */
		overlap: { type: Boolean, default: false },
		/** `circle` (an icon on a round light ground) or `plain` (a bare stroke in the accent). */
		iconStyle: { type: String, default: 'circle' },
		/** On a phone: `card` (the same card, one column) or `list` (bare rows, no icons). */
		narrow: { type: String, default: 'card' },
		/** The heading on a phone when `narrow` is `list`; the heading otherwise. */
		narrowHeading: { type: String, default: '' },
		/** How many rows a phone shows when `narrow` is `list`; all otherwise. */
		narrowLimit: { type: [Number, String], default: 0 },
		/**
		 * `list` (rows in one card) or `tiles` (a square tile per task with
		 * its name, a chevron and the task's `text` under it, board kvk/PtStart).
		 */
		look: { type: String, default: 'list' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * The tiles that have a label and a usable address, at most twelve.
		 *
		 * @return {Array<{label: string, text: string, link: object, icon: string}>} The tiles.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-task-list-shows-a-portals-most-asked-tasks-as-tiles
		 */
		tasks() {
			return (Array.isArray(this.items) ? this.items : [])
				.map((item) => ({
					label: String(item?.label ?? '').trim(),
					text: String(item?.text ?? '').trim(),
					link: authoredLink(item?.href),
					icon: iconPathOf(item),
				}))
				.filter((task) => task.label !== '' && task.link !== null)
				.slice(0, MAX_TASKS)
		},

		/**
		 * @return {number} The rows a phone shows as a list; every row when no limit is set.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-task-list-may-draw-bare-icons-and-a-phone-list
		 */
		narrowCount() {
			const count = Math.trunc(Number(this.narrowLimit))
			return this.narrow === 'list' && count > 0 ? count : MAX_TASKS
		},

		/**
		 * @return {number} 2, 3 or 4.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-task-list-shows-a-portals-most-asked-tasks-as-tiles
		 */
		columnCount() {
			const count = Number(this.columns)
			return [2, 3, 4].includes(count) ? count : 3
		},

		/**
		 * @return {object|null} The link under the tiles.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-task-list-shows-a-portals-most-asked-tasks-as-tiles
		 */
		more() {
			return this.moreLabel.trim() ? authoredLink(this.moreHref) : null
		},

		/**
		 * @return {string} An id for the heading, unique enough per page.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-task-list-shows-a-portals-most-asked-tasks-as-tiles
		 */
		headingId() {
			return `nl-quick-tasks-${this.heading.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`
		},
	},

	methods: {
		/**
		 * A plain click on a route stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} link The link.
		 * @return {void}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-task-list-shows-a-portals-most-asked-tasks-as-tiles
		 */
		open(event, link) {
			if (staysInSite(event, link)) {
				event.preventDefault()
				this.$emit('navigate', link.route)
			}
		},
	},
}
</script>

<style scoped>
.nl-quick-tasks {
	position: relative;
	z-index: 1;
}

.nl-quick-tasks--overlap {
	margin-block-start: calc(-1 * var(--nl-quick-tasks-overlap, 4.25rem));
}

.nl-quick-tasks__card {
	padding: 2rem 2rem 1.25rem;
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(--utrecht-document-background-color, Canvas);
	box-shadow: 0 2px 14px
		var(--nldesign-component-content-card-shadow-color, transparent);
	border: 1px solid
		var(--nldesign-component-content-card-border-color, transparent);
}

.nl-quick-tasks__heading {
	margin: 0 0 0.75rem;
}

.nl-quick-tasks__list {
	display: grid;
	grid-template-columns: repeat(var(--nl-quick-tasks-columns, 3), minmax(0, 1fr));
	column-gap: 2.5rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-quick-tasks__item {
	border-block-end: 1px solid
		var(--nldesign-color-border, var(--utrecht-color-grey-90, currentcolor));
}

.nl-quick-tasks__link {
	display: flex;
	align-items: center;
	gap: 0.875rem;
	min-block-size: 4rem;
	color: var(--utrecht-document-color, CanvasText);
	font-weight: 600;
	text-decoration: none;
}

.nl-quick-tasks__link:hover .nl-quick-tasks__label {
	text-decoration: underline;
}

.nl-quick-tasks__link:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}

.nl-quick-tasks__icon {
	flex: none;
	display: flex;
	align-items: center;
	justify-content: center;
	inline-size: 2.5rem;
	block-size: 2.5rem;
	border-radius: 50%;
	background: var(
		--nldesign-color-primary-light,
		var(--utrecht-color-grey-90, transparent)
	);
	color: var(
		--nldesign-color-primary-hover,
		var(--utrecht-document-color, currentcolor)
	);
}

.nl-quick-tasks__icon svg {
	inline-size: 1.375rem;
	block-size: 1.375rem;
	fill: none;
	stroke: currentcolor;
	stroke-width: 1.9;
	stroke-linecap: round;
	stroke-linejoin: round;
}

/* Bare icons: the stroke in the accent, no ground (Zuiddrecht board Home). */
.nl-quick-tasks--plain-icons .nl-quick-tasks__icon {
	inline-size: 1.625rem;
	block-size: 1.625rem;
	border-radius: 0;
	background: transparent;
	color: var(--nldesign-color-accent, currentcolor);
}

.nl-quick-tasks--plain-icons .nl-quick-tasks__icon svg {
	inline-size: 1.625rem;
	block-size: 1.625rem;
	stroke-width: 1.8;
}

.nl-quick-tasks__heading-narrow {
	display: none;
}

.nl-quick-tasks__label {
	flex: 1;
}

.nl-quick-tasks__arrow {
	flex: none;
	inline-size: 1.125rem;
	block-size: 1.125rem;
	fill: none;
	stroke: var(--nldesign-color-primary, var(--utrecht-link-color, currentcolor));
	stroke-width: 2.6;
	stroke-linecap: round;
}

.nl-quick-tasks__more {
	margin: 1.125rem 0 0;
	font-weight: 600;
}

@media (max-width: 900px) {
	.nl-quick-tasks__list {
		grid-template-columns: repeat(2, minmax(0, 1fr));
	}
}

@media (max-width: 600px) {
	.nl-quick-tasks--overlap {
		margin-block-start: calc(-0.5 * var(--nl-quick-tasks-overlap, 4.25rem));
	}

	.nl-quick-tasks__card {
		padding: 1.5rem 1.25rem 1rem;
	}

	.nl-quick-tasks__list {
		grid-template-columns: minmax(0, 1fr);
	}

	/* The phone list (Zuiddrecht board MobileHome "Veel gezocht"): bare rows
	   without icons or card, its own heading, the first rows only. */
	.nl-quick-tasks--narrow-list.nl-quick-tasks--overlap {
		margin-block-start: 0;
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__card {
		padding: 2rem 0 0;
		border: 0;
		border-radius: 0;
		box-shadow: none;
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__heading-narrow {
		display: inline;
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__heading-wide {
		display: none;
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__list {
		border-block-start: 1px solid
			var(
				--nldesign-color-border-dark,
				var(--utrecht-color-grey-80, currentcolor)
			);
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__item {
		border-block-end-color: var(
			--nldesign-color-border-dark,
			var(--utrecht-color-grey-80, currentcolor)
		);
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__item--beyond-narrow,
	.nl-quick-tasks--narrow-list .nl-quick-tasks__icon {
		display: none;
	}

	.nl-quick-tasks--narrow-list .nl-quick-tasks__link {
		min-block-size: 3.5rem;
	}
}

/*
 * THE TILES LOOK (board kvk/PtStart): no card around the list; each task is
 * a tile of its own with its name and a chevron on one line and its line of
 * text under it. The ground, line and corners are the set's card tokens.
 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-a-task-list-may-draw-each-task-as-a-tile-with-a-line-of-text
 */
.nl-quick-tasks--tiles .nl-quick-tasks__card {
	padding: 0;
	border: 0;
	border-radius: 0;
	background: transparent;
	box-shadow: none;
}

.nl-quick-tasks--tiles .nl-quick-tasks__heading {
	margin: 0 0 24px;
	font-size: var(
		--nldesign-website-heading-2-font-size,
		var(--utrecht-heading-2-font-size, revert)
	);
	line-height: var(
		--nldesign-website-heading-2-line-height,
		var(--utrecht-heading-2-line-height, revert)
	);
}

.nl-quick-tasks--tiles .nl-quick-tasks__list {
	gap: var(--nldesign-website-tile-gap, 20px);
}

.nl-quick-tasks--tiles .nl-quick-tasks__item {
	display: flex;
	border: 0;
}

.nl-quick-tasks--tiles .nl-quick-tasks__link {
	flex: 1 1 auto;
	align-items: flex-start;
	box-sizing: border-box;
	min-block-size: 0;
	padding: var(--nldesign-website-tile-padding, 24px);
	border: 1px solid var(--nldesign-color-border, currentcolor);
	border-radius: var(--nldesign-website-tile-border-radius, 0);
	background: var(--utrecht-document-background-color, Canvas);
	font-weight: inherit;
}

.nl-quick-tasks--tiles .nl-quick-tasks__link:hover {
	border-color: var(--nldesign-color-primary, currentcolor);
}

.nl-quick-tasks--tiles .nl-quick-tasks__link:hover .nl-quick-tasks__label {
	text-decoration: none;
}

.nl-quick-tasks--tiles .nl-quick-tasks__icon {
	display: none;
}

.nl-quick-tasks__text {
	display: flex;
	flex: 1 1 auto;
	flex-direction: column;
	gap: 10px;
	min-inline-size: 0;
}

.nl-quick-tasks__name {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
	color: var(--nldesign-color-primary, currentcolor);
	font-family: var(--utrecht-heading-font-family, inherit);
	font-size: 20px;
	font-weight: 700;
	line-height: 1.2;
}

.nl-quick-tasks__chevron {
	flex: none;
	inline-size: 20px;
	block-size: 20px;
	fill: var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
}

.nl-quick-tasks__line {
	color: var(--utrecht-document-color, CanvasText);
	font-size: 15px;
	font-weight: 300;
	line-height: 1.5;
}
</style>
