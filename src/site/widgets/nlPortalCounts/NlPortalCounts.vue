<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	What the portal publishes, in numbers (home-and-theme-landing-pages
	REQ-HTL-004): one request for the facet counts, made without the viewer's
	session so an officer sees what the public sees. Each number links to the
	search with that filter set. A count the endpoint did not answer is left
	out, never shown as zero.
-->
<template>
	<section
		class="nl-portal-counts"
		:class="{ 'nl-portal-counts--card': isCard }"
		data-testid="nl-portal-counts">
		<h2
			v-if="heading"
			:class="isCard ? 'utrecht-heading-3' : 'utrecht-heading-2'">
			{{ heading }}
		</h2>
		<p v-if="intro" class="utrecht-paragraph nl-portal-counts__intro">
			{{ intro }}
		</p>
		<p v-if="state === 'loading'" class="utrecht-paragraph" role="status">
			{{ say('loading') }}
		</p>
		<p
			v-else-if="state !== 'ok' || counts.length === 0"
			class="utrecht-paragraph"
			data-testid="nl-portal-counts-empty">
			{{ say(state === 'ok' ? 'empty' : state) }}
		</p>
		<ul v-else class="nl-portal-counts__list">
			<li
				v-for="entry in shown"
				:key="entry.value"
				class="nl-portal-counts__item"
				data-testid="nl-portal-count">
				<a class="utrecht-link" :href="hrefOf(entry)">
					<span class="nl-portal-counts__number">{{ entry.count }}</span>
					<span class="nl-portal-counts__label">{{ entry.label }}</span>
				</a>
			</li>
		</ul>
		<p
			v-if="note"
			class="nl-portal-counts__note"
			data-testid="nl-portal-counts-note">
			{{ note }}
		</p>
		<a
			v-if="more"
			class="utrecht-link nl-portal-counts__more"
			:href="more.href"
			data-testid="nl-portal-counts-more"
			@click="open"
			>{{ linkLabel }}</a
		>
	</section>
</template>

<script>
import { authoredLink, staysInSite } from '../../components/mijn/links.js'
import { fetchCounts } from '../../lib/subjects.js'
import { pageLocale } from '../../pages/inbox/translate.js'
import strings from './strings.js'

import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/specs/portal-federated-search/spec.md
 */
