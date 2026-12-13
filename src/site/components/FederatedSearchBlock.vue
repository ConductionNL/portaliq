<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="pq-search"
		:class="{ 'pq-search--plain': variant === 'plain' }"
		data-testid="federated-search">
		<!--
			OPTIONAL, and empty by default.

			The host renderer already prints the PAGE's title above this block,
			and a block that always emits its own heading produced two `h2`s
			saying almost the same thing — "Zoeken" then "Zoeken in
			publicaties". For a screen-reader user that is two section headings
			where the page has one section.

			An author who places this block among others on a grid passes a
			`title` and gets one; a page that exists to BE the search does not.
		-->
		<h2 v-if="title" class="utrecht-heading-2">{{ title }}</h2>

		<!--
			THE BOX IS THE SHARED ONE, and deliberately not a second
			implementation of it.

			`CnSiteSearch` already carries the class names captured from the
			running NL Design System reference — `ac-search-box`,
			`utrecht-textbox--html-input`, `utrecht-button--primary-action` —
			and the note in that file records what happens without the last of
			them: the submit renders as the SUBTLE variant, transparent instead
			of a filled button. Re-typing that markup here would be a second
			place for it to drift out of step with the reference.

			It emits `search` and fetches nothing, which is the whole seam: the
			library owns what the control looks like, this block owns where the
			query goes.

			`labelVisible` because on a public portal the prompt is the only
			instruction a visitor gets.
		-->
		<div class="pq-search__box" @input="onTyping" @keydown="onSuggestKey">
			<CnSiteSearch
				:label="inputLabel"
				:placeholder="placeholder"
				:submitLabel="submitLabel"
				:value="query"
				inputId="pq-federated-search"
				:labelVisible="true"
				data-testid="federated-search-form"
				@search="onSearch" />
			<!-- Suggestions while typing (search-suggestions-while-typing). The
		     shared search control owns the input, so the combobox attributes
		     are put on it from `suggestState` (see syncCombobox). -->
			<SearchSuggestions
				ref="suggestions"
				:query="typed"
				:endpoint="endpoint"
				@state="onSuggestState"
				@choose="openSuggestion" />
		</div>

		<!--
			ONE LIVE REGION FOR THE RESULT COUNT, and it is `polite`.

			Without it a sighted visitor sees the list change and a screen-reader
			visitor hears nothing at all: the submit moves no focus, so there is
			no announcement to attach to. `aria-live` on a node that is always
			present (rather than one that appears with the results) is what makes
			the update announce — a region inserted at the same moment as its
			text is frequently missed.
		-->
		<p
			class="utrecht-paragraph pq-search__status"
			aria-live="polite"
			data-testid="federated-search-status">
			{{ status }}
			<!--
				"Bedoelde u: …?" (search-sort-by-relevance REQ-SSR-005). Inside
				the live region, so it is announced with the count. Offered only
				when the server checked that the corrected search finds results.
			-->
			<a
				v-if="spellingSuggestion !== '' && loading === false"
				:href="suggestionHref"
				class="utrecht-link"
				data-testid="federated-search-did-you-mean"
				@click.prevent="onSearch(spellingSuggestion)"
				>{{ suggestionLabel }}</a
			>
		</p>

		<!--
			"Bewaar deze zoekopdracht" (woo-journey-entry-points, REQ-WJE-003).
			Loaded only for a signed-in resident; it shows itself only when the
			resident's manifest offers the action.
		-->
		<SaveSearch v-if="signedIn" :query="savedQuery" />

		<!--
			THE FACET COLUMN IS ONLY RESERVED WHEN THERE IS ONE.

			A fixed `180px 3fr` grid puts the results into the FIRST track when
			the facet `<aside>` does not render — measured: one child, columns
			`180px 514px`, results 180px wide with 514px of empty space beside
			them. Every result then wrapped into a narrow ribbon.

			Facets are absent whenever the API returns no buckets, which today
			includes every federated search, so this was the DEFAULT state and
			not an edge case.
		-->
		<div
			class="pq-search__layout"
			:class="{ 'pq-search__layout--faceted': hasFilters }">
			<!--
				FACETS ARE RENDERED ONLY WHEN THE API RETURNED BUCKETS.

				An empty facet column that is always present reads as "no filters
				match", which is a different claim from "this deployment does not
				facet".
			-->
			<div class="pq-search__results">
				<ul
					v-if="lockedChips.length > 0"
					class="pq-search__locked"
					data-testid="federated-search-locked">
					<li
						v-for="chip in lockedChips"
						:key="chip.key"
						class="pq-search__locked-chip"
						data-testid="federated-search-locked-chip">
						{{ chip.label }}
					</li>
				</ul>
				<p
					v-if="error"
					class="utrecht-alert utrecht-alert--error"
					role="alert"
					data-testid="federated-search-error">
					{{ errorLabel }}
				</p>

				<!--
					THE COUNT AND THE SORT SIT TOGETHER ABOVE THE LIST, as on
					the reference: an `h2` reading "N resultaten" on the left
					and the sort control on the right.

					The heading is not decoration. It is the only place the
					result count is a HEADING rather than a sentence, which is
					what lets a screen-reader user jump to the results with
					their heading navigation instead of tabbing past the form.
				-->
				<div v-if="!error" class="pq-search__results-header">
					<h2
						class="utrecht-heading-2 pq-search__count"
						data-testid="federated-search-count">
						{{ countLabel }}
					</h2>

					<div v-if="total > 0 && !hideSort" class="pq-search__sort">
						<label
							class="utrecht-form-label"
							for="pq-federated-search-sort">
							{{ sortLabel }}
						</label>
						<select
							id="pq-federated-search-sort"
							class="utrecht-select"
							:value="sort"
							data-testid="federated-search-sort"
							@change="onSort($event.target.value)">
							<!--
								"Beste match" only with a term, and only while
								the backend proves it ranks: an unranked answer
								removes it (search-sort-by-relevance D2).
							-->
							<option
								v-for="option in sortOptions"
								:key="option.value"
								:value="option.value">
								{{ option.label }}
							</option>
						</select>
					</div>
				</div>

				<ol
					v-if="!error"
					class="pq-search__list"
					data-testid="federated-search-results">
					<!--
						THE REFERENCE'S OWN CARD MARKUP, class names included.

						`nlds-app.css` here is the same stylesheet opencatalogi.nl
						serves, so emitting the structure it styles makes the card
						match BY CONSTRUCTION instead of by me re-deriving padding,
						radius and gaps from screenshots and getting them close.

						Re-derivation is what the first attempt did, and it produced a
						borderless card with 16px spacing against the reference's white
						8px-radius card with a 24px inner and a 12px column gap.
					-->
					<li
						v-for="(result, resultIndex) in results"
						:key="result.key"
						class="ac-card ac-card--search-result ac-card--padding-md pq-search__result"
						data-testid="federated-search-result">
						<div class="ac-card__content">
							<!--
								THE TITLE IS TEXT, NOT A LINK, following the reference:
								measured there as a `<span>` at rgb(0, 0, 0) weight 400,
								no underline, with the arrow below as the only link.
								Rendering the title as a link too gave a green underlined
								heading matching nothing — and a link styled exactly like
								body text has no affordance anyway.
							-->
							<h3 class="utrecht-heading-3 pq-search__result-title">
								<span>{{ result.title }}</span>
							</h3>

							<p v-if="result.summary" class="utrecht-paragraph">
								{{ result.summary }}
							</p>

							<!--
								THE METADATA ROW: small bold items separated by a dot,
								and the arrow pushed to the right.

								THE SOURCE IS ONE OF THOSE ITEMS, and it is the only place
								federation is visible to a visitor. A federated list that
								does not say where a row came from is indistinguishable
								from a local one.
							-->
							<div
								class="ac-flex ac-flex--justify-content-between meta">
								<div
									class="ac-flex ac-flex--spacing-sm ac-flex--align-items-center">
									<template
										v-for="(item, index) in metaItems(result)"
										:key="item.key">
										<!-- The reference separates items with an 8px
										     circle, decorative and hidden from assistive
										     tech. -->
										<svg
											v-if="index > 0"
											width="8"
											height="9"
											viewBox="0 0 8 9"
											fill="none"
											aria-hidden="true">
											<circle
												cx="4"
												cy="4.5"
												r="4"
												fill="#B9E4FC" />
										</svg>
										<p
											class="utrecht-paragraph utrecht-paragraph--small pq-search__meta-item"
											:data-testid="item.testid">
											<small class="utrecht-paragraph__small">
												<span
													v-if="item.prefix"
													class="sr-only"
													>{{ item.prefix }}: </span
												>{{ item.text }}
											</small>
										</p>
									</template>
								</div>

								<!--
									AN ARROW, with the words for assistive tech only —
									exactly the reference's shape. The accessible name
									names the publication, so a screen-reader user listing
									links hears eleven distinct ones rather than eleven
									"Lees meer".
								-->
								<!-- How well it matched, for assistive technology
								     only: the order is what a sighted visitor
								     reads (search-sort-by-relevance D4). -->
								<span
									v-if="matchWords(result)"
									:id="`pq-search-match-${resultIndex}`"
									class="sr-only"
									data-testid="federated-search-match"
									>{{ matchWords(result) }}</span
								>
								<a
									class="utrecht-link utrecht-link--html-a pq-search__more"
									:href="detailHref(result)"
									:aria-describedby="
										matchWords(result)
											? `pq-search-match-${resultIndex}`
											: undefined
									"
									data-testid="federated-search-result-link"
									@click.prevent="openDetail(result)">
									<span class="sr-only"
										>{{ moreLabel }} over
										{{ result.title }}</span
									>
									<svg
										width="16"
										height="14"
										viewBox="0 0 16 14"
										fill="none"
										aria-hidden="true">
										<path
											fill="currentColor"
											fill-rule="evenodd"
											clip-rule="evenodd"
											d="M8.29289 0.292893C8.68342 -0.0976311 9.31658 -0.0976311 9.70711 0.292893L15.7071 6.29289C16.0976 6.68342 16.0976 7.31658 15.7071 7.70711L9.70711 13.7071C9.31658 14.0976 8.68342 14.0976 8.29289 13.7071C7.90237 13.3166 7.90237 12.6834 8.29289 12.2929L12.5858 8H1C0.447715 8 0 7.55228 0 7C0 6.44772 0.447715 6 1 6H12.5858L8.29289 1.70711C7.90237 1.31658 7.90237 0.683417 8.29289 0.292893Z" />
									</svg>
								</a>
							</div>
						</div>
					</li>
				</ol>

				<!-- NOTHING FOUND (board SearchNoResults): what to try next,
				     with a way out of the filters when any are on. -->
				<div
					v-if="nothingFound"
					class="pq-search__empty"
					data-testid="federated-search-empty">
					<h3 class="utrecht-heading-3">{{ emptyTitle }}</h3>
					<p class="utrecht-paragraph">{{ emptyText }}</p>
					<ul class="utrecht-unordered-list pq-search__empty-tips">
						<li class="utrecht-unordered-list__item">
							{{ emptySpelling }}
						</li>
						<li
							v-if="fewerWordsTip"
							class="utrecht-unordered-list__item">
							{{ fewerWordsTip }}
						</li>
						<li v-if="filtersOn" class="utrecht-unordered-list__item">
							{{ emptyFewerFilters }}
						</li>
					</ul>
					<div
						v-if="filtersOn || emptyActionHref"
						class="pq-search__empty-actions">
						<button
							v-if="filtersOn"
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							data-testid="federated-search-clear-filters"
							@click="clearFilters">
							{{ clearFiltersLabel }}
						</button>
						<a
							v-if="emptyActionHref && emptyActionLabel"
							class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
							:href="emptyActionAddress"
							data-testid="federated-search-empty-action">
							{{ emptyActionLabel }}
						</a>
					</div>
					<p
						v-if="emptyActionNote"
						class="utrecht-paragraph pq-search__empty-note">
						{{ emptyActionNote }}
					</p>
				</div>

				<!--
					PAGINATION IS A NAV OF LINKS, not buttons.

					The reference uses buttons; these are anchors carrying the
					full query. That is a deliberate, invisible divergence: it
					renders identically and additionally survives middle-click,
					"open in new tab" and a failed bundle — a paginated public
					register is exactly the kind of page people deep-link into.

					`1 2 3 4 5 … 36` including the gap marker, matching the
					reference measured at page 1 of 36.
				-->
				<nav
					v-if="pages > 1"
					class="utrecht-pagination pq-search__pagination"
					:aria-label="paginationLabel"
					data-testid="federated-search-pagination">
					<ul class="pq-search__page-list">
						<li
							v-for="(entry, index) in paginationRow"
							:key="`${entry}-${index}`">
							<span
								v-if="entry === 'gap'"
								class="pq-search__page-gap"
								aria-hidden="true">
								…
							</span>
							<a
								v-else
								class="utrecht-pagination__page-link"
								:class="{
									'utrecht-pagination__page-link--current':
										entry === page,
								}"
								:href="hrefForPage(entry)"
								:aria-current="entry === page ? 'page' : undefined"
								:aria-label="
									entry === page
										? `Pagina ${entry}`
										: `Ga naar pagina ${entry}`
								"
								:data-testid="`federated-search-page-${entry}`"
								@click.prevent="goToPage(entry)">
								{{ entry }}
							</a>
						</li>

						<li v-if="page < pages">
							<a
								class="utrecht-pagination__relative-link utrecht-pagination__relative-link--next"
								:href="hrefForPage(page + 1)"
								aria-label="Volgende pagina"
								data-testid="federated-search-page-next"
								@click.prevent="goToPage(page + 1)">
								›
							</a>
						</li>
					</ul>
				</nav>
			</div>

			<!--
				FILTERS COME AFTER THE RESULTS IN THE DOM and before them on
				screen, which is the reference's own arrangement: grid places
				the column, source order decides what a screen reader reaches
				first — and that is the results, which is what the visitor
				asked for.

				Rendered only when the API returned buckets. An empty filter
				column that is always present reads as "no filters match",
				which is a different claim from "this deployment does not
				facet".
			-->
			<aside
				v-if="hasFilters"
				class="pq-search__facets"
				data-testid="federated-search-facets">
				<h2 class="utrecht-heading-2">{{ facetLabel }}</h2>
				<!--
					ONE GROUP PER FIELD THAT RETURNED BUCKETS (woo-search-and-detail
					D1). A fieldset with a legend, so a screen reader hears which
					filter a checkbox belongs to: two lists of bare checkboxes read
					as one list of unrelated words.
				-->
				<fieldset
					v-for="group in facetGroups"
					:key="group.field"
					class="pq-search__facet-group"
					:data-testid="`federated-search-facet-group-${group.field}`">
					<legend class="utrecht-form-label">{{ group.label }}</legend>
					<ul class="pq-search__facet-list">
						<li v-for="bucket in group.buckets" :key="bucket.value">
							<label
								class="utrecht-form-label utrecht-form-label--checkbox">
								<input
									type="checkbox"
									class="utrecht-checkbox"
									:value="bucket.value"
									:checked="isSelected(group.field, bucket.value)"
									:data-testid="`federated-search-facet-${bucket.value}`"
									@change="
										toggleFacet(bucket.value, group.field)
									" />
								<span
									>{{ bucket.label }}
									<span class="pq-search__facet-count"
										>({{ bucket.count }})</span
									></span
								>
							</label>
						</li>
					</ul>
				</fieldset>

				<!-- The period (D2): two dates, sent as a range. -->
				<fieldset
					v-if="!hidePeriod"
					class="pq-search__facet-group"
					data-testid="federated-search-period">
					<legend class="utrecht-form-label">{{ periodLabel }}</legend>
					<label class="utrecht-form-label" for="pq-federated-search-from">
						{{ periodFromLabel }}
					</label>
					<input
						id="pq-federated-search-from"
						type="date"
						class="utrecht-textbox"
						:value="periodFrom"
						data-testid="federated-search-period-from"
						@change="setPeriod('periodFrom', $event.target.value)" />
					<label class="utrecht-form-label" for="pq-federated-search-to">
						{{ periodToLabel }}
					</label>
					<input
						id="pq-federated-search-to"
						type="date"
						class="utrecht-textbox"
						:value="periodTo"
						data-testid="federated-search-period-to"
						@change="setPeriod('periodTo', $event.target.value)" />
				</fieldset>
			</aside>
		</div>
	</section>
