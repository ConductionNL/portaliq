<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The foot of a paged collection table (board conduction/PtTickets): the
	line that says which rows show ("1 tot 7 van 44 tickets") and the pages,
	the first and the last always reachable, the current one marked.
-->
<template>
	<div class="pq-table-pager" data-testid="table-pager">
		<p v-if="line" class="pq-table-pager__line" data-testid="table-pager-line">
			{{ line }}
		</p>
		<nav
			v-if="pages > 1"
			class="utrecht-pagination pq-table-pager__nav"
			:aria-label="t('Pages')">
			<ul class="pq-table-pager__list">
				<li>
					<button
						type="button"
						class="pq-table-pager__link"
						:disabled="page <= 1"
						:aria-label="t('Previous page')"
						data-testid="table-pager-previous"
						@click="$emit('page', page - 1)">
						‹
					</button>
				</li>
				<li v-for="(entry, index) in row" :key="`${entry}-${index}`">
					<span
						v-if="entry === 'gap'"
						class="pq-table-pager__gap"
						aria-hidden="true"
						>…</span
					>
					<button
						v-else
						type="button"
						class="pq-table-pager__link"
						:class="{ 'pq-table-pager__link--current': entry === page }"
						:aria-current="entry === page ? 'page' : undefined"
						:aria-label="
							entry === page
								? t('Page {page}', { page: entry })
								: t('Go to page {page}', { page: entry })
						"
						:data-testid="`table-pager-page-${entry}`"
						@click="$emit('page', entry)">
						{{ entry }}
					</button>
				</li>
				<li>
					<button
						type="button"
						class="pq-table-pager__link"
						:disabled="page >= pages"
						:aria-label="t('Next page')"
						data-testid="table-pager-next"
						@click="$emit('page', page + 1)">
						›
					</button>
				</li>
			</ul>
		</nav>
	</div>
</template>

<script>
import { paginationItems } from '../../lib/federatedSearch.js'

/**
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
 */
export default {
	name: 'TablePager',

	props: {
		/** The page shown, 1 the first. */
		page: { type: Number, default: 1 },
		/** The number of pages. */
		pages: { type: Number, default: 1 },
		/** The line that says which rows show, or ''. */
		line: { type: String, default: '' },
		/** The page's translator. */
		t: { type: Function, default: (key) => key },
	},

	emits: ['page'],

	computed: {
		/**
		 * The page numbers to show, with a gap where the row skips.
		 *
		 * @return {Array<number|string>}
		 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
		 */
		row() {
			return paginationItems(this.page, this.pages)
		},
	},
}
</script>

<style scoped>
.pq-table-pager {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: var(--pq-space-sm, 0.5rem);
	padding-block: var(--nldesign-website-table-pager-padding-block, 12px);
	padding-inline: var(--nldesign-website-table-pager-padding-inline, 0);
	border-block-start: var(--nldesign-website-table-pager-border-block-start, 0);
}

.pq-table-pager__line {
	margin: 0;
	color: var(--nldesign-website-table-pager-line-color, inherit);
	font-size: var(--nldesign-website-table-pager-line-font-size, 0.8125rem);
}

.pq-table-pager__list {
	display: flex;
	gap: var(--nldesign-website-table-pager-gap, 6px);
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-table-pager__link {
	min-inline-size: var(--nldesign-website-table-pager-link-size, 28px);
	min-block-size: var(--nldesign-website-table-pager-link-size, 28px);
	padding-inline: 6px;
	border: 1px solid
		var(--nldesign-website-table-pager-link-border-color, currentColor);
	border-radius: var(--nldesign-website-table-pager-link-border-radius, 4px);
	background: var(
		--nldesign-website-table-pager-link-background-color,
		transparent
	);
	color: inherit;
	font: inherit;
	font-size: var(--nldesign-website-table-pager-line-font-size, 0.8125rem);
	cursor: pointer;
}

.pq-table-pager__link:disabled {
	opacity: 0.4;
	cursor: default;
}

.pq-table-pager__link--current {
	border-color: var(
		--nldesign-website-table-pager-current-background-color,
		currentColor
	);
	background: var(
		--nldesign-website-table-pager-current-background-color,
		currentColor
	);
	color: var(--nldesign-website-table-pager-current-color, Canvas);
	font-weight: 700;
}

.pq-table-pager__link:focus-visible {
	outline: 2px solid var(--utrecht-focus-outline-color, currentColor);
	outline-offset: 2px;
}

.pq-table-pager__gap {
	align-self: center;
}
</style>
