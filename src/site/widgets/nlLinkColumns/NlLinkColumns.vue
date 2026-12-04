<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A heading over columns of links, on a band of its own
	(site-matches-the-zuiddrecht-boards, board Home "Bestuur en organisatie").

	A BAND, not a grid cell: the ground runs edge to edge and the content sits
	in the page's container, like the hero. Each column is a `nav` of its own
	with its own heading, so a screen-reader user lands on "Gemeenteraad" and
	not on one anonymous list of nine links.
-->
<template>
	<section
		class="nl-link-columns"
		:class="[`nl-link-columns--${safeTone}`, `nl-link-columns--${safeLook}`]"
		:aria-labelledby="heading ? headingId : null"
		data-testid="nl-link-columns">
		<div class="container nl-link-columns__inner">
			<h2
				v-if="heading"
				:id="headingId"
				class="utrecht-heading-2 nl-link-columns__heading">
				{{ heading }}
			</h2>
			<div class="nl-link-columns__columns">
				<component
					:is="safeLook === 'ruled' ? 'section' : 'nav'"
					v-for="(column, index) in safeColumns"
					:key="index"
					class="nl-link-columns__column"
					:aria-label="column.title || undefined"
					data-testid="nl-link-column">
					<h3
						v-if="column.title"
						class="utrecht-heading-3 nl-link-columns__title">
						{{ column.title }}
					</h3>
					<p
						v-if="column.text"
						class="utrecht-paragraph nl-link-columns__text">
						{{ column.text }}
					</p>
					<ul
						v-if="column.items.length > 0"
						class="utrecht-unordered-list nl-link-columns__items">
						<li
							v-for="(item, itemIndex) in column.items"
							:key="itemIndex"
							class="utrecht-unordered-list__item">
							{{ item.title }}
						</li>
					</ul>
					<ul
						v-if="column.links.length > 0"
						class="utrecht-link-list nl-link-columns__list">
						<li
							v-for="(link, linkIndex) in column.links"
							:key="linkIndex"
							class="utrecht-link-list__item">
							<a
								class="utrecht-link utrecht-link-list__link"
								:href="link.href"
								@click="open($event, link)"
								>{{ link.label }}</a
							>
						</li>
					</ul>
					<a
						v-if="column.more"
						class="utrecht-link nl-link-columns__more"
						:href="column.more.href"
						data-testid="nl-link-column-more"
						@click="open($event, column.more)"
						>{{ column.more.label
						}}<svg
							class="nl-link-columns__chevron"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path
								d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" /></svg
					></a>
				</component>
			</div>
		</div>
	</section>
</template>

<script>
import { staysInSite } from '../../components/mijn/links.js'
import { columnLook, linkColumns } from './columns.js'

import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/link-list-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/unordered-list-css/dist/index.css'

/**
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
 */
export default {
	name: 'NlLinkColumns',

	props: {
		/** The heading over the columns. */
		heading: { type: String, default: '' },
		/**
		 * The columns, four at most: `{title, text, items, links: [{label,
		 * href}], more: {label, href}}`; every part but the title is optional.
		 */
		columns: { type: Array, default: () => [] },
		/** `surface` (the set's light grey ground) or `plain` (the page's own). */
		tone: { type: String, default: 'surface' },
		/**
		 * `links` (lists of links) or `ruled`: each column between a rule
		 * above and below, its more-link underlined with a chevron (board
		 * rijkshuisstijl/PtStart, "Wat kunt u met MijnOverheid?").
		 */
		look: { type: String, default: 'links' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} `surface` or `plain`.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
		 */
		safeTone() {
			return this.tone === 'plain' ? 'plain' : 'surface'
		},

		/**
		 * The columns with something to show, four at most; a link without
		 * words or an address this site can follow is left out.
		 *
		 * @return {Array<object>} The columns.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
		 */
		safeColumns() {
			return linkColumns(this.columns)
		},

		/**
		 * @return {string} `links` or `ruled`.
		 * @spec openspec/specs/site-look/spec.md#requirement-link-columns-may-be-ruled-with-a-text-a-list-and-a-more-link
		 */
		safeLook() {
			return columnLook(this.look)
		},

		/**
		 * @return {string} An id for the heading, unique enough per page.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
		 */
		headingId() {
			return `nl-link-columns-${this.heading.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`
		},
	},

	methods: {
		/**
		 * A plain click on a page of this site stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} link The link.
		 * @return {void}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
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
/* Tokens only (tests/widget-tokens.spec.mjs). */
.nl-link-columns--surface {
	--nl-surface: var(
		--nldesign-component-content-surface-background-color,
		transparent
	);
	background: var(--nldesign-color-surface, var(--nl-surface));
}

.nl-link-columns__inner {
	display: flex;
	flex-direction: column;
	gap: 1.75rem;
	padding-block: 4rem;
}

.nl-link-columns__heading,
.nl-link-columns__title {
	margin: 0;
}

.nl-link-columns__columns {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(16.25rem, 1fr));
	gap: 2rem 3rem;
}

.nl-link-columns__column {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.nl-link-columns__list {
	display: grid;
	gap: 0.625rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-link-columns__text,
.nl-link-columns__items {
	margin: 0;
}

/* RULED (board rijkshuisstijl/PtStart): a light hairline above and below
   each column, the more-link bold and underlined with a chevron. Tokens only. */
.nl-link-columns--ruled .nl-link-columns__column {
	gap: 0.875rem;
	padding-block: 1.75rem;
	border-block: 1px solid
		var(
			--nldesign-color-border-light,
			var(--nldesign-color-border-dark, currentcolor)
		);
}

.nl-link-columns__items {
	display: grid;
	gap: 0.375rem;
}

.nl-link-columns__more {
	display: inline-flex;
	align-items: center;
	gap: 0.375rem;
	align-self: flex-start;
	font-weight: 600;
	text-decoration: underline;
}

.nl-link-columns__chevron {
	inline-size: 1rem;
	block-size: 1rem;
	fill: currentcolor;
}

@media (max-width: 600px) {
	.nl-link-columns__inner {
		padding-block: 2rem;
	}
}
</style>
