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
						<th scope="col" class="utrecht-table__header-cell">
							{{ tr('Document') }}
						</th>
						<th scope="col" class="utrecht-table__header-cell">
							{{ tr('Folder') }}
						</th>
						<th scope="col" class="utrecht-table__header-cell">
							{{ tr('Date') }}
						</th>
						<th
							v-if="withAmounts"
							scope="col"
							class="utrecht-table__header-cell">
							{{ tr('Amount') }}
						</th>
						<th
							v-if="withSizes"
							scope="col"
							class="utrecht-table__header-cell">
							{{ tr('Size') }}
						</th>
						<th scope="col" class="utrecht-table__header-cell">
							{{ tr('Status') }}
						</th>
					</tr>
				</thead>
				<tbody class="utrecht-table__body">
					<tr
						v-for="row in rows"
						:key="row.key"
						class="utrecht-table__row"
						data-testid="nl-own-record-list-row">
						<th
							scope="row"
							class="utrecht-table__header-cell nl-own-record-list__name">
							<span
								class="nl-own-record-list__named"
								:class="{
									'nl-own-record-list__named--kind': !!row.kind,
								}">
								<span
									v-if="row.kind"
									class="nl-own-record-list__kind"
									data-testid="nl-own-record-list-kind"
									>{{ row.kind }}</span
								>
								<span class="nl-own-record-list__words">
									<a
										v-if="row.href"
										class="utrecht-link"
										:href="row.href"
										@click="open($event, row)"
										>{{ row.title }}</a
									>
									<a
										v-else-if="row.paper"
										class="utrecht-link"
										href="#"
										data-testid="own-record-list-paper"
										@click.prevent="download(row)"
										>{{ row.title }}</a
									>
									<span v-else>{{ row.title }}</span>
									<span
										v-if="row.meta"
										class="utrecht-paragraph nl-own-record-list__meta">
										{{ row.meta }}
									</span>
									<span
										v-if="row.files && row.files.length > 0"
										class="nl-own-record-list__files"
										data-testid="nl-own-record-list-files">
										<a
											v-for="file in row.files"
											:key="file.label"
											class="utrecht-link nl-own-record-list__file"
											href="#"
											data-testid="nl-own-record-list-file"
											@click.prevent="downloadFile(row, file)"
											>{{ file.label }}</a
										>
									</span>
								</span>
							</span>
						</th>
						<td class="utrecht-table__cell">
							{{ row.folder }}
						</td>
						<td class="utrecht-table__cell">
							{{ row.date }}
						</td>
						<td
							v-if="withAmounts"
							class="utrecht-table__cell utrecht-table__cell--numeric-column">
							{{ row.amount }}
						</td>
						<td v-if="withSizes" class="utrecht-table__cell">
							{{ row.size }}
						</td>
						<td class="utrecht-table__cell">
							<span
								v-if="row.tone"
								class="nl-own-record-list__status"
								:class="['nl-own-record-list__status--' + row.tone]"
								data-testid="nl-own-record-list-status"
								>{{ row.status }}</span
							>
							<template v-else>
								{{ row.status }}
							</template>
						</td>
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
	hasSizes,
	readPapers,
	readRowFiles,
	recordCount,
	recordRows,
	rowLimit,
	rowsMatching,
	sourceKey,
} from './records.js'

import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/table-css/dist/index.css'

/**
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
/**
 * Read one source: its rows, or the papers of its group on its rows.
 *
 * @param {object|null} mijn The shell's signed-in data.
 * @param {object} source One source.
 * @return {Promise<{key: string, collection: object, rows: Array<object>|null}|null>} The read, null when the visitor's contributions do not declare it.
 * @spec openspec/changes/client-documents-overview/tasks.md#task-4
 */
async function readSource(mijn, source) {
	const collection = ownCollection(mijn, source.app, source.collection)
	if (!collection) {
		return null
	}
	const rows = await ownRows(mijn, collection)
	const read = { api: mijn?.api, collection, rows, group: source.documents }
	return {
		key: sourceKey(source),
		collection,
		rows: await shownRows(source, read),
	}
}

/**
 * The rows a source shows: the papers of its group, its rows with their
 * files, or its rows as they are.
 *
 * @param {object} source One source.
 * @param {{api: object|null, collection: object, rows: Array<object>|null, group: string}} read The read so far.
 * @return {Promise<Array<object>|null>} The rows.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
async function shownRows(source, read) {
	if (read.group) {
		return readPapers(read)
	}
	if (Object.keys(source.files || {}).length > 0) {
		return readRowFiles(read)
	}
	return read.rows
}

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
		/** The collections to list: `{app, collection, folder, folders?, title, prefix?, prefixes?, meta?, date?, status?, statuses?, href?, documents?}`; `documents` names a group (such as `SLA`) and lists the papers of that group on each row instead of the rows. */
		sources: { type: Array, default: () => [] },
		/** Whether a search field narrows the table (board conduction/PtDocuments 'Zoek in documenten'). */
		search: { type: Boolean, default: false },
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
		return {
			store: {},
			collections: {},
			loading: false,
			failed: false,
			query: '',
		}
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
		 * @return {boolean} Whether the table draws a size column.
		 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-its-size-req-cdo-010
		 */
		withSizes() {
			return hasSizes(this.rows)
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
			const reads = []
			for (const source of this.ownSources) {
				reads.push(await readSource(this.mijn, source))
			}
			const done = reads.filter(Boolean)
			this.collections = Object.fromEntries(
				done.map((read) => [read.key, read.collection]),
			)
			this.store = Object.fromEntries(
				done.map((read) => [read.key, read.rows || []]),
			)
			this.failed = done.some((read) => read.rows === null)
			this.loading = false
		},

		/**
		 * Open a paper through the row it hangs on.
		 *
		 * @param {{key: string, paper: {owner: string, entry: object}}} row The row.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-documents-overview/tasks.md#task-4
		 */
		async download(row) {
			await this.downloadFile(row, row.paper)
		},

		/**
		 * Download one of a row's files, or its paper, through the row it hangs on.
		 *
		 * @param {{key: string}} row The row.
		 * @param {{owner: string, entry: object}} file The file.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		async downloadFile(row, file) {
			const source = Object.keys(this.collections).find((key) =>
				row.key.startsWith(`${key}:`),
			)
			const collection = source ? this.collections[source] : null
			if (collection && this.mijn?.api?.downloadCollectionDocument) {
				await this.mijn.api.downloadCollectionDocument(
					collection,
					file.owner,
					file.entry,
				)
			}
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
