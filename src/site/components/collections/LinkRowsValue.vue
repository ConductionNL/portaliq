<!--
  SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  SPDX-License-Identifier: EUPL-1.2

  Link rows: each a title over one line, the title a link where its kind has
  an in-site route (detail-link-rows, board conduction/PtTicket 'Hoort bij').
-->
<template>
	<ul class="pq-link-rows" data-testid="detail-card-link-rows">
		<li v-for="(item, i) in rows" :key="i" class="pq-link-rows__row">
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
		</li>
	</ul>
</template>

<script>
import { siteHref } from '../mijn/rows.js'

export default {
	name: 'LinkRowsValue',

	props: {
		/** The rows, from linkRowsOf: `{kind, title, detail, route}`. */
		rows: { type: Array, default: () => [] },
	},

	emits: ['navigate'],

	methods: {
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
	flex-direction: column;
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
