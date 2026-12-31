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
					autocomplete="off">
				<button class="utrecht-button utrecht-button--primary-action" type="submit">
					{{ submitLabel }}
				</button>
			</div>
		</form>

		<p v-if="loading" class="utrecht-paragraph" role="status">
			{{ loadingLabel }}
		</p>

		<template v-else-if="term !== ''">
			<p v-if="failed.length > 0" class="utrecht-paragraph site-search__notice" role="status">
				{{ partialLabel }}
			</p>

			<div v-if="results.length === 0" class="site-search__empty">
				<h2 class="utrecht-heading-2">
					{{ emptyTitle }}
				</h2>
				<p class="utrecht-paragraph">
					{{ emptyText }}
				</p>
				<a class="utrecht-link" :href="hrefOf(contactRoute)" @click.prevent="go(contactRoute)">{{ contactLabel }}</a>
			</div>

			<template v-else>
				<div class="site-search__kinds" role="group" :aria-label="kindFilterLabel">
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
					<li v-for="result in shown" :key="result.key" class="site-search__result">
						<span class="site-search__kind">{{ kindLabel(result.kind) }}</span>
						<h3 class="utrecht-heading-3 site-search__title">
							<a class="utrecht-link" :href="hrefOf(linkOf(result))" @click.prevent="go(linkOf(result))">{{ result.title }}</a>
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
		partialLabel: { type: String, default: 'Een deel van de website kon nu niet doorzocht worden. Probeer het later opnieuw.' },
		emptyTitle: { type: String, default: 'Niets gevonden' },
		emptyText: { type: String, default: 'Wij hebben niets gevonden voor uw zoekterm. Probeer een ander woord, of neem contact met ons op.' },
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
		counts() {
			return kindCounts(this.results)
		},

		shown() {
			return filterByKind(this.results, this.kind)
		},
	},

	mounted() {
		// An old Woo search link with filters moves to the Woo search page.
		const moved = movedWooSearch(this.searchRoute, window.location.search, {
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
		kindLabel(kind) {
			return this.kindLabels[kind] || KIND_LABELS[kind] || kind
		},

		/**
		 * Where a result opens: a publication keeps the term, so its page can
		 * link back to the Woo search with it.
		 *
		 * @param {object} result A merged result.
		 * @return {string} The in-site route.
		 */
		linkOf(result) {
			if (result.kind !== 'publication' || this.term === '') {
				return result.href
			}

			return `${result.href}?${new URLSearchParams({ _search: this.term }).toString()}`
		},

		hrefOf(route) {
			return addressOfRoute(route, window.location.href, runtimeConfig()).toString()
		},

		go(route) {
			this.$emit('navigate', route)
		},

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
		 * Read every source for the term and merge the answers.
		 *
		 * @return {Promise<void>}
		 */
		async run() {
			this.term = this.draft.trim()
			this.kind = ''
			if (this.sampleAnswer) {
				this.results = mergeResults(this.sampleAnswer, this.$props)
				return
			}
			if (this.term === '') {
				// Supersede a read still in flight for the previous term.
				this.sequence++
				this.loading = false
				this.failed = []
				this.results = []
				return
			}

			const mine = ++this.sequence
			this.loading = true
			const sources = {
				content: sourceUrl(contentSearchEndpoint(resolveApiBase(), this.portal), this.term),
				subjects: sourceUrl(this.subjectsEndpoint, this.term),
				publications: sourceUrl(this.publicationsEndpoint, this.term),
			}
			const names = Object.keys(sources).filter((name) => sources[name] !== '')
			const answers = await Promise.all(names.map((name) => this.read(sources[name])))
			if (mine !== this.sequence) {
				return
			}

			const byName = {}
			this.failed = []
			names.forEach((name, index) => {
				if (answers[index] === undefined) {
					this.failed.push(name)
				}
				byName[name] = answers[index]
			})
			this.results = mergeResults(byName, this.$props)
			this.loading = false
		},

		/**
		 * One read, undefined when it fails.
		 *
		 * @param {string} url The address.
		 * @return {Promise<object|undefined>}
		 */
		async read(url) {
			try {
				const response = await fetch(url, { headers: { Accept: 'application/json' } })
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