</template>

<script>
import { CnSiteSearch } from '@conduction/nextcloud-vue/public'
/**
 * Public, federated publication search.
 *
 * WHERE THE RESULTS COME FROM, AND WHY NOT FROM HERE
 * -------------------------------------------------
 * This block queries OpenCatalogi's `/api/federation/publications`, which is
 * `@PublicPage` and returns local AND federated rows in one envelope. Portaliq
 * runs NO search of its own and applies NO visibility rule of its own:
 * OpenCatalogi calls OpenRegister with `_rbac: true`, so what an anonymous
 * visitor may see is decided once, by the schema's authorization block, in the
 * app that owns the data.
 *
 * That is also why this block does not go through OpenRegister's object search
 * directly. Doing so would put a second visibility decision in a second app,
 * and the two would drift silently and in the unsafe direction.
 *
 * NO `@nextcloud/*` IMPORTS. This component mounts at a public origin with no
 * Nextcloud session; `fetch` is used directly rather than `@nextcloud/axios`,
 * which would attach a CSRF token that does not exist here.
 *
 * WHAT IS DELIBERATELY NOT OFFERED
 * --------------------------------
 * A filter on the source directory. Every row carries `@self.directory` and
 * the API will happily accept `@self[directory]=opencatalogi.nl` — and answer
 * `total: 0`, on a corpus where all 711 rows have that field set. Measured on
 * 2026-08-20. A control that silently empties the page is worse than no
 * control, so the directory is shown per result and cannot be filtered on
 * until the API supports it.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */
