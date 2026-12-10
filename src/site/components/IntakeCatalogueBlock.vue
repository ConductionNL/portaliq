<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section class="pq-intake-catalogue" data-testid="intake-catalogue">
		<h2 v-if="heading" class="utrecht-heading-2">
			{{ heading }}
		</h2>

		<p v-if="loading" class="utrecht-paragraph" role="status">
			{{ loadingLabel }}
		</p>

		<p
			v-else-if="failed"
			class="utrecht-paragraph pq-intake-catalogue__error"
			data-testid="intake-catalogue-error"
			role="alert">
			{{ errorLabel }}
		</p>

		<p
			v-else-if="!topics.length"
			class="utrecht-paragraph"
			data-testid="intake-catalogue-empty">
			{{ emptyLabel }}
		</p>

		<template v-else>
			<section
				v-for="topic in topics"
				:key="topic.topic || 'other'"
				class="pq-intake-catalogue__topic"
				data-testid="intake-catalogue-topic">
				<h3 class="utrecht-heading-3">
					{{ topic.topic || otherTopicLabel }}
				</h3>
				<ul class="utrecht-unordered-list">
					<li
						v-for="entry in topic.entries"
						:key="entry.route"
						class="utrecht-unordered-list__item">
						<a
							class="utrecht-link"
							:href="hrefFor(entry)"
							:data-testid="`intake-entry-${entry.route}`"
							@click.prevent="open(entry)">
							{{ entry.title || entry.route }}
						</a>
						<p
							v-if="entry.summary"
							class="utrecht-paragraph pq-intake-catalogue__summary">
							{{ entry.summary }}
						</p>
						<p
							v-if="costLine(entry, locale)"
							class="utrecht-paragraph pq-intake-catalogue__cost"
							data-testid="intake-entry-cost">
							{{ costLine(entry, locale) }}
						</p>
						<ul
							v-if="entryConditions(entry).length"
							class="utrecht-unordered-list pq-intake-catalogue__conditions"
							:aria-label="words.conditions"
							data-testid="intake-entry-conditions">
							<li
								v-for="line in entryConditions(entry)"
								:key="line"
								class="utrecht-unordered-list__item">
								{{ line }}
							</li>
						</ul>
					</li>
				</ul>
			</section>
		</template>
	</section>
</template>

<script>
import { authBaseFrom } from '../lib/authApi.js'
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { fetchCatalogue, formRouteFor } from '../lib/intakeApi.js'
import { addressOfRoute } from '../lib/siteAddress.js'
import { catalogueWords, costLine, entryConditions } from './catalogueCosts.js'

/**
 * The requests a visitor can start, by topic, as the published catalogue
 * lists them today (portal-intake-form-as-an-object, REQ-PIFO-006).
 *
 * The block fetches on every mount and keeps nothing: an entry withdrawn from
 * opencatalogi is gone the next time the page opens, without a portal change.
 * Topics and entries are the catalogue's; which page lists them and which
 * page renders the form are the editor's, through `formPage`.
 */
export default {
	name: 'IntakeCatalogueBlock',

	props: {
		/** The serving portal's slug. Supplied by the host, never authored. */
		portal: {
			type: String,
			default: '',
		},

		/** The route of the page that holds the intake form block. */
		formPage: {
			type: String,
			default: '/aanvragen/formulier',
		},

		/** Shown above the list. */
		heading: {
			type: String,
			default: 'Aanvragen en meldingen',
		},

		/** Shown when the catalogue lists nothing for this portal. */
		emptyLabel: {
			type: String,
			default: 'Er zijn op dit moment geen aanvragen die u hier kunt starten.',
		},

		/** Shown when the catalogue could not be read. */
		errorLabel: {
			type: String,
			default:
				'De lijst met aanvragen kan nu niet worden geladen. Probeer het later opnieuw.',
		},

		/** Shown while the catalogue loads. */
		loadingLabel: {
			type: String,
			default: 'Aanvragen laden…',
		},

		/** The heading for entries that name no topic. */
		otherTopicLabel: {
			type: String,
			default: 'Overig',
		},

		/**
		 * Topics to draw in place of reading the catalogue, shaped as the
		 * catalogue answers (`[{topic, entries}]`). A gallery miniature hands
		 * them in: nothing is read.
		 */
		sampleTopics: {
			type: Array,
			default: null,
		},
	},

	emits: ['navigate'],

	data() {
		return {
			topics: [],
			loading: true,
			failed: false,
			locale:
				typeof document === 'undefined'
					? 'nl'
					: document.documentElement?.lang || 'nl',
		}
	},

	computed: {
		/**
		 * The block's own words in the page language.
		 *
		 * @return {{cost: string, conditions: string}} The words.
		 *
		 * @spec openspec/changes/archive/2026-11-30-catalogue-entry-shows-costs-and-conditions/specs/portal-intake-form/spec.md#requirement-a-catalogue-entry-shows-what-it-costs-and-what-it-asks-of-you-req-csc-001
		 */
		words() {
			return catalogueWords(this.locale)
		},
	},

	/**
	 * Read the catalogue as it stands now; nothing is kept between visits.
	 *
	 * @return {Promise<void>} Resolves when read.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
	 */
	async mounted() {
		if (this.sampleTopics) {
			this.topics = this.sampleTopics
			this.loading = false
			return
		}
		try {
			this.topics = await fetchCatalogue({
				base: authBaseFrom(resolveApiBase()),
				portal: this.portal,
			})
		} catch {
			this.failed = true
		} finally {
			this.loading = false
		}
	},

	methods: {
		costLine,
		entryConditions,

		/**
		 * A real href for an entry, so a new tab and a failed bundle still work.
		 *
		 * @param {object} entry A catalogue entry.
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 * @spec openspec/specs/site-navigation/spec.md#requirement-a-link-to-a-record-or-a-search-result-keeps-the-portal-and-the-route-req-rsl-001
		 */
		hrefFor(entry) {
			return addressOfRoute(
				formRouteFor(this.formPage, entry.route),
				window.location.href,
				runtimeConfig(),
			).toString()
		},

		/**
		 * Start the form behind an entry. The host owns routing, so this emits.
		 *
		 * @param {object} entry A catalogue entry.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 */
		open(entry) {
			this.$emit('navigate', formRouteFor(this.formPage, entry.route))
		},
	},
}
</script>

<style scoped>
.pq-intake-catalogue__topic + .pq-intake-catalogue__topic {
	margin-block-start: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-intake-catalogue__summary,
.pq-intake-catalogue__cost,
.pq-intake-catalogue__conditions {
	margin-block-start: var(--utrecht-space-block-xs, 0.25rem);
}
</style>
