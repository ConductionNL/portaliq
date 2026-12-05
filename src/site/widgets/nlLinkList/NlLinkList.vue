<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A list of links, with a heading above it (design D1 row 54).

	A `nav`, because that is what a list of links to other pages is, and a
	screen-reader user navigates by landmark. The heading names the landmark,
	so three link lists on one page are three different landmarks. A list
	without a heading has no name to give, so it is no landmark: an unnamed
	`nav` beside a named one is the axe `landmark-unique` finding.
-->
<template>
	<component
		:is="heading ? 'nav' : 'div'"
		class="utrecht-link-list-nav"
		:class="
			safeDisplay === 'plain'
				? null
				: [
					`nl-link-list nl-link-list--${safeDisplay}`,
					{ 'nl-link-list--tile': isTile },
				]
		"
		:aria-labelledby="heading ? headingId : undefined"
		data-testid="nl-link-list">
		<h2 v-if="heading" :id="headingId" class="utrecht-heading-3">
			{{ heading }}
		</h2>
		<p v-if="intro" class="utrecht-paragraph nl-link-list__intro">
			{{ intro }}
		</p>
		<ul
			v-if="safeItems.length > 0"
			class="nl-link-list__items"
			data-testid="nl-link-list-items">
			<li
				v-for="(item, index) in safeItems"
				:key="index"
				class="nl-link-list__line">
				{{ item.title }}
			</li>
		</ul>
		<ul class="utrecht-link-list">
			<li
				v-for="(link, index) in safeLinks"
				:key="index"
				class="utrecht-link-list__item">
				<a
					class="utrecht-link utrecht-link-list__link"
					:href="link.href"
					@click="open($event, link)"
					>{{ link.label
					}}<svg
						v-if="isTile"
						class="nl-link-list__chevron"
						viewBox="0 0 24 24"
						aria-hidden="true"
						focusable="false">
						<path d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" /></svg
				></a>
				<span v-if="link.description" class="utrecht-link-list__description">
					{{ link.description }}
				</span>
				<!-- The link's facts, such as a service's cost, time to fill in
				     and how long the answer takes (board frankendesk/PtStart). -->
				<ul
					v-if="link.facts.length > 0"
					class="nl-link-list__facts"
					data-testid="nl-link-list-facts">
					<li v-for="(fact, factIndex) in link.facts" :key="factIndex">
						{{ fact }}
					</li>
				</ul>
			</li>
		</ul>
	</component>
</template>

<script>
import { authoredLink, staysInSite } from '../../components/mijn/links.js'
import { listLines } from '../nlList/lines.js'
import { linkFacts } from './facts.js'

import '@utrecht/link-list-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/** A number per mounted list, so every heading id on the page is unique. */
let instances = 0