import { defineAsyncComponent } from 'vue'
import SearchSuggestions from './SearchSuggestions.vue'
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { labelBuckets, pageLocale } from '../lib/facetLabels.js'
import {
	asksForSuggestion,
	buildRequestUrl,
	fetchSuggestion,
	lockedFiltersOf,
	matchDescription,
	pageWindow,
	paginationItems,
	readSearchState,
	RELEVANCE_SORT,
	relevanceApplied,
	searchQuery,
	sortForNewSearch,
	sortOptionsFor,
	suggestionText,
	suggestUrl,
	toBuckets,
	toResult,
	withAddressFields,
	withKindField,
	withoutLocked,
	writeSearchState,
} from '../lib/federatedSearch.js'
import { suggestionRoute } from '../lib/searchSuggestions.js'
import { addressOfRoute } from '../lib/siteAddress.js'

/** The test id of each chip under a search result. */
const META_TESTIDS = Object.freeze({
	date: 'federated-search-date',
	type: 'federated-search-type',
	count: 'federated-search-publication-count',
	publication: 'federated-search-publication',
	source: 'federated-search-source',
	file: 'federated-search-matched-file',
})

/**
 * Whether a result has a detail page on this portal to link to.
 *
 * @param {object} result A view-model row.
 * @return {boolean} True for a content page, a row with an id, or a subject.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */
function hasDetailPage(result) {
	return Boolean(
		result.route || result.id || (result.kind === 'subject' && result.slug),
	)
}

/**
 * One chip under a search result, or null when it has no text.
 *
 * @param {{key: string, text: string, prefix?: string}} chip The chip.
 * @return {{key: string, text: string, prefix: string, testid: string}|null} The item.
 */
function metaChip(chip) {
	if (!chip.text) {
		return null
	}
	return {
		key: chip.key,
		text: chip.text,
		prefix: chip.prefix || '',
		testid: META_TESTIDS[chip.key],
	}
}

// The button links' classes need their stylesheet, or the browser draws its own blue link.
import '@utrecht/button-link-css/dist/index.css'
// The pagination is Utrecht's (site-nlds-widget-palette T8b): its stylesheet carries the token hooks.
import '@utrecht/pagination-css/dist/index.css'

