<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The visitor's own rows of several collections in one table, newest first
	(board conduction/PtDocuments 'Alle documenten', client-documents-overview
	REQ-CDO-001). Each source is a collection the visitor's contributions
	declare, read through the shell's subject-scoped api; a source they do not
	declare is skipped and a failed read says so. Signed out the widget shows
	a sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<section class="nl-own-record-list" data-testid="nl-own-record-list">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else>
			<div
				v-if="banner"
				class="utrecht-alert utrecht-alert--warning nl-own-record-list__highlight"
				role="status"
				data-testid="nl-own-record-list-highlight">
				<p class="utrecht-paragraph nl-own-record-list__highlight-title">
					<strong>{{ banner.title }}</strong>
				</p>
				<p v-if="banner.text" class="utrecht-paragraph">
					{{ banner.text }}
				</p>
				<a
					v-if="banner.action && banner.href"
					class="utrecht-button-link utrecht-button-link--primary-action"
					:href="banner.href"
					data-testid="nl-own-record-list-highlight-action"
					@click="open($event, banner)"
					>{{ banner.action }}</a
				>
			</div>
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<p
				v-if="shownLede"
				class="utrecht-paragraph nl-own-record-list__lede"
				data-testid="nl-own-record-list-lede">
				{{ shownLede }}
			</p>
			<label
				v-if="search && allRows.length > 0"
				class="nl-own-record-list__search"
				data-testid="nl-own-record-list-search">
				<span class="sr-only">{{ tr('Search documents') }}</span>
				<input
					v-model="query"
					type="search"
					class="utrecht-textbox nl-own-record-list__search-field"
					:placeholder="tr('Search documents')" />
			</label>
			<p
				v-if="allRows.length > 0 && rows.length === 0"
				class="utrecht-paragraph"
				data-testid="nl-own-record-list-no-match">
				{{ tr('No documents match your search.') }}
			</p>
			<table
				v-if="rows.length > 0"
				class="utrecht-table nl-own-record-list__table">
				<thead class="utrecht-table__header">
					<tr class="utrecht-table__row">
						<th
							v-for="column in columnsShown"
							:key="column.field"
							scope="col"
							class="utrecht-table__header-cell"
							:class="[
								{
									'utrecht-table__header-cell--numeric-column':
										column.field === 'amount',
								},
							]">
							{{ column.heading || tr(defaultHeadings[column.field]) }}
						</th>
					</tr>
				</thead>
				<tbody class="utrecht-table__body">
					<tr
						v-for="row in rows"
						:key="row.key"
						class="utrecht-table__row"
						data-testid="nl-own-record-list-row">
						<template v-for="column in columnsShown" :key="column.field">
							<th
								v-if="column.field === 'title'"
								scope="row"
								class="utrecht-table__header-cell nl-own-record-list__name">
								<a
									v-if="row.href"
									class="utrecht-link"
									:href="row.href"
									@click="open($event, row)"
									>{{ row.title }}</a
								>
								<span v-else>{{ row.title }}</span>
								<div
									v-if="row.meta"
									class="utrecht-paragraph nl-own-record-list__meta">
									{{ row.meta }}
								</div>
							</th>
							<td
								v-else-if="column.field === 'action'"
								class="utrecht-table__cell">
								<a
									v-if="row.href"
									class="utrecht-link"
									:href="row.href"
									data-testid="nl-own-record-list-action"
									@click="open($event, row)"
									>{{ tr('Open') }}</a
								>
							</td>
							<td
								v-else
								class="utrecht-table__cell"
								:class="[
									{
										'utrecht-table__cell--numeric-column':
											column.field === 'amount',
									},
								]">
								{{ row[column.reads] }}
							</td>
						</template>
					</tr>
				</tbody>
			</table>
			<p
				v-else-if="failed"
				class="utrecht-paragraph"
				data-testid="nl-own-record-list-failed">
				{{ tr('Not available right now.') }}
			</p>
			<div
				v-else-if="!loading && allRows.length === 0"
				class="nl-own-record-list__empty"
				data-testid="nl-own-record-list-none">
				<p class="utrecht-paragraph">
					{{ empties.text || tr('There is nothing to show here yet.') }}
				</p>
				<a
					v-if="empties.action"
					class="utrecht-link"
					:href="empties.action.href"
					data-testid="nl-own-record-list-empty-action"
					@click="open($event, empties.action)"
					>{{ empties.action.label }}</a
				>
			</div>
		</template>
	</section>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { staysInSite } from '../../components/mijn/links.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownCollection, ownRows, ownShell } from '../ownData.js'
import {
	authoredSources,
	countedLede,
	emptyState,
	hasAmounts,
	highlightOf,
	recordCount,
	recordRows,
	rowLimit,
	rowsMatching,
	tableColumns,
} from './records.js'

import '@utrecht/alert-css/dist/index.css'
import '@utrecht/button-link-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/table-css/dist/index.css'

