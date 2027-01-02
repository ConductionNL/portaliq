<!--
SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
SPDX-License-Identifier: EUPL-1.2
-->
<template>
	<section class="site-search" :aria-label="heading">
		<form class="site-search__form" role="search" @submit.prevent="submit">
			<label class="utrecht-form-label" :for="inputId">{{ inputLabel }}</label>
			<div class="site-search__row">
				<input
					:id="inputId"
					v-model="draft"
					class="utrecht-textbox"
					type="search"
					name="_search"
					autocomplete="off" />
				<button
					class="utrecht-button utrecht-button--primary-action"
					type="submit">
					{{ submitLabel }}
				</button>
			</div>
		</form>

		<p v-if="loading" class="utrecht-paragraph" role="status">
			{{ loadingLabel }}
		</p>

		<template v-else-if="term !== ''">
			<p
				v-if="failed.length > 0"
				class="utrecht-paragraph site-search__notice"
				role="status">
				{{ partialLabel }}
			</p>

			<div v-if="results.length === 0" class="site-search__empty">
				<h2 class="utrecht-heading-2">
					{{ emptyTitle }}
				</h2>
				<p class="utrecht-paragraph">
					{{ emptyText }}
				</p>
				<a
					class="utrecht-link"
					:href="hrefOf(contactRoute)"
					@click.prevent="go(contactRoute)"
					>{{ contactLabel }}</a
				>
			</div>

			<template v-else>
				<div
					class="site-search__kinds"
					role="group"
					:aria-label="kindFilterLabel">
					<button
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						:aria-pressed="kind === '' ? 'true' : 'false'"
						@click="kind = ''">
						{{ allLabel }} ({{ results.length }})
					</button>
					<button
						v-for="entry in counts"
						:key="entry.kind"
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						:aria-pressed="kind === entry.kind ? 'true' : 'false'"
						@click="kind = entry.kind">
						{{ kindLabel(entry.kind) }} ({{ entry.count }})
					</button>
				</div>

				<ol class="site-search__results">
					<li
						v-for="result in shown"
						:key="result.key"
						class="site-search__result">
						<span class="site-search__kind">{{
							kindLabel(result.kind)
						}}</span>
						<h3 class="utrecht-heading-3 site-search__title">
							<a
								class="utrecht-link"
								:href="hrefOf(linkOf(result))"
								@click.prevent="go(linkOf(result))"
								>{{ result.title }}</a
							>
						</h3>
						<p v-if="result.text" class="utrecht-paragraph">
							{{ result.text }}
						</p>
					</li>
				</ol>
			</template>
		</template>
	</section>
</template>

<script>
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { addressOfRoute } from '../lib/siteAddress.js'
import { contentSearchEndpoint } from '../lib/siteSearch.js'
import {
	filterByKind,
	KIND_LABELS,
	kindCounts,
	mergeResults,
	movedWooSearch,
	sourceUrl,
} from '../lib/siteWideSearch.js'
import { SEARCH_ENDPOINT, SUBJECTS_ENDPOINT } from '../lib/subjects.js'

let instances = 0