export default {
	name: 'FederatedSearchBlock',

	components: {
		CnSiteSearch,
		SearchSuggestions,
		SaveSearch: defineAsyncComponent(() => import('./SaveSearch.vue')),
	},

	props: {
		/**
		 * Heading above the search form.
		 *
		 * Empty by default so the block does not duplicate the page title the
		 * host renderer already prints. See the template.
		 */
		title: {
			type: String,
			default: '',
		},

		/** Visible label on the search input. */
		inputLabel: {
			type: String,
			default: 'Zoek in publicaties',
		},

		/** Placeholder text inside the search input. */
		placeholder: {
			type: String,
			default: 'Zoekterm',
		},

		/** Label on the submit button. */
		submitLabel: {
			type: String,
			default: 'Zoeken',
		},

		/**
		 * `reference` (the opencatalogi.nl card look) or `plain`: the form on
		 * the page with input and button joined, the filters in a column on
		 * the left whether or not the API returned buckets, bordered result
		 * cards (site-matches-the-zuiddrecht-boards, board Zoeken).
		 */
		variant: {
			type: String,
			default: 'reference',
		},

		/** Heading above the facet column. */
		facetLabel: {
			type: String,
			default: 'Filters',
		},

		/** Label beside the sort control. */
		sortLabel: {
			type: String,
			default: 'Sorteren',
		},

		/** Text of the per-result link through to the detail page. */
		moreLabel: {
			type: String,
			default: 'Lees meer',
		},

		/**
		 * A type name for every row, when the corpus has exactly one type.
		 *
		 * The API returns `@self.schema` as a numeric id and no title, so the
		 * component cannot derive "Publicatie" or "Publiccode" for itself. A
		 * page whose catalogue holds one kind of thing can say so here; a
		 * mixed catalogue leaves it empty and the chip is omitted rather than
		 * mislabelling half the rows.
		 */
		typeLabel: {
			type: String,
			default: '',
		},

		/**
		 * In-site route of the publication detail page.
		 *
		 * The id is appended. Kept a prop because the route is the portal's
		 * own content structure, not something this block gets to decide.
		 */
		detailRoute: {
			type: String,
			default: '/publicatie',
		},

		/**
		 * Whether a search also reads the text inside public documents. The
		 * host sets it from the portal's `searchInsideDocuments`, after the
		 * authored props.
		 */
		/**
		 * Names the host knows for facet values, by field: the portal's own
		 * organisation by its id (woo-search-names-the-organisation). Set by
		 * the host after the authored props.
		 */
		facetNames: {
			type: Object,
			default: () => ({}),
		},

		searchInsideDocuments: {
			type: Boolean,
			default: true,
		},

		/** The route of a document's own page; the id is appended. */
		documentRoute: {
			type: String,
			default: '/document',
		},

		/**
		 * Words before the attached file a result was found in (a page of
		 * the portal's content search found through its file's text).
		 */
		matchedFileLabel: { type: String, default: 'Gevonden in' },

		/** Words before the publication a document result belongs to. */
		partOfLabel: {
			type: String,
			default: 'Onderdeel van',
		},

		/** Screen-reader prefix for a result's source directory. */
		sourceLabel: {
			type: String,
			default: 'Bron',
		},

		/** Accessible name for the pagination landmark. */
		paginationLabel: {
			type: String,
			default: 'Paginering',
		},

		/** Message shown when the search backend cannot be reached. */
		errorLabel: {
			type: String,
			default: 'De zoekresultaten konden niet worden geladen.',
		},

		/** The heading when a search finds nothing. */
		emptyTitle: { type: String, default: 'Niets gevonden' },
		/** The line under it. */
		emptyText: {
			type: String,
			default: 'Probeer een ander woord of minder filters.',
		},

		/** The first tip. */
		emptySpelling: { type: String, default: 'Controleer de spelling.' },
		/** The tip for a term of several words; `{word}` is its last word. */
		emptyFewerWords: {
			type: String,
			default: 'Gebruik minder woorden, bijvoorbeeld alleen "{word}".',
		},

		/** The tip while a filter is on. */
		emptyFewerFilters: {
			type: String,
			default: 'Haal een of meer filters weg.',
		},

		/** The button that takes every filter off. */
		clearFiltersLabel: { type: String, default: 'Alle filters weghalen' },
		/** A way on the portal offers when nothing is found, with its address. */
		emptyActionLabel: { type: String, default: '' },
		emptyActionHref: { type: String, default: '' },
		/** The line under that way on. */
		emptyActionNote: { type: String, default: '' },

		/**
		 * The endpoint to search.
		 *
		 * Relative by default, so a portal served from the same Nextcloud finds
		 * OpenCatalogi without configuration, and an operator can point it at
		 * another instance without a code change.
		 */
		endpoint: {
			type: String,
			default: '/index.php/apps/opencatalogi/api/federation/publications',
		},

		/** Results per page. */
		pageSize: {
			type: Number,
			default: 10,
		},

		/**
		 * The object field to facet on.
		 *
		 * `themes` is what OpenCatalogi's `publication` schema DECLARES, and a
		 * declared property is the only kind that can be faceted: an
		 * undeclared field is stored, returned on the object, and invisible to
		 * search — so faceting on one yields zero buckets and the column
		 * silently does not render.
		 *
		 * That is not hypothetical. Seeding `categories` onto publications
		 * produced rows that showed their categories in the API response and
		 * still faceted to nothing, because `categories` belongs to the
		 * publiccode/software schema and not to this one. A catalogue serving
		 * that corpus should pass `facetField: "categories"`.
		 */
		facetField: {
			type: String,
			default: '',
		},

		/**
		 * The fields to facet on, one filter group each (woo-search-and-detail
		 * D1). A placement that still sets `facetField` gets that one field.
		 *
		 * `organization` is spelled the way opencatalogi's `publication`
		 * schema spells it; the saved-search query calls it `organisation`.
		 */
		facetFields: {
			type: Array,
			default: () => ['wooCategory', 'organization'],
		},

		/**
		 * Leave the "Soort" filter (publication, document or subject) out. It
		 * shows only when the endpoint counts the kinds, so this is for a
		 * catalogue that has one kind and says so.
		 */
		hideKind: {
			type: Boolean,
			default: false,
		},

		/**
		 * Filters that are always sent and shown as fixed chips, for example
		 * `{themes: '<subject id>'}` on a subject's own page. The field is not
		 * offered as a facet and is not written to the address.
		 */
		lockedFilters: {
			type: Object,
			default: () => ({}),
		},

		/** The words on the fixed chips, by `field:value` or by field. */
		lockedLabels: {
			type: Object,
			default: () => ({}),
		},

		/** The route of a subject's own page; the slug is appended. */
		subjectRoute: {
			type: String,
			default: '/onderwerp',
		},

		/** The words after the number of publications a subject holds. */
		publicationsLabel: {
			type: String,
			default: 'publicaties',
		},

		/** A heading per facet field; a field without one shows its name. */
		facetLabels: {
			type: Object,
			default: () => ({
				resultType: 'Soort',
				wooCategory: 'Informatiecategorie',
				organization: 'Organisatie',
				themes: 'Thema',
			}),
		},

		/** Leave the period filter (D2) out, for a corpus without dates. */
		hidePeriod: {
			type: Boolean,
			default: false,
		},

		/**
		 * Leave the order choice out, for an endpoint that answers in one
		 * order only (the portal's content search ranks by match and takes
		 * no `_order`). Every search then asks the default order, without
		 * first trying a relevance order the endpoint cannot prove.
		 */
		hideSort: {
			type: Boolean,
			default: false,
		},

		/**
		 * The date field the period filters on. `publicationDate`, because
		 * every publication has it; `period` is newer and optional.
		 */
		periodField: {
			type: String,
			default: 'publicationDate',
		},

		/** Legend of the period filter. */
		periodLabel: {
			type: String,
			default: 'Periode',
		},

		/** Label of the from date. */
		periodFromLabel: {
			type: String,
			default: 'Van',
		},

		/** Label of the to date. */
		periodToLabel: {
			type: String,
			default: 'Tot',
		},

		/**
		 * Whether the page shell holds a portal session. Set by the host
		 * after the authored props, never by page configuration.
		 */
		signedIn: {
			type: Boolean,
			default: false,
		},

		/** The catalog this block searches, carried into a saved search. */
		catalog: {
			type: String,
			default: '',
		},

		/**
		 * An answer to draw in place of a search, shaped as the federation
		 * endpoint answers (`{results, total, pages}`). A gallery miniature
		 * hands one in: nothing is read, reported or written to the address.
		 */
		sampleAnswer: {
			type: Object,
			default: null,
		},
	},

	emits: ['navigate'],

	data() {
		return {
			// What is typed right now, for the suggestions only; `query` stays what
			// was searched.
			typed: '',
			// What was actually searched for, as opposed to what is currently
			// typed. `CnSiteSearch` keeps the typed term to itself and hands it
			// over on submit, so the list never thrashes per keystroke and the
			// URL only ever reflects a real, shareable search.
			query: '',
			page: 1,
			// `field:DIRECTION`, matching what `buildRequestUrl` expects.
			// Empty means "no _order at all", which is the backend's own
			// default rather than a fifth ordering invented here.
			sort: '',
			// Set once an answer to a relevance order came back unranked:
			// the option goes for the rest of the visit (REQ-SSR-002).
			relevanceUnavailable: this.hideSort === true,
			relevanceNotice: '',
			// The checked correction for a search that found little
			// (REQ-SSR-005); '' when there is none.
			spellingSuggestion: '',
			facets: {},
			periodFrom: '',
			periodTo: '',
			results: [],
			facetGroups: [],
			total: 0,
			// The last term reported to the traffic client, so paging the
			// same search is not a second search.
			reported: '',
			pages: 1,
			loading: false,
			error: false,
			// Monotonic request id. A slow first request that resolves AFTER a
			// fast second one would otherwise overwrite newer results with
			// older ones — a race that shows up as "the page ignored my
			// search" and is invisible on a fast connection.
			sequence: 0,
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether a finished search found nothing.
		 * @spec openspec/specs/portaliq-cms/spec.md
		 */
		nothingFound() {
			return (
				!this.loading && !this.error && this.sequence > 0 && this.total === 0
			)
		},

		/**
		 * @return {boolean} Whether a filter or a period is on.
		 * @spec openspec/specs/portaliq-cms/spec.md
		 */
		filtersOn() {
			return (
				Object.values(this.facets).some(
					(values) => Array.isArray(values) && values.length > 0,
				)
				|| this.periodFrom !== ''
				|| this.periodTo !== ''
			)
		},

		/**
		 * @return {string} The way on's href: a site route in this host's own
		 *   addressing, anything else as it is.
		 * @spec openspec/specs/portaliq-cms/spec.md
		 */
		emptyActionAddress() {
			const href = this.emptyActionHref
			if (
				!href.startsWith('/')
				|| href.startsWith('//')
				|| typeof window === 'undefined'
			) {
				return href
			}
			return addressOfRoute(
				href,
				window.location.href,
				runtimeConfig(),
			).toString()
		},

		/**
		 * @return {string} The fewer-words tip with the term's last word, or ''
		 *   for a term of one word.
		 * @spec openspec/specs/portaliq-cms/spec.md
		 */
		fewerWordsTip() {
			const words = String(this.query || '')
				.trim()
				.split(/\s+/)
				.filter(Boolean)
			return words.length > 1
				? this.emptyFewerWords.replace('{word}', words[words.length - 1])
				: ''
		},

		/**
		 * The facet fields in effect: the old single field when a placement
		 * sets it, else the list.
		 *
		 * @return {Array<string>} Field names.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-information-category-and-organisation-req-wsd-001
		 */
		fields() {
			const placed = this.facetField ? [this.facetField] : this.facetFields
			const own = withAddressFields(
				placed,
				typeof window === 'undefined' ? '' : window.location.search,
			)
			return withoutLocked(withKindField(own, this.hideKind), this.locked)
		},

		/**
		 * The locked filters in effect, field to values.
		 *
		 * @return {Record<string, Array<string>>} The locks.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md
		 */
		locked() {
			return lockedFiltersOf({ lockedFilters: this.lockedFilters })
		},

		/**
		 * One fixed chip per locked value.
		 *
		 * @return {Array<{key: string, label: string}>} The chips.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md
		 */
		lockedChips() {
			return Object.entries(this.locked).flatMap(([field, values]) =>
				values.map((value) => ({
					key: `${field}:${value}`,
					label:
						this.lockedLabels[`${field}:${value}`]
						|| this.lockedLabels[field]
						|| value,
				})),
			)
		},

		/**
		 * Whether the filter column has anything to show.
		 *
		 * @return {boolean} True with facet buckets or the period filter.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-a-publication-period-req-wsd-002
		 */
		hasFilters() {
			return this.facetGroups.length > 0 || this.hidePeriod === false
		},

		/**
		 * The current search as the saved-search query of contract C2.
		 *
		 * @return {object} The query object.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-block-must-describe-its-search-as-the-saved-search-query-req-wsd-004
		 */
		savedQuery() {
			return searchQuery(this.$data, this.catalog)
		},

		/**
		 * The line announced to assistive tech and read by everyone else.
		 *
		 * @return {string} The status line.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		status() {
			if (this.loading === true) {
				return 'Bezig met zoeken…'
			}

			if (this.error === true) {
				return this.errorLabel
			}

			if (this.relevanceNotice !== '') {
				return `${this.relevanceNotice} ${this.countSentence}`
			}

			return this.countSentence
		},

		/**
		 * @return {string} "Bedoelde u: {suggestion}?", or '' without one.
		 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
		 */
		suggestionLabel() {
			return suggestionText(this.spellingSuggestion)
		},

		/**
		 * The address of the corrected search, for a visitor who opens it in
		 * a new tab.
		 *
		 * @return {string}
		 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
		 */
		suggestionHref() {
			const url = new URL(window.location.href)
			writeSearchState(
				url,
				{ query: this.spellingSuggestion, page: 1, sort: this.sort },
				[],
			)
			return url.pathname + url.search
		},

		/**
		 * @return {(result: object) => string} The visually hidden match words of a result, '' without a score.
		 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t03
		 */
		matchWords() {
			return (result) => matchDescription(result.relevance ?? null)
		},

		/**
		 * The loaded-results sentence of the live region.
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		countSentence() {
			if (this.total === 0) {
				return 'Zoekresultaten geladen. Geen resultaten gevonden.'
			}

			// Dutch has no "1 resultaten". The singular is worth the branch
			// because this string is read out by a screen reader on every
			// search, and a portal that cannot count to one in its own
			// language is the first thing a citizen notices about it.
			//
			// "Zoekresultaten", with the `ta`. The reference announces
			// "Zoekresulten"; a typo is not a pixel and is not worth matching.
			if (this.total === 1) {
				return 'Zoekresultaten geladen. 1 resultaat gevonden.'
			}

			return `Zoekresultaten geladen. ${this.total} resultaten gevonden.`
		},

		/**
		 * The page numbers to offer.
		 *
		 * Windowed around the current page: 356 pages of links is not a
		 * navigation aid, it is a wall.
		 *
		 * @return {Array<number>} Page numbers.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		pageWindow() {
			return pageWindow(this.page, this.pages)
		},

		/**
		 * Page numbers plus gap markers, as the reference renders them.
		 *
		 * @return {Array<number|string>} The pagination row.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		paginationRow() {
			return paginationItems(this.page, this.pages)
		},

		/**
		 * The result-count heading.
		 *
		 * @return {string} e.g. "11 resultaten".
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		countLabel() {
			if (this.total === 1) {
				return '1 resultaat'
			}

			return `${this.total} resultaten`
		},

		/**
		 * The orderings this API actually implements.
		 *
		 * Each was checked against the live endpoint on 2026-08-20 and returns
		 * a different first row. "Beste match" joins them with a term.
		 *
		 * @return {Array<object>} `{value, label}` options.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t01
		 */
		sortOptions() {
			return sortOptionsFor(this.query, this.relevanceUnavailable)
		},
	},

	/**
	 * Adopt the search state the URL carries, then run it.
	 *
	 * @return {void}
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
	 */
	mounted() {
		if (this.sampleAnswer) {
			this.showSample(this.sampleAnswer)
			return
		}
		this.readLocation()
		// A link that carries a term and no order opens on relevance.
		if (!new URLSearchParams(window.location.search).has('_sort')) {
			this.sort = sortForNewSearch(
				this.query,
				this.sort,
				this.relevanceUnavailable,
			)
		}
		this.search()
		window.addEventListener('popstate', this.onPopState)
	},

	beforeUnmount() {
		window.removeEventListener('popstate', this.onPopState)
	},

	methods: {
		/**
		 * Draw a handed-in answer as the results, without a request.
		 *
		 * @param {{results?: Array<object>, total?: number, pages?: number}} answer The answer.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
		 */
		showSample(answer) {
			this.results = (answer.results || []).map((row) => toResult(row))
			this.total = answer.total || this.results.length
			this.pages = Math.max(1, answer.pages || 1)
			this.loading = false
			this.error = false
		},

		/**
		 * Adopt search state from the browser location.
		 *
		 * `_search` and `_page` are the API's own parameter names, reused in
		 * the URL so a link a visitor shares and a request a developer curls
		 * describe the same search.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		readLocation() {
			const state = readSearchState(window.location.search, this.fields)

			this.query = state.query
			this.page = state.page
			this.sort = this.hideSort === true ? '' : state.sort
			this.facets = state.facets
			this.periodFrom = state.periodFrom
			this.periodTo = state.periodTo
		},

		/**
		 * Write the current search into the browser location.
		 *
		 * `route` is left alone: it belongs to the host renderer, and rewriting
		 * it here would navigate the portal away from the page this block is
		 * on.
		 *
		 * @param {boolean} push Whether to add a history entry.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		writeLocation(push) {
			const url = writeSearchState(
				new URL(window.location.href),
				this.$data,
				this.fields,
			)

			if (push === true) {
				window.history.pushState({}, '', url)
			} else {
				window.history.replaceState({}, '', url)
			}
		},

		/**
		 * Handle browser back/forward.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		onPopState() {
			this.readLocation()
			this.search()
		},

		/**
		 * The URL for the request behind the current state.
		 *
		 * @return {string} The request URL.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		requestUrl() {
			return buildRequestUrl({
				endpoint: this.endpoint,
				origin: window.location.origin,
				pageSize: this.pageSize,
				page: this.page,
				query: this.query,
				facetFields: this.fields,
				facets: this.facets,
				periodField: this.periodField,
				periodFrom: this.periodFrom,
				periodTo: this.periodTo,
				sort: this.sort,
				searchInsideDocuments: this.searchInsideDocuments,
				lockedFilters: this.locked,
			})
		},

		/**
		 * Run the search behind the current state.
		 *
		 * @return {Promise<void>} Resolves when the state has been updated.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-superseded-request-must-not-overwrite-newer-results
		 */
		async search() {
			// A picker miniature draws its sample: a submit there, or any other
			// trigger, must not query the federation.
			if (this.sampleAnswer) {
				this.showSample(this.sampleAnswer)
				return
			}
			this.sequence++
			const mine = this.sequence
			this.loading = true
			this.error = false

			try {
				const response = await fetch(this.requestUrl(), {
					headers: { Accept: 'application/json' },
				})

				if (response.ok === false) {
					throw new Error(`HTTP ${response.status}`)
				}

				const body = await response.json()

				// A superseded request must not land. Checked AFTER the await,
				// because that is where the overtaking happens.
				if (mine !== this.sequence) {
					return
				}

				// An unranked answer to a relevance order: the backend ignored
				// it. Drop the option, say so once, search again in the default
				// order (REQ-SSR-002).
				if (
					this.sort === RELEVANCE_SORT
					&& !relevanceApplied(body.results)
				) {
					this.relevanceUnavailable = true
					this.relevanceNotice = 'Sorteren op relevantie kan hier niet.'
					this.sort = ''
					this.writeLocation(false)
					this.search()
					return
				}

				this.results = (body.results || []).map((row) => toResult(row))
				this.total = body.total || 0
				this.pages = Math.max(1, body.pages || 1)
				this.facetGroups = this.fields
					.map((field) => ({
						field,
						label: this.facetLabels[field] || field,
						// A Woo category reads as its name, never its code
						// (resident-sees-words-not-codes).
						buckets: labelBuckets(
							toBuckets(body.facets, field),
							field,
							pageLocale(),
							this.facetNames[field],
						),
					}))
					.filter((group) => group.buckets.length > 0)
				this.reportSearch(this.total)
				this.spellingSuggestion = ''
				if (asksForSuggestion(this.query, this.total)) {
					this.askSuggestion(mine)
				}
			} catch {
				// The reason is deliberately not surfaced to the visitor: this
				// runs at a public origin and a raw fetch/parse message would
				// leak the shape of the backend to anyone who unplugs it. The
				// visitor gets `errorLabel`; an operator gets the failed request
				// in their own network log.
				if (mine !== this.sequence) {
					return
				}

				this.error = true
				this.results = []
				this.total = 0
				this.pages = 1
				this.facetGroups = []
			} finally {
				if (mine === this.sequence) {
					this.loading = false
				}
			}
		},

		/**
		 * Tell the traffic client about the search, once per term, with the
		 * result count (portal-traffic-outcomes). The client sends it only
		 * when the portal enabled `search`, and the term reaches storage
		 * only when the portal keeps search terms; this block does not
		 * decide either. Paging or sorting the same term reports nothing
		 * again.
		 *
		 * @param {number} total The result count.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-traffic-outcomes/spec.md#requirement-site-search-must-be-reported-by-the-built-in-search-box
		 */
		reportSearch(total) {
			const term = String(this.query || '').trim()
			const client = window.portaliqTraffic
			if (term === '' || term === this.reported || !client) {
				return
			}
			this.reported = term
			client.track('search', {
				searchTerm: term.substring(0, 256),
				results: total,
			})
		},

		/**
		 * Ask the server for a checked spelling suggestion, and keep it only
		 * while this search is still the current one.
		 *
		 * @param {number} mine The sequence number of the search that asks.
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
		 */
		async askSuggestion(mine) {
			const found = await fetchSuggestion(
				suggestUrl(
					resolveApiBase(),
					runtimeConfig().resolvedPortal || '',
					this.query,
				),
			)
			if (mine !== this.sequence) {
				return
			}
			this.spellingSuggestion = found ? found.suggestion : ''
		},

		/**
		 * Run the term the search box handed over.
		 *
		 * @param {string} term The submitted term.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		onSearch(term) {
			this.spellingSuggestion = ''
			this.query = term || ''
			this.reported = ''
			this.relevanceNotice = ''
			this.sort = sortForNewSearch(
				this.query,
				this.sort,
				this.relevanceUnavailable,
			)
			// A new query invalidates the page number. Staying on page 7 of a
			// previous search shows an empty list for a search that has
			// results, which reads as "nothing found".
			this.page = 1
			this.writeLocation(true)
			this.search()
		},

		/**
		 * The small bold items in a card's metadata row.
		 *
		 * Assembled here rather than in the template so the DOT SEPARATOR can
		 * be placed between items rather than after each one — a trailing dot
		 * on the last item is the version of this that looks fine until you
		 * notice it.
		 *
		 * The type is included only when one is actually known: this envelope
		 * returns `@self.schema` as a numeric id and no title, so an
		 * unconditional chip would read "17". The source likewise only for a
		 * row from another catalogue: a row of this portal has no source to
		 * name, as the Zoeken board draws its cards.
		 *
		 * @param {object} result A view-model row.
		 * @return {Array<object>} `{key, text, prefix, testid}` items.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-result-from-another-catalogue-must-name-that-catalogue-req-snf-001
		 */
		metaItems(result) {
			const counted = result.kind === 'subject' && result.publicationCount > 0
			const partOf = result.kind === 'document' && result.publication
			return [
				{ key: 'date', text: result.date },
				{ key: 'type', text: result.type || this.typeLabel },
				{
					key: 'count',
					text: counted
						? `${result.publicationCount} ${this.publicationsLabel}`
						: '',
				},
				{
					key: 'publication',
					text: partOf ? `${this.partOfLabel} ${result.publication}` : '',
				},
				{ key: 'source', text: result.directory, prefix: this.sourceLabel },
				{
					key: 'file',
					text: result.matchedFile
						? `${this.matchedFileLabel} ${result.matchedFile}`
						: '',
				},
			]
				.map(metaChip)
				.filter(Boolean)
		},

		/**
		 * Re-order the results.
		 *
		 * @param {string} value A `field:DIRECTION` pair, or '' for the default.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		onSort(value) {
			this.sort = value || ''
			this.relevanceNotice = ''
			// Page 1, for the same reason a new query resets it: page 7 of the
			// old ordering is a different set of rows from page 7 of the new
			// one, and landing there looks like the sort lost the results.
			this.page = 1
			this.writeLocation(true)
			this.search()
		},

		/**
		 * The text now in the search input, from the input events that bubble
		 * out of the shared search control.
		 *
		 * @param {Event} event The input event.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-24-search-suggestions-while-typing/specs/portal-federated-search/spec.md#requirement-the-search-box-suggests-publications-while-you-type-req-sst-001
		 */
		onTyping(event) {
			this.typed = String(event?.target?.value ?? '')
		},

		/**
		 * The input's keys go to the suggestion list first; a key it uses does
		 * not also submit or move the caret.
		 *
		 * @param {KeyboardEvent} event The key event.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-24-search-suggestions-while-typing/specs/portal-federated-search/spec.md#requirement-the-suggestion-list-works-by-keyboard-and-screen-reader-req-sst-002
		 */
		onSuggestKey(event) {
			const list = this.$refs.suggestions
			if (list && list.onKey(event)) {
				event.preventDefault()
			}
		},

		/**
		 * Put the combobox attributes on the shared control's input.
		 *
		 * @param {{expanded: boolean, controls: string, activeId: string}} state The list's state.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-24-search-suggestions-while-typing/specs/portal-federated-search/spec.md#requirement-the-suggestion-list-works-by-keyboard-and-screen-reader-req-sst-002
		 */
		onSuggestState(state) {
			const input =
				typeof document !== 'undefined'
					? document.getElementById('pq-federated-search')
					: null
			if (!input) {
				return
			}
			input.setAttribute('role', 'combobox')
			input.setAttribute('aria-autocomplete', 'list')
			input.setAttribute('aria-controls', state.controls)
			input.setAttribute('aria-expanded', String(state.expanded))
			if (state.activeId) {
				input.setAttribute('aria-activedescendant', state.activeId)
			} else {
				input.removeAttribute('aria-activedescendant')
			}
		},

		/**
		 * A suggestion opens its own page.
		 *
		 * @param {{id: string, kind: string}} item The suggestion.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-24-search-suggestions-while-typing/specs/portal-federated-search/spec.md#requirement-the-search-box-suggests-publications-while-you-type-req-sst-001
		 */
		openSuggestion(item) {
			this.$emit(
				'navigate',
				suggestionRoute(item, {
					detail: this.detailRoute,
					document: this.documentRoute,
				}),
			)
		},

		/**
		 * The in-site path of a result's own page: a document has its own
		 * page, everything else is a publication.
		 *
		 * @param {object} result A view-model row with an id.
		 * @return {string} The path, with the id appended.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-visitors-search-reaches-the-text-inside-public-documents-req-pfs-content-001
		 */
		detailPath(result) {
			// A page of this portal, from the portal's own content search,
			// is its own detail page (portal-public-search task 5).
			if (result.route) {
				return result.route
			}
			if (result.kind === 'subject' && result.slug) {
				return `${this.subjectRoute}/${result.slug}`
			}
			const base =
				result.kind === 'document' ? this.documentRoute : this.detailRoute
			return `${base}/${result.id}`
		},

		/**
		 * The in-site href of a result's detail page.
		 *
		 * @param {object} result A view-model row.
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-result-from-another-catalogue-must-name-that-catalogue-req-snf-001
		 * @spec openspec/specs/site-navigation/spec.md#requirement-a-link-to-a-record-or-a-search-result-keeps-the-portal-and-the-route-req-rsl-001
		 */
		detailHref(result) {
			if (!hasDetailPage(result)) {
				// No id means no detail page to link to; fall back to whatever
				// the row itself points at rather than emitting a dead link.
				return result.href || '#'
			}

			// The portal and the language stay, in the addressing of this host
			// (siteAddress.js): a cleared query opened another portal.
			return addressOfRoute(
				this.detailPath(result),
				window.location.href,
				runtimeConfig(),
			).toString()
		},

		/**
		 * Navigate to a result's detail page.
		 *
		 * Emits rather than navigating directly: the host renderer owns
		 * routing, and a block that called `history.pushState` itself would
		 * move the URL without telling the renderer to load anything.
		 *
		 * @param {object} result A view-model row.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-result-from-another-catalogue-must-name-that-catalogue-req-snf-001
		 */
		openDetail(result) {
			if (!hasDetailPage(result)) {
				if (result.href) {
					window.location.href = result.href
				}
				return
			}

			this.$emit('navigate', this.detailPath(result))
		},

		/**
		 * Add or remove a facet value.
		 *
		 * @param {string} value The bucket value.
		 * @param {string} field The facet field, the first one by default.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-facet-buckets-must-be-read-in-both-dialects-the-endpoint-speaks
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-information-category-and-organisation-req-wsd-001
		 */
		toggleFacet(value, field = this.fields[0]) {
			const current = this.facets[field] || []
			const next =
				current.includes(value) === true
					? current.filter((entry) => entry !== value)
					: [...current, value]

			this.facets = { ...this.facets, [field]: next }
			this.page = 1
			this.writeLocation(true)
			this.search()
		},

		/**
		 * Whether a facet value is ticked.
		 *
		 * @param {string} field The facet field.
		 * @param {string} value The bucket value.
		 * @return {boolean} True when selected.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-information-category-and-organisation-req-wsd-001
		 */
		isSelected(field, value) {
			return (this.facets[field] || []).includes(value)
		},

		/**
		 * Take every filter and the period off and search again.
		 *
		 * @return {void}
		 * @spec openspec/specs/portaliq-cms/spec.md
		 */
		clearFilters() {
			this.facets = {}
			this.periodFrom = ''
			this.periodTo = ''
			this.page = 1
			this.writeLocation(true)
			this.search()
		},

		/**
		 * Change one end of the period and search again.
		 *
		 * @param {string} which `periodFrom` or `periodTo`.
		 * @param {string} value The date from the input, `YYYY-MM-DD` or ''.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-search-block-must-filter-on-a-publication-period-req-wsd-002
		 */
		setPeriod(which, value) {
			this[which] = value || ''
			this.page = 1
			this.writeLocation(true)
			this.search()
		},

		/**
		 * The shareable href for a page number.
		 *
		 * @param {number} entry The page number.
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		hrefForPage(entry) {
			const url = new URL(window.location.href)

			if (entry > 1) {
				url.searchParams.set('_page', String(entry))
			} else {
				url.searchParams.delete('_page')
			}

			return url.toString()
		},

		/**
		 * Move to a page.
		 *
		 * @param {number} entry The page number.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		goToPage(entry) {
			this.page = entry
			this.writeLocation(true)
			this.search()
		},
	},
}
</script>

<style scoped>
.pq-search__row {
	display: flex;
	gap: 8px;
	align-items: flex-start;
	margin-block-start: 4px;
}

.pq-search__row .utrecht-textbox {
	flex: 1 1 auto;
	min-width: 0;
}

.pq-search__layout {
	display: block;
}

.pq-search__layout--faceted {
	display: grid;
	/* Filters left, results right, while the DOM order is results-first —
	   explicit column placement is what lets those two disagree. */
	grid-template-columns: minmax(180px, 1fr) 3fr;
	gap: 24px;
	align-items: start;
}

.pq-search__layout--faceted .pq-search__facets {
	grid-column: 1;
	grid-row: 1;
}

.pq-search__layout--faceted .pq-search__results {
	grid-column: 2;
	grid-row: 1;
}

.pq-search__results-header {
	display: flex;
	align-items: flex-end;
	justify-content: space-between;
	gap: 16px;
	flex-wrap: wrap;
	margin-block-end: 16px;
}

.pq-search__count {
	margin: 0;
}

.pq-search__sort {
	display: flex;
	align-items: center;
	gap: 8px;
}

.pq-search__meta-item {
	/* Measured on the reference: 12px, weight 700, rgb(0, 56, 101). The colour
	   comes from the token so a re-theme moves it. */
	margin: 0;
	color: var(--nldesign-color-info, #003865);
	font-weight: 700;
}

/* Utrecht's pagination draws flat links; the list layout and a usable
   fallback size are ours, each value overridable by the theme's
   `--utrecht-pagination-*` tokens. @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/tasks.md#T8b */
.pq-search__page-list {
	display: flex;
	flex-wrap: wrap;
	justify-content: center;
	gap: var(--utrecht-pagination-page-link-distanced-margin-inline-start, 4px);
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-search__pagination .utrecht-pagination__page-link,
.pq-search__pagination .utrecht-pagination__relative-link {
	padding-block: var(--utrecht-pagination-page-link-padding-block-start, 6px);
	padding-inline: var(--utrecht-pagination-page-link-padding-inline-start, 12px);
	color: var(
		--utrecht-pagination-page-link-color,
		var(--nldesign-color-primary, LinkText)
	);
}

.pq-search__pagination .utrecht-pagination__page-link--current {
	font-weight: var(--utrecht-pagination-page-link-current-font-weight, 700);
	text-decoration: none;
}

.pq-search__page-gap {
	display: inline-block;
	padding: 6px 12px;
}

.pq-search__facet-list,
.pq-search__list {
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-search__result {
	/* Spacing BETWEEN cards is all this block owns — padding, radius and the
	   inner column gap come from `.ac-card`, which is the same rule the
	   reference is styled by. */
	margin-block-end: 16px;
}

.pq-search__result-title {
	/* Measured on the reference: rgb(0, 0, 0), weight 400, margin 0 and
	   `flex: 1 1 0` so the title takes the row and the meta sits under it. */
	margin: 0;
	flex: 1 1 0;
	color: #000000;
	font-weight: 400;
}

.pq-search__source {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, #65757b)
	);
	font-size: 0.875rem;
	margin: 0;
}

.pq-search__facet-count {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, #65757b)
	);
}

/* A filter group: the fieldset carries the legend for assistive tech and no
   frame of its own; the groups are separated by space only. */
/* Nothing found (board SearchNoResults): a card with what to try next. */
.pq-search__empty {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
	padding: 2rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
	border-radius: var(--nldesign-website-border-radius-large, 0);
}

.pq-search__empty > * {
	margin: 0;
}

.pq-search__empty-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.75rem;
	margin-block-start: 0.5rem;
}

.pq-search__empty-note {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, currentcolor)
	);
	font-size: 0.9375rem;
}

.pq-search__locked {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	list-style: none;
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
	padding: 0;
}

.pq-search__locked-chip {
	padding: 0.125rem 0.75rem;
	border: var(--utrecht-border-width-sm, 1px) solid
		var(--utrecht-color-grey-80, currentcolor);
	border-radius: 999px;
}

.pq-search__facet-group {
	border: 0;
	margin: 0 0 16px;
	padding: 0;
}

.pq-search__facet-group input[type='date'] {
	display: block;
	margin-block-end: 8px;
	max-inline-size: 100%;
}

@media (max-width: 768px) {
	/* One column on a phone: a 180px facet rail beside results leaves neither
	   enough room to read, and this is a public, mobile-visited surface. */
	.pq-search__layout {
		display: block;
	}

	.pq-search__facets {
		margin-block-end: 16px;
	}
}
</style>
