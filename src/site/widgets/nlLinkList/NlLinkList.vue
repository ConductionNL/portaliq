<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A list of links, with a heading above it (design D1 row 54).

	A `nav`, because that is what a list of links to other pages is, and a
	screen-reader user navigates by landmark. The heading names the landmark,
	so three link lists on one page are three different landmarks; with
	`headingHidden` it names the landmark without being drawn. A list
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
		<h2
			v-if="heading"
			:id="headingId"
			class="utrecht-heading-3"
			:class="{
				'nl-link-list__eyebrow': headingShownAs === 'eyebrow',
				'nl-link-list__hidden': headingHidden,
			}">
			{{ heading }}
		</h2>
		<p v-if="intro" class="utrecht-paragraph nl-link-list__intro">
			{{ intro }}
		</p>
		<!-- As an index (board frankendesk/PtCatalogue): a search field, a
		     button per topic, then the links as cards in groups under their
		     own heading. The narrowing happens here; nothing is sent. -->
		<template v-if="isIndex">
			<form
				v-if="searchLabel"
				class="nl-link-list__search"
				role="search"
				data-testid="nl-link-list-search"
				@submit.prevent>
				<label class="nl-link-list__hidden" :for="`${headingId}-q`">
					{{ searchLabel }}
				</label>
				<input
					:id="`${headingId}-q`"
					v-model="query"
					class="utrecht-textbox nl-link-list__input"
					type="search"
					:placeholder="searchPlaceholder" />
			</form>
			<div
				v-if="safeTopics.length > 0"
				class="nl-link-list__topics"
				role="group"
				:aria-label="topicsLabel || say('topics')"
				data-testid="nl-link-list-topics">
				<button
					v-for="choice in topicChoices"
					:key="choice.id"
					type="button"
					class="nl-link-list__topic"
					:aria-pressed="topic === choice.id ? 'true' : 'false'"
					@click="topic = choice.id">
					{{ choice.label }}
				</button>
			</div>
			<p class="nl-link-list__hidden" role="status" aria-live="polite">
				{{ resultCount }}
			</p>
			<p
				v-if="groupsShown.length === 0"
				class="utrecht-paragraph"
				data-testid="nl-link-list-none">
				{{ say('none') }}
			</p>
			<section
				v-for="(group, groupIndex) in groupsShown"
				:key="group.key"
				class="nl-link-list__group"
				:aria-labelledby="
					group.heading ? `${headingId}-g${groupIndex}` : undefined
				"
				data-testid="nl-link-list-group">
				<h2
					v-if="group.heading"
					:id="`${headingId}-g${groupIndex}`"
					class="utrecht-heading-3 nl-link-list__group-heading">
					{{ group.heading }}
				</h2>
				<ul
					class="nl-link-list__cards"
					:style="{ '--nl-link-list-columns': columnCount }">
					<li v-for="(link, index) in group.links" :key="index">
						<a
							class="nl-link-list__card"
							:href="link.href"
							data-testid="nl-link-list-card"
							@click="open($event, link)">
							<strong class="nl-link-list__card-title">{{
								link.label
							}}</strong>
							<span
								v-if="link.description"
								class="nl-link-list__card-text"
								>{{ link.description }}</span
							>
							<span
								v-if="link.facts.length > 0"
								class="nl-link-list__card-facts"
								data-testid="nl-link-list-card-facts">
								<span
									v-for="(fact, factIndex) in link.facts"
									:key="factIndex"
									>{{ fact }}</span
								>
							</span>
						</a>
					</li>
				</ul>
			</section>
		</template>
		<template v-else>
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
						:aria-current="link.current ? 'page' : undefined"
						@click="open($event, link)"
						><svg
							v-if="iconPath"
							class="nl-link-list__icon"
							data-testid="nl-link-list-icon"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path :d="iconPath" fill="currentColor" /></svg
						>{{ link.label
						}}<svg
							v-if="isTile"
							class="nl-link-list__chevron"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path
								d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" /></svg
						><span
							v-if="link.count !== null"
							class="nl-link-list__count"
							data-testid="nl-link-list-count"
							>{{ link.count }}</span
						></a
					>
					<span
						v-if="link.description"
						class="utrecht-link-list__description">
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
			<!-- A note under the links, after a rule (board conduction/PtDocuments:
			     "Mis je een document?" under the folders). -->
			<p
				v-if="note"
				class="utrecht-paragraph nl-link-list__note"
				data-testid="nl-link-list-note">
				{{ note }}
			</p>
			<!-- Under the links: a caption, a line that may name the signed-in
			     organisation and one link (board conduction/PtAccount: "Je
			     organisatie", the name, "Naar Team"). -->
			<div
				v-if="footerShown"
				class="nl-link-list__footer"
				data-testid="nl-link-list-footer">
				<span
					v-if="footerShown.caption"
					class="nl-link-list__footer-caption"
					>{{ footerShown.caption }}</span
				>
				<strong v-if="footerShown.text" class="nl-link-list__footer-text">{{
					footerShown.text
				}}</strong>
				<a
					v-if="footerShown.link"
					class="utrecht-link nl-link-list__footer-link"
					:href="footerShown.link.href"
					@click="open($event, footerShown.link)"
					>{{ footerShown.link.label }}</a
				>
			</div>
		</template>
	</component>
</template>

<script>
import { authoredLink, staysInSite } from '../../components/mijn/links.js'
import { pageLocale } from '../../pages/inbox/translate.js'
import { listLines } from '../nlList/lines.js'
import { documentsReadOnce, readPapers } from '../nlOwnRecordList/records.js'
import { ownCollection, ownRows, ownShell } from '../ownData.js'
import { linkFacts } from './facts.js'
import { listFooter } from './footer.js'
import { gridColumns, groupsInView, linkTopics, topicList } from './linkIndex.js'
import { headingLook, linkIconPath } from './look.js'
import {
	countKey,
	currentLinkIndex,
	distinctCountSources,
	linkCount,
	linkCountSources,
	linkLabel,
	linkListDisplay,
} from './sideMenu.js'
import strings from './strings.js'

import '@utrecht/link-list-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/** A number per mounted list, so every heading id on the page is unique. */
let instances = 0

export default {
	name: 'NlLinkList',

	inject: {
		siteOrganisationName: { default: () => () => '' },
	},

	props: {
		/** The heading above the list. */
		heading: { type: String, default: '' },
		/**
		 * Keep the heading for screen readers only: it still names the
		 * landmark, but is not drawn (a side menu the board draws bare).
		 */
		headingHidden: { type: Boolean, default: false },
		/**
		 * The links: `{label, href, description, facts}`. `facts` are short
		 * lines under the description, such as a service's cost and duration.
		 * `labels` holds the text per page language (`{en: 'Invoices'}`).
		 */
		links: { type: Array, default: () => [] },
		/**
		 * `plain`, `card` (a bordered card), `tinted` (a light ground of the
		 * primary colour), `inverse` (a card on the primary colour, light text)
		 * `accent` (a thick line in the accent above), `grid` (an index of
		 * cards) or `side` (a side menu in a card, boards conduction/PtTeam
		 * and PtEnvironment; the link marked `current: true` is the page).
		 */
		display: { type: String, default: 'plain' },
		/** A line under the heading, before the links. */
		intro: { type: String, default: '' },
		/** 'eyebrow' draws the heading as a small uppercase line over the list (board conduction/PtDocuments, "Mappen"); 'heading', the default, as a heading. */
		headingLook: { type: String, default: 'heading' },
		/** An icon before each link, such as 'folder'; none when absent or unknown. */
		linkIcon: { type: String, default: '' },
		/** A line under the links, after a rule, such as "Mis je een document? Vraag het via een ticket.". */
		note: { type: String, default: '' },
		/**
		 * Lines that are no links, between the intro and the links, each
		 * marked by a small square in the primary colour (board
		 * rijkshuisstijl/PtStart, "Aangesloten organisaties").
		 */
		items: { type: Array, default: () => [] },
		/**
		 * With display `grid`: the links in groups, each `{heading, links}`,
		 * drawn under their own heading (board frankendesk/PtCatalogue).
		 * Without groups the `links` form one group without a heading.
		 */
		groups: { type: Array, default: () => [] },
		/** With display `grid`: the number of cards per row, 2 to 4. */
		columns: { type: Number, default: 3 },
		/** With display `grid`: the search field's label; none, no field. */
		searchLabel: { type: String, default: '' },
		/** The example in the search field. */
		searchPlaceholder: { type: String, default: '' },
		/**
		 * With display `grid`: a button per topic, each `{id, label}`; a
		 * link names its topics in `topics: [id]`. A first button shows all.
		 */
		topics: { type: Array, default: () => [] },
		/** The name of the topic buttons, read out by a screen reader. */
		topicsLabel: { type: String, default: '' },
		/** The label of the button that shows all; the page language's word when empty. */
		allLabel: { type: String, default: '' },
		/**
		 * The shell's signed-in data, handed down by the grid only when a link
		 * names a `count`; never authored. Signed out no link shows a number.
		 */
		mijn: { type: Object, default: null },
		/**
		 * A part under the links: `{caption, text, link}`, with the words per
		 * page language in `captions`, `texts` and the link's `labels`. The
		 * text may name the signed-in organisation with `{organisationName}`
		 * (board conduction/PtAccount: "Je organisatie", the name, "Naar Team").
		 */
		footer: { type: Object, default: null },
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
			/** What the visitor typed in an index's search field. */
			query: '',
			/** The chosen topic of an index, '' for all. */
			topic: '',
			/** Rows per `app:collection` the links count, null for a failed read. */
			countStore: {},
			/** The number of the latest count read; an older one is dropped. */
			countLoad: 0,
		}
	},

	computed: {
		/**
		 * @return {string} How the heading is drawn: 'heading' or 'eyebrow'.
		 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-its-heading-as-an-eyebrow-an-icon-before-each-link-and-a-note-under-its-links
		 */
		headingShownAs() {
			return headingLook(this.headingLook)
		},

		/**
		 * @return {string} The SVG path of the icon before each link, or '' for none.
		 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-its-heading-as-an-eyebrow-an-icon-before-each-link-and-a-note-under-its-links
		 */
		iconPath() {
			return linkIconPath(this.linkIcon)
		},

		/**
		 * @return {object|null} The footer with its words in the page language, or null.
		 * @spec openspec/changes/link-list-footer/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-a-footer-under-its-links
		 */
		footerShown() {
			return listFooter(this.footer, {
				language: pageLocale(),
				organisation: this.siteOrganisationName(),
			})
		},

		/**
		 * @return {Array<{title: string, text: string}>} The lines with text.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-link-list-may-hold-lines-that-are-no-links
		 */
		safeItems() {
			return listLines(this.items)
		},

		/**
		 * @return {string} `plain`, `card`, `tinted`, `inverse`, `accent`, `grid` or `side`.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-a-card-or-under-an-accent-line
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-a-card-on-the-primary-colour
		 */
		safeDisplay() {
			return linkListDisplay(this.display)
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
			return this.linksOf(this.links)
		},

		/**
		 * Whether the list draws as an index of cards (board
		 * frankendesk/PtCatalogue).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-an-index-of-cards-with-search-and-topics
		 */
		isIndex() {
			return this.safeDisplay === 'grid'
		},

		/** @return {number} The cards per row. */
		columnCount() {
			return gridColumns(this.columns)
		},

		/**
		 * The groups with their usable links; without groups the links form
		 * one group without a heading.
		 *
		 * @return {Array<{key: string, heading: string, links: Array<object>}>} The groups.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-an-index-of-cards-with-search-and-topics
		 */
		safeGroups() {
			const groups =
				Array.isArray(this.groups) && this.groups.length > 0
					? this.groups
					: [{ heading: '', links: this.links }]
			return groups
				.filter((group) => group && typeof group === 'object')
				.map((group, index) => ({
					key: `g${index}`,
					heading: String(group.heading || '').trim(),
					links: this.linksOf(group.links),
				}))
				.filter((group) => group.links.length > 0)
		},

		/** @return {Array<{id: string, label: string}>} The authored topics. */
		safeTopics() {
			return topicList(this.topics)
		},

		/** @return {Array<{id: string, label: string}>} 'All' first, then the topics. */
		topicChoices() {
			return [
				{ id: '', label: this.allLabel || this.say('all') },
				...this.safeTopics,
			]
		},

		/**
		 * @return {Array<object>} The groups with the links that match the search and topic.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-an-index-of-cards-with-search-and-topics
		 */
		groupsShown() {
			return groupsInView(this.safeGroups, this.query, this.topic)
		},

		/** @return {string} How many links are in view, for a screen reader. */
		resultCount() {
			const count = this.groupsShown.reduce(
				(sum, group) => sum + group.links.length,
				0,
			)
			if (count === 0) {
				return this.say('none')
			}
			return count === 1
				? this.say('one')
				: this.say('many').replace('{count}', String(count))
		},
	},

	watch: {
		/**
		 * The shell answers the contributions after the session: count once
		 * they arrive, and again when a sign-in or sign-out replaces them.
		 *
		 * @return {void}
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
		 */
		'mijn.contributions': function () {
			this.loadCounts()
		},
	},

	mounted() {
		this.loadCounts()
	},

	methods: {
		/**
		 * The links that have both a text and an address inside this site or on
		 * the web. A half-filled row is left out rather than rendered as a link
		 * to nowhere.
		 *
		 * @param {unknown} links The authored links.
		 * @return {Array<object>} The links.
		 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-a-link-in-a-link-list-or-a-button-link-must-open-the-page-wherever-the-site-is-served
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		linksOf(links) {
			const list = Array.isArray(links) ? links : []
			const current = currentLinkIndex(list)
			return list
				.map((link, index) => ({ link, current: index === current }))
				.filter(({ link }) => link && String(link.href || '').trim() !== '')
				.map(({ link, current: isCurrent }) => ({
					current: isCurrent,
					authored: authoredLink(link.href),
					label: linkLabel(link, pageLocale()),
					description: String(link.description || '').trim(),
					facts: linkFacts(link.facts),
					topics: linkTopics(link.topics),
					count: linkCount(linkCountSources(link), this.countStore),
				}))
				.filter((link) => link.authored !== null)
				.map((link) => ({
					current: link.current,
					href: link.authored.href,
					route: link.authored.route,
					label: link.label,
					description: link.description,
					facts: link.facts,
					topics: link.topics,
					count: link.count,
				}))
		},

		/**
		 * Read every collection a link counts, once the shell holds a visitor.
		 * Each collection is read once, however many links count it.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
		 */
		async loadCounts() {
			// A later call (a sign-out, another visitor) wins over a read
			// still under way, so a count never outlives its visitor.
			const load = this.startCountLoad()
			if (ownShell(this.mijn) === null) {
				this.countStore = {}
				return
			}
			const store = {}
			for (const source of distinctCountSources(this.links)) {
				store[countKey(source)] = await this.readCount(source)
				if (load !== this.countLoad) {
					return
				}
			}
			this.countStore = store
		},

		/**
		 * Start a new count load: the papers reader starts afresh and the
		 * load number moves on, so an older load stops writing.
		 *
		 * @return {number} The number of this load.
		 * @spec openspec/changes/folder-paper-counts/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
		 */
		startCountLoad() {
			// A fresh papers reader per load, so a sign-out or a failed read is not kept.
			this.paperApi = null
			return ++this.countLoad
		},

		/**
		 * The rows of one counted collection, or its papers when the source
		 * names a group of them; null when it is not offered.
		 *
		 * @param {{app: string, collection: string, documents?: string}} source A counted collection.
		 * @return {Promise<Array|null>} The rows or papers, or null.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
		 */
		async readCount(source) {
			const collection = ownCollection(
				this.mijn,
				source.app,
				source.collection,
			)
			if (!collection) {
				return null
			}
			const rows = await ownRows(this.mijn, collection)
			return source.documents
				? this.readPaperCount({ collection, rows, group: source.documents })
				: rows
		},

		/**
		 * The papers of one group on the given rows, read through the same
		 * once-per-row reader the documents table uses.
		 *
		 * @param {{collection: object, rows: Array|null, group: string}} read The collection the papers hang on, its rows and the papers group.
		 * @return {Promise<Array|null>} The papers, or null when they cannot be read.
		 * @spec openspec/changes/folder-paper-counts/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
		 */
		readPaperCount(read) {
			this.paperApi = this.paperApi || documentsReadOnce(this.mijn?.api)
			return readPapers({ ...read, api: this.paperApi })
		},

		/**
		 * @param {string} key A string key.
		 * @return {string} The words in the page language.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-as-an-index-of-cards-with-search-and-topics
		 */
		say(key) {
			return (strings[pageLocale()] || strings.en)[key]
		},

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

/* The number beside a folder (board conduction/PtDocuments, "Mappen"): a
   pill at the end of the row, filled on the page on screen. */
.nl-link-list__count {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	min-width: 22px;
	height: 22px;
	margin-inline-start: auto;
	padding: 0 7px;
	box-sizing: border-box;
	border-radius: 999px;
	background: var(
		--nldesign-color-primary-light,
		var(--color-primary-element-light)
	);
	color: var(
		--nldesign-color-primary-dark,
		var(--color-primary-element-light-text)
	);
	font-size: 0.75rem;
	font-weight: 700;
}

[aria-current='page'] > .nl-link-list__count {
	background: var(--nldesign-color-primary, var(--color-primary-element));
	color: var(--nldesign-color-primary-text, var(--color-primary-element-text));
}

/* A side menu (boards conduction/PtTeam and PtEnvironment, "Instellingen"):
   a card of full-width rows, the current page on a tinted ground with a bar
   in the primary colour at its start. No list markers. */
.nl-link-list--side {
	padding: 0.5rem;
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
		var(--utrecht-border-radius-md, 0.625rem)
	);
	background-color: var(--nldesign-website-card-background-color, Canvas);
	--utrecht-link-list-marker-color: transparent;
}

.nl-link-list--side .utrecht-link-list {
	display: grid;
	gap: 0.125rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-link-list--side .utrecht-link-list__item {
	margin: 0;
	padding: 0;
}

.nl-link-list--side .utrecht-link-list__item::before {
	content: none;
}

.nl-link-list--side .utrecht-link-list__link {
	display: flex;
	align-items: center;
	min-block-size: 2.5rem;
	padding: 0 0.75rem;
	border-radius: 0.375rem;
	font-weight: 500;
	text-decoration: none;
	color: var(--nldesign-color-text, inherit);
}

.nl-link-list--side .utrecht-link-list__link:hover {
	background: var(--nldesign-color-primary-light, transparent);
}

.nl-link-list--side .utrecht-link-list__link[aria-current='page'] {
	border-radius: 0 0.375rem 0.375rem 0;
	background: var(--nldesign-color-primary-light, transparent);
	box-shadow: inset 3px 0 0 var(--nldesign-color-primary, currentcolor);
	font-weight: 700;
}

/* A heading drawn as an eyebrow (board conduction/PtDocuments, "Mappen"). */
.nl-link-list__eyebrow {
	margin: 0;
	padding: 0.25rem 0.75rem 0.625rem;
	font-size: 0.75rem;
	font-weight: 700;
	letter-spacing: 0.08em;
	text-transform: uppercase;
	color: var(--nldesign-color-text-secondary, inherit);
}

/* The icon before each link (linkIcon), in the link's own colour. */
.nl-link-list__icon {
	flex: none;
	inline-size: 20px;
	block-size: 20px;
	margin-inline-end: 0.625rem;
}

/* A note under the links, set off by a rule (board conduction/PtDocuments). */
.nl-link-list__note {
	margin: 0.875rem 0.75rem 0;
	padding-block-start: 0.875rem;
	border-block-start: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
	font-size: 0.8125rem;
	line-height: 1.5;
	color: var(--nldesign-color-text-secondary, inherit);
}

/* The part under the links (board conduction/PtAccount: "Je organisatie",
   the name, "Naar Team"), set off by a rule. */
.nl-link-list__footer {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
	margin-block-start: 0.625rem;
	padding: 0.75rem 0.75rem 0.25rem;
	border-block-start: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(
				--nldesign-color-border-dark,
				var(--utrecht-color-grey-80, currentcolor)
			)
		);
}

.nl-link-list__footer-caption {
	font-size: 0.6875rem;
	letter-spacing: 0.08em;
	text-transform: uppercase;
}

.nl-link-list__footer-text {
	font-size: 0.875rem;
	color: var(--nldesign-color-text, inherit);
}

.nl-link-list__footer-link {
	font-size: 0.875rem;
	font-weight: 600;
	text-decoration: none;
}

/* On a phone the side menu is a row of tabs that scrolls sideways (boards
   conduction/PtTeamPhone, PtDocumentsPhone and PtAccountPhone): one line,
   no wrapping, and the bar of the current page moves under it. 48rem is
   where the widget grid puts the menu above the content. */
@media (max-width: 48rem) {
	.nl-link-list--side {
		padding: 0.375rem;
	}

	.nl-link-list--side .utrecht-link-list {
		display: flex;
		gap: 0.25rem;
		overflow-x: auto;
		white-space: nowrap;
	}

	.nl-link-list--side .utrecht-link-list__item {
		flex: none;
	}

	.nl-link-list--side .utrecht-link-list__link {
		min-block-size: 2.25rem;
		font-size: 0.875rem;
		white-space: nowrap;
	}

	.nl-link-list--side .utrecht-link-list__link[aria-current='page'] {
		position: relative;
		border-radius: 0.375rem;
	}

	/* The bar under the current tab stops where the corner curve starts. */
	.nl-link-list--side .utrecht-link-list__link[aria-current='page']::after {
		content: '';
		position: absolute;
		inset-block-end: 0;
		inset-inline: 0.375rem;
		border-block-end: 3px solid var(--nldesign-color-primary, currentcolor);
		pointer-events: none;
	}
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
/* An index of cards (board frankendesk/PtCatalogue): a search field, a pill
   per topic, then a grid of cards per group. Tokens only. */
.nl-link-list--grid {
	display: flex;
	flex-direction: column;
	gap: 1.5rem;
}

.nl-link-list__hidden {
	position: absolute;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}

.nl-link-list__search {
	max-inline-size: 45rem;
}

.nl-link-list .nl-link-list__input {
	inline-size: 100%;
	max-inline-size: none;
	min-block-size: 2.75rem;
	box-sizing: border-box;
}

.nl-link-list__topics {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
}

.nl-link-list__topic {
	display: inline-flex;
	align-items: center;
	min-block-size: 2.25rem;
	padding: 0 0.875rem;
	border: 1px solid
		var(--nldesign-color-border, var(--utrecht-color-grey-80, currentcolor));
	border-radius: 999px;
	background: var(--nldesign-color-background, Canvas);
	color: var(--nldesign-color-text, CanvasText);
	font: inherit;
	font-size: 0.875rem;
	font-weight: 500;
	cursor: pointer;
}

.nl-link-list__topic:hover {
	border-color: var(--nldesign-color-primary, currentcolor);
}

.nl-link-list__topic[aria-pressed='true'] {
	border-color: var(--nldesign-color-primary, CanvasText);
	background: var(--nldesign-color-primary, CanvasText);
	color: var(--nldesign-color-primary-text, Canvas);
}

.nl-link-list__group {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.nl-link-list .nl-link-list__group-heading {
	margin: 0;
}

.nl-link-list__cards {
	display: grid;
	grid-template-columns: repeat(var(--nl-link-list-columns, 3), minmax(0, 1fr));
	gap: 1rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-link-list__cards > li {
	display: flex;
	margin: 0;
	padding: 0;
}

.nl-link-list__cards > li::before {
	content: none;
}

@media (max-width: 48rem) {
	.nl-link-list__cards {
		grid-template-columns: minmax(0, 1fr);
	}
}

.nl-link-list__card {
	display: flex;
	flex: 1;
	flex-direction: column;
	gap: 0.5rem;
	padding: 1.25rem;
	box-sizing: border-box;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, var(--utrecht-color-grey-80, currentcolor))
		);
	border-radius: var(--nldesign-website-border-radius, 4px);
	background: var(--nldesign-color-background, Canvas);
	color: var(--nldesign-color-text, CanvasText);
	text-decoration: none;
}

.nl-link-list__card:hover {
	border-color: var(--nldesign-color-primary, currentcolor);
}

.nl-link-list__card:focus-visible {
	outline: 2px solid var(--nldesign-color-primary, currentcolor);
	outline-offset: 2px;
}

.nl-link-list__card-title {
	font-size: 1.0625rem;
	font-weight: 600;
	color: var(
		--nldesign-color-primary-hover,
		var(--nldesign-color-primary, LinkText)
	);
}

.nl-link-list__card:hover .nl-link-list__card-title {
	text-decoration-line: underline;
}

.nl-link-list__card-text {
	font-size: 0.875rem;
	line-height: 1.5;
}

.nl-link-list__card-facts {
	display: flex;
	flex-wrap: wrap;
	gap: 0.375rem 0.75rem;
	margin-block-start: 0.25rem;
	font-size: 0.8125rem;
	color: var(--nldesign-color-text-muted, var(--utrecht-document-color, inherit));
}
</style>