/**
 * The site-wide search block (`nlSiteSearch`): one term, the matches of every
 * kind the portal shows, with a kind filter. It reads the portal's own public
 * reads side by side and adds no read of its own, so it lists only what those
 * reads show the visitor.
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
export default {
	name: 'SiteSearchBlock',

	props: {
		/** The portal shown, '' when the host names it. */
		portal: { type: String, default: '' },
		/** Routes under which a content page is a product. */
		productRoutes: { type: Array, default: () => [] },
		/** The route of a subject's own page; the slug is appended. */
		subjectRoute: { type: String, default: '/onderwerp' },
		/** The route of a publication's own page; the id is appended. */
		detailRoute: { type: String, default: '/publicatie' },
		/** The route this block's page lives on, the old Woo search address. */
		searchRoute: { type: String, default: '/zoeken' },
		/** The Woo search page's route. */
		wooRoute: { type: String, default: '/woo-publicaties' },
		/** The contact page offered when nothing is found. */
		contactRoute: { type: String, default: '/contact' },
		/** The subject read; '' leaves subjects out. */
		subjectsEndpoint: { type: String, default: SUBJECTS_ENDPOINT },
		/** The publication read; '' leaves Woo publications out. */
		publicationsEndpoint: { type: String, default: SEARCH_ENDPOINT },
		/** The words each kind is shown with. */
		kindLabels: { type: Object, default: () => ({}) },
		heading: { type: String, default: 'Zoeken op de website' },
		inputLabel: { type: String, default: 'Zoekterm' },
		submitLabel: { type: String, default: 'Zoeken' },
		loadingLabel: { type: String, default: 'Bezig met zoeken…' },
		allLabel: { type: String, default: 'Alles' },
		kindFilterLabel: { type: String, default: 'Soort resultaat' },
		partialLabel: {
			type: String,
			default:
				'Een deel van de website kon nu niet doorzocht worden. Probeer het later opnieuw.',
		},
		emptyTitle: { type: String, default: 'Niets gevonden' },
		emptyText: {
			type: String,
			default:
				'Wij hebben niets gevonden voor uw zoekterm. Probeer een ander woord, of neem contact met ons op.',
		},
		contactLabel: { type: String, default: 'Neem contact met ons op' },
		/** A fixed answer for a picker miniature: no read is made. */
		sampleAnswer: { type: Object, default: null },
	},

	emits: ['navigate'],

	data() {
		instances++
		return {
			inputId: `site-search-${instances}`,
			draft: '',
			term: '',
			kind: '',
			loading: false,
			results: [],
			failed: [],
			sequence: 0,
		}
	},

	computed: {
		/**
		 * The count per kind of the results.
		 *
		 * @return {Array<{kind: string, count: number}>}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-results-can-be-narrowed-by-kind
		 */
		counts() {
			return kindCounts(this.results)
		},

		/**
		 * The results of the kind picked, all of them without one.
		 *
		 * @return {object[]}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-results-can-be-narrowed-by-kind
		 */
		shown() {
			return filterByKind(this.results, this.kind)
		},
	},

	/**
	 * Move an old Woo search link with filters to the Woo search page, else
	 * search for the address's term.
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-woo-search-is-its-own-page
	 */
	mounted() {
		const moved = movedWooSearch({
			route: this.searchRoute,
			search: window.location.search,
			from: this.searchRoute,
			to: this.wooRoute,
		})
		if (moved !== '' && !this.sampleAnswer) {
			this.go(moved)
			return
		}

		const params = new URLSearchParams(window.location.search)
		this.draft = String(params.get('_search') || params.get('q') || '')
		this.run()
	},

	methods: {
		/**
		 * The words a kind is shown with.
		 *
		 * @param {string} kind The kind.
		 * @return {string}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-results-can-be-narrowed-by-kind
		 */
		kindLabel(kind) {
			return this.kindLabels[kind] || KIND_LABELS[kind] || kind
		},

		/**
		 * Where a result opens: a publication keeps the term, so its page can
		 * link back to the Woo search with it.
		 *
		 * @param {object} result A merged result.
		 * @return {string} The in-site route.
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-a-woo-publication-in-the-site-search-opens-its-publication-page
		 */
		linkOf(result) {
			if (result.kind !== 'publication' || this.term === '') {
				return result.href
			}

			return `${result.href}?${new URLSearchParams({ _search: this.term }).toString()}`
		},

		/**
		 * The href of an in-site route, keeping the portal and the language.
		 *
		 * @param {string} route The in-site route.
		 * @return {string}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		hrefOf(route) {
			return addressOfRoute(
				route,
				window.location.href,
				runtimeConfig(),
			).toString()
		},

		/**
		 * Hand a route to the host renderer, which owns routing.
		 *
		 * @param {string} route The in-site route.
		 * @return {void}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		go(route) {
			this.$emit('navigate', route)
		},

		/**
		 * Put the typed term in the address and search for it.
		 *
		 * @return {void}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		submit() {
			const url = new URL(window.location.href)
			url.searchParams.delete('q')
			if (this.draft.trim() === '') {
				url.searchParams.delete('_search')
			} else {
				url.searchParams.set('_search', this.draft.trim())
			}
			window.history.replaceState(window.history.state, '', url.toString())
			this.run()
		},

		/**
		 * Search every source for the typed term and merge the answers.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		async run() {
			this.term = this.draft.trim()
			this.kind = ''
			if (this.sampleAnswer) {
				this.results = mergeResults(this.sampleAnswer, this.$props)
				return
			}
			// A new search, an empty one included, supersedes one in flight.
			const mine = ++this.sequence
			this.loading = this.term !== ''
			const answers =
				this.term === '' ? { byName: {}, failed: [] } : await this.readAll()
			if (mine === this.sequence) {
				this.show(answers)
			}
		},

		/**
		 * Show the answers of the latest search.
		 *
		 * @param {{byName: object, failed: string[]}} answers The answers by source, and the sources that failed.
		 * @return {void}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		show(answers) {
			this.loading = false
			this.failed = answers.failed
			this.results = mergeResults(answers.byName, this.$props)
		},

		/**
		 * Read every source for the term side by side.
		 *
		 * @return {Promise<{byName: object, failed: string[]}>} The answers by source, and the sources that failed.
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		async readAll() {
			const sources = {
				content: contentSearchEndpoint(resolveApiBase(), this.portal),
				subjects: this.subjectsEndpoint,
				publications: this.publicationsEndpoint,
			}
			const urls = Object.entries(sources)
				.map(([name, endpoint]) => [
					name,
					sourceUrl({ endpoint, term: this.term }),
				])
				.filter(([, url]) => url !== '')
			const answers = await Promise.all(urls.map(([, url]) => this.read(url)))
			const byName = Object.fromEntries(
				urls.map(([name], index) => [name, answers[index]]),
			)

			return {
				byName,
				failed: urls
					.filter((entry, index) => answers[index] === undefined)
					.map(([name]) => name),
			}
		},

		/**
		 * One read, undefined when it fails.
		 *
		 * @param {string} url The address.
		 * @return {Promise<object|undefined>}
		 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
		 */
		async read(url) {
			try {
				const response = await fetch(url, {
					headers: { Accept: 'application/json' },
				})
				return response.ok ? await response.json() : undefined
			} catch {
				return undefined
			}
		},
	},
}
</script>

<style scoped>
.site-search__row {
	display: flex;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}

.site-search__kinds {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	margin-block: var(--utrecht-space-block-md, 1rem);
}

.site-search__kinds [aria-pressed='true'] {
	font-weight: bold;
	text-decoration: underline;
}

.site-search__results {
	list-style: none;
	margin: 0;
	padding: 0;
}

.site-search__result {
	border-block-end: 1px solid var(--utrecht-color-grey-80, #ccc);
	padding-block: var(--utrecht-space-block-md, 1rem);
}

.site-search__kind {
	font-size: 0.875em;
	text-transform: uppercase;
}

.site-search__title {
	margin-block: 0.25rem;
}
</style>
