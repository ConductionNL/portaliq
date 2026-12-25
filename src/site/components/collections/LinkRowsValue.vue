<!--
  SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  SPDX-License-Identifier: EUPL-1.2

  Link rows: each a title over one line, the title a link where its kind has
  an in-site route (detail-link-rows, board conduction/PtTicket 'Hoort bij').
-->
<template>
	<ul class="pq-link-rows" data-testid="detail-card-link-rows">
		<li
			v-for="(item, i) in rows"
			:key="i"
			class="pq-link-rows__row"
			:class="`pq-link-rows__row--${item.kind || 'other'}`">
			<span class="pq-link-rows__mark" aria-hidden="true">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
					<path :d="iconOf(item.kind)" />
				</svg>
			</span>
			<span class="pq-link-rows__text">
				<a
					v-if="item.route"
					class="utrecht-link pq-link-rows__title"
					:href="hrefOf(item.route)"
					@click.prevent="$emit('navigate', item.route)"
					>{{ item.title }}</a
				>
				<strong v-else class="pq-link-rows__title">{{ item.title }}</strong>
				<span v-if="item.detail" class="pq-link-rows__detail">{{
					item.detail
				}}</span>
			</span>
		</li>
	</ul>
</template>

<script>
import { siteHref } from '../mijn/siteHref.js'

/**
 * The mark per kind, as board conduction/PtTicket draws it: an environment
 * as stacked pages, an agreement as a document, anything else as a link.
 */
const ICONS = {
	environment:
		'M4,6H2V20A2,2 0 0,0 4,22H18V20H4V6M20,2H8A2,2 0 0,0 6,4V16A2,2 0 0,0 8,18H20A2,2 0 0,0 22,16V4A2,2 0 0,0 20,2M20,16H8V4H20V16M10,6H18V8H10V6M10,10H18V12H10V10M10,14H14V16H10V14Z',
	agreement:
		'M6,2c-1.1,0-2,.9-2,2v16c0,1.1.9,2,2,2h12c1.1,0,2-.9,2-2v-12l-6-6H6M6,4h7v5h5v11H6V4M8,12v2h8v-2h-8M8,16v2h5v-2h-5Z',
	other: 'M3.9,12C3.9,10.29 5.29,8.9 7,8.9H11V7H7A5,5 0 0,0 2,12A5,5 0 0,0 7,17H11V15.1H7C5.29,15.1 3.9,13.71 3.9,12M8,13H16V11H8V13M17,7H13V8.9H17C18.71,8.9 20.1,10.29 20.1,12C20.1,13.71 18.71,15.1 17,15.1H13V17H17A5,5 0 0,0 22,12A5,5 0 0,0 17,7Z',
}

export default {
	name: 'LinkRowsValue',

	props: {
		/** The rows, from linkRowsOf: `{kind, title, detail, route}`. */
		rows: { type: Array, default: () => [] },
	},

	emits: ['navigate'],

	methods: {
		/**
		 * The icon path of a kind.
		 *
		 * @param {string} kind The row's kind.
		 * @return {string}
		 */
		iconOf(kind) {
			return Object.hasOwn(ICONS, kind) ? ICONS[kind] : ICONS.other
		},

		/**
		 * The href of an in-site route.
		 *
		 * @param {string} route The route.
		 * @return {string}
		 */
		hrefOf(route) {
			return siteHref(route)
		},
	},
}
</script>

<style scoped>
/* Board conduction/PtTicket 'Hoort bij': rows 12 apart, a title of 14 at
   weight 600 over one line of 13. */
.pq-link-rows {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-sm, 0.75rem);
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-link-rows__row {
	display: flex;
	gap: 0.75rem;
	align-items: center;
}

.pq-link-rows__text {
	display: flex;
	flex-direction: column;
}

/* The house mark, 36 by 41, in the portal's shape and the data badge's colours; the
   environment's mark in the link colour (board conduction/PtTicket). */
.pq-link-rows__mark {
	display: inline-flex;
	flex: 0 0 auto;
	align-items: center;
	justify-content: center;
	inline-size: 2.25rem;
	block-size: 2.5625rem;
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	color: var(--utrecht-data-badge-color, CanvasText);
	background-color: var(--utrecht-data-badge-background-color, Canvas);
}

.pq-link-rows__row--environment .pq-link-rows__mark {
	color: var(--utrecht-document-background-color, Canvas);
	background-color: var(--utrecht-link-color, LinkText);
}

.pq-link-rows__title {
	font-size: 0.875rem;
	font-weight: 600;
}

.pq-link-rows__detail {
	font-size: 0.8125rem;
	color: var(--utrecht-document-color-subtle, currentColor);
}
</style>