export default {
	name: 'NlPortalCounts',

	props: {
		/** The heading. */
		heading: { type: String, default: '' },
		/** What to count per: `category`, `subject` or `year`. */
		by: { type: String, default: 'category' },
		/** The search page the counts link into. */
		searchRoute: { type: String, default: '/zoeken' },
		/** `plain`, or `card`: a bordered card whose counts are bordered tiles, two to a row. */
		display: { type: String, default: 'plain' },
		/** A line under the heading. */
		intro: { type: String, default: '' },
		/** A small muted line under the counts, such as where they come from. */
		note: { type: String, default: '' },
		/** The label of a link under the counts; shown with `linkHref`. */
		linkLabel: { type: String, default: '' },
		/** Where that link goes. */
		linkHref: { type: String, default: '' },
		/** At most this many counts, largest first as the endpoint orders them; 0 shows all. */
		limit: { type: Number, default: 0 },
		/**
		 * Counts to draw in place of reading them, shaped as the counts
		 * endpoint answers (`[{value, label, count, href}]`). A gallery
		 * miniature hands them in: nothing is read.
		 */
		sampleCounts: { type: Array, default: null },
	},

	emits: ['navigate'],

	data() {
		return { counts: [], state: 'loading' }
	},

	computed: {
		/**
		 * @return {boolean} Whether the counts draw as one card.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-live-counts-may-draw-as-one-card-with-an-intro-a-note-and-a-link
		 */
		isCard() {
			return this.display === 'card'
		},

		/**
		 * @return {Array<object>} The counts, at most `limit` of them.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-live-counts-may-draw-as-one-card-with-an-intro-a-note-and-a-link
		 */
		shown() {
			const limit = Number(this.limit) || 0
			return limit > 0 ? this.counts.slice(0, limit) : this.counts
		},

		/**
		 * @return {object|null} The link under the counts, when both parts are declared and safe.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-live-counts-may-draw-as-one-card-with-an-intro-a-note-and-a-link
		 */
		more() {
			if (String(this.linkLabel || '').trim() === '') {
				return null
			}
			return authoredLink(this.linkHref) || null
		},
	},

	/**
	 * Read the counts once the widget is on the page.
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
	 */
	async mounted() {
		if (this.sampleCounts) {
			this.counts = this.sampleCounts
			this.state = 'ok'
			return
		}
		const answer = await fetchCounts(this.by, {
			searchRoute: this.searchRoute || '/zoeken',
			locale: pageLocale(),
		})
		this.counts = answer.counts
		this.state = answer.state
	},

	methods: {
		/**
		 * Follow the link in the site, unless the visitor asked for a new tab.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-live-counts-may-draw-as-one-card-with-an-intro-a-note-and-a-link
		 */
		open(event) {
			if (staysInSite(event, this.more)) {
				event.preventDefault()
				this.$emit('navigate', this.more.route)
			}
		},

		/**
		 * @param {{href: string}} entry A count.
		 * @return {string} Its search page in the site's own addressing.
		 * @spec openspec/specs/site-navigation/spec.md#requirement-a-block-link-to-a-site-page-carries-the-sites-own-address
		 */
		hrefOf(entry) {
			return authoredLink(entry.href)?.href || ''
		},

		/**
		 * @param {string} key A string key.
		 * @return {string} The words in the page language.
		 * @spec openspec/specs/portal-federated-search/spec.md
		 */
		say(key) {
			return (strings[pageLocale()] || strings.en)[key]
		},
	},
}
</script>

<style scoped>
.nl-portal-counts__list {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(12rem, 1fr));
	gap: var(--utrecht-space-block-md, 1rem);
	list-style: none;
	margin: 0;
	padding: 0;
}

.nl-portal-counts__item .utrecht-link {
	display: flex;
	flex-direction: column;
	text-decoration: none;
}

/* THE CARD (board Zuiddrecht Home, "Openbare informatie"): heading, intro,
   the counts as bordered tiles two to a row, a muted note and a link, in one
   bordered card. Tokens only. */
.nl-portal-counts--card {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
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

.nl-portal-counts--card > * {
	margin: 0;
}

.nl-portal-counts--card .nl-portal-counts__list {
	grid-template-columns: repeat(2, minmax(0, 1fr));
	gap: 0.625rem;
}

.nl-portal-counts--card .nl-portal-counts__item .utrecht-link {
	gap: 0.125rem;
	block-size: 100%;
	box-sizing: border-box;
	padding: 0.75rem 0.875rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(
				--nldesign-color-border-dark,
				var(--utrecht-color-grey-80, currentcolor)
			)
		);
	border-radius: var(
		--nldesign-website-border-radius,
		var(--utrecht-border-radius-sm, 0.375rem)
	);
}

.nl-portal-counts--card .nl-portal-counts__number {
	color: var(--utrecht-document-color, CanvasText);
	font-size: 1.75rem;
	font-weight: 700;
	line-height: 1.2;
}

.nl-portal-counts--card .nl-portal-counts__label {
	font-size: 0.9375rem;
	font-weight: 600;
	/* A long Dutch compound breaks at a syllable, not at any letter. */
	hyphens: auto;
	overflow-wrap: break-word;
}

.nl-portal-counts__note {
	color: var(--nldesign-color-text-muted, var(--utrecht-color-grey-30, inherit));
	font-size: 0.9375rem;
}

.nl-portal-counts__more {
	align-self: flex-start;
	font-weight: 600;
}

.nl-portal-counts__number {
	font-size: var(--utrecht-heading-2-font-size, 2rem);
	font-weight: var(--utrecht-heading-2-font-weight, inherit);
}
</style>
