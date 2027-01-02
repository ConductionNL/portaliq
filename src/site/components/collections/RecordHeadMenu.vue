<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The overflow button of a record head (board conduction/PtTicket, the
	three dots beside "Zet op opgelost"): it opens a short list of the
	portal's own links for the open record (recordHeads `menu`). Escape or a
	pick closes it.
-->
<template>
	<div class="pq-head-menu" data-testid="record-head-menu" @keydown.esc="close">
		<button
			type="button"
			class="utrecht-button utrecht-button--secondary-action pq-head-menu__button"
			aria-haspopup="true"
			:aria-expanded="String(open)"
			:aria-label="label"
			data-testid="record-head-menu-button"
			@click="open = !open">
			<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<path
					d="M12,16A2,2 0 0,1 14,18A2,2 0 0,1 12,20A2,2 0 0,1 10,18A2,2 0 0,1 12,16M12,10A2,2 0 0,1 14,12A2,2 0 0,1 12,14A2,2 0 0,1 10,12A2,2 0 0,1 12,10M12,4A2,2 0 0,1 14,6A2,2 0 0,1 12,8A2,2 0 0,1 10,6A2,2 0 0,1 12,4Z"
					fill="currentColor" />
			</svg>
		</button>
		<ul
			v-if="open"
			class="pq-head-menu__list"
			data-testid="record-head-menu-list">
			<li v-for="link in links" :key="link.route">
				<a
					class="utrecht-link"
					:href="hrefOf(link.route)"
					@click.prevent="pick(link.route)"
					>{{ link.label }}</a
				>
			</li>
		</ul>
	</div>
</template>

<script>
import { siteHref } from '../mijn/siteHref.js'

/**
 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
 */
export default {
	name: 'RecordHeadMenu',

	props: {
		/** The links: `{label, route}`. */
		links: { type: Array, default: () => [] },
		/** The button's accessible name. */
		label: { type: String, default: '' },
	},

	emits: ['navigate'],

	data() {
		return { open: false }
	},

	methods: {
		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its address.
		 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * @param {string} route The route picked.
		 * @return {void}
		 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
		 */
		pick(route) {
			this.open = false
			this.$emit('navigate', route)
		},

		/**
		 * @return {void}
		 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
		 */
		close() {
			this.open = false
		},
	},
}
</script>

<style scoped>
.pq-head-menu {
	position: relative;
}

.pq-head-menu__button {
	display: inline-grid;
	place-items: center;
	padding-inline: 0.75rem;
}

.pq-head-menu__button svg {
	inline-size: 1.25rem;
	block-size: 1.25rem;
}

.pq-head-menu__list {
	position: absolute;
	inset-block-start: calc(100% + 0.25rem);
	inset-inline-end: 0;
	z-index: 10;
	min-inline-size: 12rem;
	margin: 0;
	padding: 0.5rem 0;
	list-style: none;
	background: Canvas;
	border: 1px solid color-mix(in srgb, CanvasText 18%, Canvas);
	border-radius: 0.5rem;
	box-shadow: 0 4px 16px color-mix(in srgb, CanvasText 14%, transparent);
}

.pq-head-menu__list a {
	display: block;
	padding: 0.5rem 1rem;
}
</style>
