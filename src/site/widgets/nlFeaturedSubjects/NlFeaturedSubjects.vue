<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The subjects an administrator features in the publication catalogue
	(home-and-theme-landing-pages REQ-HTL-003): image, title, summary and how
	many publications each holds, linking to its own page. Read as an
	anonymous visitor. Without the catalogue it says so in words.
-->
<template>
	<section
		class="nl-featured-subjects"
		:class="{ 'nl-featured-subjects--list': isList }"
		data-testid="nl-featured-subjects">
		<h2 v-if="heading" :class="isList ? 'utrecht-heading-3' : 'utrecht-heading-2'">
			{{ heading }}
		</h2>
		<p v-if="state === 'loading'" class="utrecht-paragraph" role="status">
			{{ say('loading') }}
		</p>
		<p
			v-else-if="state !== 'ok' || subjects.length === 0"
			class="utrecht-paragraph"
			data-testid="nl-featured-subjects-empty">
			{{ say(state === 'ok' ? 'empty' : state) }}
		</p>
		<ul v-else class="nl-featured-subjects__list">
			<li
				v-for="subject in subjects"
				:key="subject.id || subject.slug"
				class="nl-featured-subjects__item"
				data-testid="nl-featured-subject">
				<a
					class="utrecht-link nl-featured-subjects__link"
					:href="hrefOf(subject)">
					<img
						v-if="subject.image"
						class="nl-featured-subjects__image"
						:src="subject.image.url"
						:alt="subject.image.alt"
						loading="lazy" />
					<span
						v-else-if="isList"
						class="nl-featured-subjects__image nl-featured-subjects__image--none"
						aria-hidden="true" />
					<span class="nl-featured-subjects__text">
						<span class="nl-featured-subjects__title">{{
							subject.title
						}}</span>
						<span
							v-if="subject.summary"
							class="utrecht-paragraph nl-featured-subjects__summary"
							>{{ subject.summary }}</span
						>
						<span
							v-if="subject.publicationCount !== null"
							class="nl-featured-subjects__count"
							>{{ countText(subject) }}</span
						>
					</span>
				</a>
			</li>
		</ul>
	</section>
</template>

<script>
import { authoredLink } from '../../components/mijn/links.js'
import { fetchFeatured, subjectHref } from '../../lib/subjects.js'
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
	name: 'NlFeaturedSubjects',

	props: {
		/** The heading. */
		heading: { type: String, default: '' },
		/** The most subjects to show. */
		count: { type: Number, default: 6 },
		/** The page a subject opens under; the slug is appended. */
		subjectRoute: { type: String, default: '/onderwerp' },
		/** `cards`, a grid of bordered cards; or `list`, rows of a small image, the title as a link, the summary and the count (board Zuiddrecht Home). */
		display: { type: String, default: 'cards' },
	},

	data() {
		return { subjects: [], state: 'loading' }
	},

	computed: {
		/**
		 * @return {boolean} Whether the subjects draw as rows.
		 * @spec openspec/changes/site-matches-the-zuiddrecht-boards/specs/portaliq-cms/spec.md#requirement-featured-subjects-may-draw-as-a-list
		 */
		isList() {
			return this.display === 'list'
		},
	},

	/**
	 * Read the featured subjects once the widget is on the page.
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md
	 */
	async mounted() {
		const answer = await fetchFeatured({
			count: this.count > 0 ? this.count : 6,
		})
		this.subjects = answer.subjects
		this.state = answer.state
	},

	methods: {
		/**
		 * @param {string} key A string key.
		 * @return {string} The words in the page language.
		 * @spec openspec/specs/portal-federated-search/spec.md
		 */
		say(key) {
			return (strings[pageLocale()] || strings.nl)[key]
		},

		/**
		 * @param {{slug: string}} subject The subject.
		 * @return {string} Its page, in the site's own addressing.
		 * @spec openspec/specs/portal-federated-search/spec.md
		 * @spec openspec/specs/site-navigation/spec.md#requirement-a-block-link-to-a-site-page-carries-the-sites-own-address
		 */
		hrefOf(subject) {
			const route = subjectHref(
				subject.slug,
				this.subjectRoute || '/onderwerp',
			)
			return authoredLink(route)?.href || route
		},

		/**
		 * @param {{publicationCount: number}} subject The subject.
		 * @return {string} How many publications it holds.
		 * @spec openspec/specs/portal-federated-search/spec.md
		 */
		countText(subject) {
			return subject.publicationCount === 1
				? this.say('one')
				: this.say('publications').replace(
						'{count}',
						String(subject.publicationCount),
					)
		},
	},
}
</script>

<style scoped>
.nl-featured-subjects__list {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr));
	gap: var(--utrecht-space-block-md, 1rem);
	list-style: none;
	margin: 0;
	padding: 0;
}

.nl-featured-subjects__link {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-xs, 0.25rem);
	block-size: 100%;
	padding: var(--utrecht-space-block-md, 1rem);
	border: var(--utrecht-border-width-sm, 1px) solid
		var(--utrecht-color-grey-80, currentcolor);
	text-decoration: none;
}

.nl-featured-subjects__image {
	inline-size: 100%;
	aspect-ratio: 16 / 9;
	object-fit: cover;
}

.nl-featured-subjects__text {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-xs, 0.25rem);
}

.nl-featured-subjects__title {
	font-family: var(--utrecht-heading-3-font-family, inherit);
	font-size: var(--utrecht-heading-3-font-size, 1.25rem);
	font-weight: var(--utrecht-heading-3-font-weight, 700);
	line-height: var(--utrecht-heading-3-line-height, 1.3);
}

.nl-featured-subjects__count {
	font-size: var(--utrecht-document-font-size-sm, 0.875rem);
}

/* THE LIST (board Zuiddrecht Home, "Uitgelichte onderwerpen"): one row per
   subject under a rule, a small square image, the title as the link, the
   summary and the count in muted text. Tokens only. */
.nl-featured-subjects--list {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.nl-featured-subjects--list > * {
	margin: 0;
}

.nl-featured-subjects--list .nl-featured-subjects__list {
	display: flex;
	flex-direction: column;
	gap: 0;
}

.nl-featured-subjects--list .nl-featured-subjects__link {
	flex-direction: row;
	align-items: flex-start;
	gap: 1rem;
	padding: 0.75rem 0;
	border: 0;
	border-block-start: 1px solid var(--utrecht-color-grey-80, currentcolor);
}

.nl-featured-subjects--list .nl-featured-subjects__image {
	flex: 0 0 auto;
	inline-size: 3.5rem;
	block-size: 3.5rem;
	aspect-ratio: auto;
}

.nl-featured-subjects__image--none {
	background: var(--nldesign-color-surface-muted, var(--utrecht-color-grey-90, Canvas));
}

.nl-featured-subjects--list .nl-featured-subjects__title {
	font-size: 1rem;
	text-decoration: underline;
}

.nl-featured-subjects--list .nl-featured-subjects__summary {
	color: var(--utrecht-document-color, CanvasText);
	font-size: 0.9375rem;
	margin: 0;
}

.nl-featured-subjects--list .nl-featured-subjects__count {
	color: var(--nldesign-color-text-muted, var(--utrecht-color-grey-30, inherit));
}
</style>