/**
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export default {
	name: 'NlOwnRecordList',

	components: { SignInPrompt },

	props: {
		/** The heading. */
		label: { type: String, default: '' },
		/** The line under the heading; `{count}` in it counts the rows. */
		lede: { type: String, default: '' },
		/** What an empty table says, text or `{nl, en}`; the widget's own sentence when absent. */
		empty: { type: [String, Object], default: '' },
		/** What an empty table offers: `{label, labels?, href}`. */
		emptyAction: { type: Object, default: null },
		/** The collections to list: `{app, collection, folder, folders?, title, prefix?, prefixes?, meta?, date?, status?, statuses?, href?}`. */
		sources: { type: Array, default: () => [] },
		/** Whether a search field narrows the table (board conduction/PtDocuments 'Zoek in documenten'). */
		search: { type: Boolean, default: false },
		/** The table's columns, in order: `{field, label?, labels?}` with field title, folder, date, term, amount, status or action; the present columns when empty. */
		columns: { type: Array, default: () => [] },
		/** A banner for the first row in a status: `{status, title, titles?, text?, texts?, action?, actions?}`; `{title}` and `{until}` read that row. */
		highlight: { type: Object, default: null },
		/** How many rows, at most. */
		limit: { type: [Number, String], default: 50 },
		/** The shell's signed-in data; handed down by the grid, never authored. */
		mijn: { type: Object, default: null },
		/** The portal's ways in, for the signed-out prompt. */
		signInRoutes: { type: Array, default: () => [] },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	data() {
		return { store: {}, loading: false, failed: false, query: '' }
	},

	computed: {
		/**
		 * @return {boolean} Whether the shell holds a signed-in visitor.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		signedIn() {
			return ownShell(this.mijn) !== null
		},

		/**
		 * @return {string} The page language.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		pageLocale() {
			return this.mijn?.locale || this.locale
		},

		/**
		 * @return {Array<object>} The sources the placement names.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		ownSources() {
			return authoredSources(this.sources, this.pageLocale)
		},

		/**
		 * @return {Array<object>} The table's rows, newest first.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		rows() {
			if (!this.search) {
				return this.allRows.slice(0, rowLimit(this.limit))
			}
			return rowsMatching(this.allRows, this.query).slice(
				0,
				rowLimit(this.limit),
			)
		},

		/**
		 * @return {Array<object>} Every row the sources hold, newest first, before the search and the limit.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-table-may-search-its-documents-req-cdo-005
		 */
		allRows() {
			return recordRows(this.ownSources, this.store, this.pageLocale)
		},

		/**
		 * @return {boolean} Whether the table draws an amount column.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
		 */
		withAmounts() {
			return hasAmounts(this.rows)
		},

		/**
		 * The banner for the first row in the highlight's status (board conduction/PtContracts).
		 *
		 * @return {object|null} The banner.
		 */
		banner() {
			return highlightOf(this.highlight, this.allRows, this.pageLocale)
		},

		/**
		 * The columns the table draws (board conduction/PtContracts names its own).
		 *
		 * @return {Array<{field: string, reads: string, heading: string}>} The columns.
		 */
		columnsShown() {
			return tableColumns(this.columns, this.withAmounts, this.pageLocale)
		},

		/**
		 * The widget's own heading of each column, in English for the translator.
		 *
		 * @return {object} Field to heading.
		 */
		defaultHeadings() {
			return {
				title: 'Document',
				folder: 'Folder',
				date: 'Date',
				term: 'Term',
				amount: 'Amount',
				status: 'Status',
				action: 'Actions',
			}
		},

		/**
		 * @return {string} The line under the heading, with the rows counted.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
		 */
		shownLede() {
			return countedLede(
				this.lede,
				this.loading ? 0 : recordCount(this.ownSources, this.store),
			)
		},

		/**
		 * @return {{text: string, action: object|null}} What an empty table says and offers.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
		 */
		empties() {
			return emptyState(this.empty, this.emptyAction, this.pageLocale)
		},

		/**
		 * @return {{label: string, signInRoutes: Array<object>, locale: string}} The signed-out prompt's props.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		promptProps() {
			return {
				label: this.label,
				signInRoutes: this.signInRoutes,
				locale: this.locale,
			}
		},

		/**
		 * @return {(key: string) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(this.mijn?.t || null, this.pageLocale)
		},
	},

	watch: {
		/**
		 * Read again when a sign-in or sign-out replaces the contributions.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		'mijn.contributions': function () {
			this.load()
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Read every source the visitor's contributions declare.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		async load() {
			if (!this.signedIn) {
				return
			}
			this.loading = true
			this.failed = false
			const store = {}
			let failed = false
			for (const source of this.ownSources) {
				const collection = ownCollection(
					this.mijn,
					source.app,
					source.collection,
				)
				if (!collection) {
					continue
				}
				const rows = await ownRows(this.mijn, collection)
				failed = failed || rows === null
				store[`${source.app}:${source.collection}`] = rows || []
			}
			this.store = store
			this.loading = false
			this.failed = failed
		},

		/**
		 * Follow a row's link inside the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} row The row.
		 * @return {void}
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		open(event, row) {
			if (staysInSite(event, row)) {
				event.preventDefault()
				this.$emit('navigate', row.route)
			}
		},
	},
}
</script>