export default {
	name: 'NlLinkList',

	props: {
		/** The heading above the list. */
		heading: { type: String, default: '' },
		/**
		 * The links: `{label, href, description, facts}`. `facts` are short
		 * lines under the description, such as a service's cost and duration.
		 */
		links: { type: Array, default: () => [] },
		/**
		 * `plain`, `card` (a bordered card), `tinted` (a light ground of the
		 * primary colour), `inverse` (a card on the primary colour, light text)
		 * or `accent` (a thick line in the accent above).
		 */
		display: { type: String, default: 'plain' },
		/** A line under the heading, before the links. */
		intro: { type: String, default: '' },
		/**
		 * Lines that are no links, between the intro and the links, each
		 * marked by a small square in the primary colour (board
		 * rijkshuisstijl/PtStart, "Aangesloten organisaties").
		 */
		items: { type: Array, default: () => [] },
	},

	emits: ['navigate'],

	/**
	 * The id of the heading that names this list's landmark, unique on the
	 * page.
	 *
	 * @return {{headingId: string}} The state.
	 * @spec openspec/specs/site-look/spec.md#requirement-a-link-list-must-be-a-named-landmark-with-targets-of-at-least-24px
	 */
	data() {
		instances += 1
		return {
			/** The id of the heading that names this list's landmark. */
			headingId: `nl-link-list-${instances}`,
		}
	},

	computed: {
		/**
		 * @return {Array<{title: string, text: string}>} The lines with text.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-link-list-may-hold-lines-that-are-no-links
		 */
		safeItems() {
			return listLines(this.items)
		},

		/**
		 * @return {string} `plain`, `card`, `tinted`, `inverse` or `accent`.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-a-card-or-under-an-accent-line
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-a-card-on-the-primary-colour
		 */
		safeDisplay() {
			return ['plain', 'card', 'tinted', 'inverse', 'accent'].includes(
				this.display,
			)
				? this.display
				: 'plain'
		},

		/**
		 * A card without a heading that holds one link is a tile, as board
		 * zuidwaard/PtStart draws "Storing melden": the whole card is the
		 * link, its label the tile's title with a chevron in the accent.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-card-with-one-link-and-no-heading-is-a-tile
		 */
		isTile() {
			return (
				this.safeDisplay === 'card'
				&& !this.heading
				&& this.safeLinks.length === 1
			)
		},

		/**
		 * The links that have both a text and an address inside this site or on
		 * the web. A half-filled row is left out rather than rendered as a link
		 * to nowhere.
		 *
		 * @return {Array<object>} The links.
		 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-a-link-in-a-link-list-or-a-button-link-must-open-the-page-wherever-the-site-is-served
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		safeLinks() {
			return (this.links || [])
				.filter((link) => link && String(link.href || '').trim() !== '')
				.map((link) => ({
					authored: authoredLink(link.href),
					label: String(link.label || link.href).trim(),
					description: String(link.description || '').trim(),
					facts: linkFacts(link.facts),
				}))
				.filter((link) => link.authored !== null)
				.map((link) => ({
					href: link.authored.href,
					route: link.authored.route,
					label: link.label,
					description: link.description,
					facts: link.facts,
				}))
		},
	},

	methods: {
		/**
		 * A plain click on a page of this site stays in the site. The address
		 * on the link is the site's own for that route, so a new tab opens the
		 * same page, also on a portal served through Nextcloud.
		 *
		 * @param {Event} event The click.
		 * @param {{href: string, route: string}} link The link.
		 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-a-link-in-a-link-list-or-a-button-link-must-open-the-page-wherever-the-site-is-served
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
/* The drawn displays (Zuiddrecht boards Home, Contentpagina and Publicatie).
   Tokens only; `plain` adds nothing. */
.nl-link-list__intro {
	margin: 0 0 0.75rem;
}

/* Lines that are no links (board rijkshuisstijl/PtStart): a square in the
   primary colour before each. */
.nl-link-list__items {
	display: grid;
	gap: 0.5rem;
	margin: 0 0 0.875rem;
	padding: 0;
	list-style: none;
}

.nl-link-list__line {
	display: flex;
	align-items: center;
	gap: 0.625rem;
}

.nl-link-list__line::before {
	content: '';
	flex: none;
	inline-size: 0.625rem;
	block-size: 0.625rem;
	background: var(--nldesign-color-primary, currentcolor);
}

.nl-link-list--card {
	padding: 1.75rem 2rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(
				--nldesign-color-border-dark,
				var(--utrecht-color-grey-80, currentcolor)
			)
		);
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
}

.nl-link-list--card .utrecht-link-list__link,
.nl-link-list--tinted .utrecht-link-list__link {
	font-weight: 600;
}

/* A card on a light ground of the primary colour, without a line (board
   Publicatie, "Zelf iets opvragen?"). */
.nl-link-list--tinted {
	padding: 1.5rem;
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(--nldesign-color-primary-light, transparent);
}

/* A card on the primary colour with light text and links (board
   zuidwaard/PtStart, "Storing buiten kantoortijd?"). The same colours as the
   inverse sign-in card, so the two read as one family. */
.nl-link-list--inverse {
	padding: 1.75rem;
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(
		--nldesign-color-primary-hover,
		var(--nldesign-color-primary, CanvasText)
	);
	color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-heading-3-color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-paragraph-color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-link-color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-link-hover-color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-link-visited-color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-link-list-marker-color: var(--nldesign-color-primary-text, Canvas);
}

.nl-link-list--inverse .utrecht-link-list__link {
	font-weight: 600;
	color: var(--nldesign-color-primary-text, Canvas);
}

.nl-link-list__facts {
	display: flex;
	flex-wrap: wrap;
	gap: 0.25rem 0.75rem;
	margin: 0.25rem 0 0;
	padding: 0;
	list-style: none;
	font-size: 0.8125rem;
	color: var(--nldesign-color-text-muted, var(--utrecht-document-color, inherit));
}

.nl-link-list__facts li {
	margin: 0;
	padding: 0;
}

.nl-link-list__facts li::before {
	content: none;
}

.nl-link-list--inverse .utrecht-link-list__description {
	color: inherit;
}

/* On the primary colour the links are outlined buttons side by side (board
   zuidwaard/PtStart: "Bel 0800 000 0000", "Storing melden"). */
.nl-link-list--inverse .utrecht-link-list {
	display: flex;
	flex-direction: row;
	flex-wrap: wrap;
	gap: 0.625rem;
	padding: 0;
	list-style: none;
}

.nl-link-list--inverse .utrecht-link-list__item {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
	margin: 0;
	padding: 0;
}

.nl-link-list--inverse .utrecht-link-list__item::before {
	content: none;
}

.nl-link-list--inverse .utrecht-link-list__link {
	display: inline-flex;
	align-items: center;
	min-block-size: 2.75rem;
	box-sizing: border-box;
	padding: 0 1.125rem;
	border: 2px solid var(--nldesign-color-primary-text, Canvas);
	border-radius: 6px;
}

/* The tile's title and the buttons on the primary colour carry no underline
   (board zuidwaard/PtStart), also under the designed header's rule that
   underlines every link-list link; hovering underlines them. */
.nl-link-list.nl-link-list--inverse .utrecht-link.utrecht-link-list__link,
.nl-link-list.nl-link-list--tile .utrecht-link.utrecht-link-list__link {
	text-decoration-line: none;
}

.nl-link-list.nl-link-list--inverse .utrecht-link.utrecht-link-list__link:hover,
.nl-link-list.nl-link-list--tile:hover .utrecht-link.utrecht-link-list__link {
	text-decoration-line: underline;
}

/* A one-link card is a tile (board zuidwaard/PtStart): the whole card is the
   link, the label a title in the primary colour with the accent chevron. */
.nl-link-list--tile {
	position: relative;
	padding: 1.5rem;
}

.nl-link-list--tile .utrecht-link-list {
	padding: 0;
	list-style: none;
}

.nl-link-list--tile .utrecht-link-list__item {
	display: flex;
	flex-direction: column;
	gap: 0.625rem;
	margin: 0;
	padding: 0;
}

.nl-link-list--tile .utrecht-link-list__item::before {
	content: none;
}

.nl-link-list--tile .utrecht-link-list__link {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 0.5rem;
	font-size: 1.25rem;
	font-weight: 700;
	color: var(--nldesign-color-primary, var(--utrecht-link-color, LinkText));
}

.nl-link-list--tile .utrecht-link-list__link::after {
	content: '';
	position: absolute;
	inset: 0;
}

.nl-link-list--tile:hover {
	border-color: var(--nldesign-color-primary, currentcolor);
}

.nl-link-list__chevron {
	flex: none;
	inline-size: 1.25rem;
	block-size: 1.25rem;
	fill: var(--nldesign-color-accent, currentcolor);
}

.nl-link-list--inverse h2 {
	margin-block-end: 0.75rem;
}

.nl-link-list--accent {
	padding-block-start: 1.25rem;
	border-block-start: 4px solid var(--nldesign-color-accent, currentcolor);
}

.nl-link-list h2 {
	margin-block-start: 0;
}

/* A card's heading stands 0.75rem above what follows, as the boards draw it. */
.nl-link-list--card h2,
.nl-link-list--tinted h2 {
	margin-block-end: 0.75rem;
}

.nl-link-list .utrecht-link-list {
	margin-block-start: 0;
}
</style>
