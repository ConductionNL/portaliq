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
	<section
		class="nl-own-record-list"
		:class="{
			'nl-own-record-list--card': card,
			'nl-own-record-list--lede-beside': ledeBeside,
		}"
		data-testid="nl-own-record-list">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else>
			<div class="nl-own-record-list__head">
				<div class="nl-own-record-list__heading">
					<h2 v-if="heading" class="utrecht-heading-2">
						{{ heading }}
					</h2>
					<p
						v-if="shownLede"
						class="utrecht-paragraph nl-own-record-list__lede"
						data-testid="nl-own-record-list-lede">
						{{ shownLede }}
					</p>
				</div>
				<label
					v-if="search && !searchFrom && allRows.length > 0"
					class="nl-own-record-list__search"
					data-testid="nl-own-record-list-search">
					<span class="sr-only">{{ tr('Search documents') }}</span>
					<input
						v-model="query"
						type="search"
						class="utrecht-textbox nl-own-record-list__search-field"
						:placeholder="tr('Search documents')" />
				</label>
			</div>
			<p
				v-if="!cards && allRows.length > 0 && rows.length === 0"
				class="utrecht-paragraph"
				data-testid="nl-own-record-list-no-match">
				{{ tr('No documents match your search.') }}
			</p>
			<ul
				v-if="cards && cardRows.length > 0"
				class="nl-own-record-list__cards"
				data-testid="nl-own-record-list-cards">
				<li
					v-for="row in cardRows"
					:key="row.key"
					class="nl-own-record-list__card"
					data-testid="nl-own-record-list-card">
					<div class="nl-own-record-list__card-head">
						<a
							v-if="row.href"
							class="utrecht-link nl-own-record-list__card-title"
							:href="row.href"
							@click="open($event, row)"
							>{{ row.title }}</a
						>
						<span v-else class="nl-own-record-list__card-title">{{
							row.title
						}}</span>
						<span
							v-if="row.status"
							class="nl-own-record-list__card-status"
							data-testid="nl-own-record-list-card-status"
							>{{ row.status }}</span
						>
						<span
							v-if="row.amount"
							class="nl-own-record-list__card-amount"
							data-testid="nl-own-record-list-card-amount"
							>{{ row.amount }}</span
						>
					</div>
					<p
						v-if="row.description"
						class="utrecht-paragraph nl-own-record-list__card-description">
						{{ row.description }}
					</p>
					<p
						v-if="row.due"
						class="utrecht-paragraph nl-own-record-list__due--warning"
						data-testid="nl-own-record-list-card-due">
						{{ tr('Pay by') }} {{ row.due }}
					</p>
					<span
						v-if="
							row.download
							|| row.ubl
							|| filesOf(row).pdf
							|| filesOf(row).ubl
						"
						class="nl-own-record-list__actions">
						<a
							v-if="row.download"
							class="utrecht-link"
							:href="row.download"
							download
							data-testid="nl-own-record-list-card-pdf"
							>PDF</a
						>
						<a
							v-else-if="filesOf(row).pdf"
							class="utrecht-link"
							href="#"
							data-testid="nl-own-record-list-card-pdf"
							@click.prevent="openCardFile(row, filesOf(row).pdf)"
							>PDF</a
						>
						<a
							v-if="row.ubl"
							class="utrecht-link"
							:href="row.ubl"
							download
							data-testid="nl-own-record-list-card-ubl"
							>UBL</a
						>
						<a
							v-else-if="filesOf(row).ubl"
							class="utrecht-link"
							href="#"
							data-testid="nl-own-record-list-card-ubl"
							@click.prevent="openCardFile(row, filesOf(row).ubl)"
							>UBL</a
						>
					</span>
				</li>
			</ul>
			<p
				v-else-if="cards && !loading && !failed && allRows.length > 0"
				class="utrecht-paragraph"
				data-testid="nl-own-record-list-no-open">
				{{ empties.text || tr('There is nothing to show here yet.') }}
			</p>
			<table
				v-else-if="!cards && rows.length > 0"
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
							v-if="withDueDates"
							scope="col"
							class="utrecht-table__header-cell">
							{{ tr('Pay by') }}
						</th>
						<th
							v-if="withDescriptions"
							scope="col"
							class="utrecht-table__header-cell">
							{{ tr('Description') }}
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
						<th
							v-if="withActions"
							scope="col"
							class="utrecht-table__header-cell">
							{{ tr('Actions') }}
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
								</span>
							</span>
						</th>
						<td class="utrecht-table__cell" :data-label="tr('Folder')">
							{{ row.folder }}
						</td>
						<td class="utrecht-table__cell" :data-label="tr('Date')">
							{{ row.date }}
						</td>
						<td
							v-if="withDueDates"
							class="utrecht-table__cell"
							:class="{
								'nl-own-record-list__due--warning':
									row.dueTone === 'warning',
							}"
							data-testid="nl-own-record-list-due">
							{{ row.due }}
						</td>
						<td
							v-if="withDescriptions"
							class="utrecht-table__cell"
							data-testid="nl-own-record-list-description">
							{{ row.description }}
						</td>
						<td
							v-if="withAmounts"
							class="utrecht-table__cell utrecht-table__cell--numeric-column"
							:data-label="tr('Amount')">
							{{ row.amount }}
						</td>
						<td
							v-if="withSizes"
							class="utrecht-table__cell"
							:data-label="tr('Size')">
							{{ row.size }}
						</td>
						<td class="utrecht-table__cell" :data-label="tr('Status')">
							{{ row.status }}
						</td>
						<td v-if="withActions" class="utrecht-table__cell">
							<span class="nl-own-record-list__actions">
								<a
									v-if="row.download"
									class="utrecht-link nl-own-record-list__icon-action"
									:title="tr('Download')"
									:href="row.download"
									download
									data-testid="nl-own-record-list-download"
									><svg
										class="nl-own-record-list__icon"
										viewBox="0 0 24 24"
										aria-hidden="true"
										focusable="false">
										<path
											fill="currentColor"
											d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z" /></svg
									><span class="nl-own-record-list__sr">{{
										tr('Download')
									}}</span></a
								>
								<a
									v-else-if="row.paper"
									class="utrecht-link nl-own-record-list__icon-action"
									:title="tr('Download')"
									href="#"
									data-testid="nl-own-record-list-download"
									@click.prevent="download(row)"
									><svg
										class="nl-own-record-list__icon"
										viewBox="0 0 24 24"
										aria-hidden="true"
										focusable="false">
										<path
											fill="currentColor"
											d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z" /></svg
									><span class="nl-own-record-list__sr">{{
										tr('Download')
									}}</span></a
								>
								<a
									v-if="row.ubl"
									class="utrecht-link"
									:href="row.ubl"
									download
									data-testid="nl-own-record-list-ubl"
									>UBL</a
								>
								<a
									v-if="row.share"
									class="utrecht-link nl-own-record-list__icon-action"
									:title="tr('Share')"
									:href="row.share"
									data-testid="nl-own-record-list-share"
									><svg
										class="nl-own-record-list__icon"
										viewBox="0 0 24 24"
										aria-hidden="true"
										focusable="false">
										<path
											fill="currentColor"
											d="M18 16.1c-.8 0-1.5.3-2 .8l-7.1-4.2c.1-.2.1-.5.1-.7s0-.5-.1-.7L16 7.2c.5.5 1.2.8 2 .8 1.7 0 3-1.3 3-3s-1.3-3-3-3-3 1.3-3 3c0 .2 0 .5.1.7L8 9.8C7.5 9.3 6.8 9 6 9c-1.7 0-3 1.3-3 3s1.3 3 3 3c.8 0 1.5-.3 2-.8l7.1 4.2c-.1.2-.1.4-.1.6 0 1.6 1.3 2.9 2.9 2.9s2.9-1.3 2.9-2.9-1.2-2.9-2.8-2.9z" /></svg
									><span class="nl-own-record-list__sr">{{
										tr('Share')
									}}</span></a
								>
							</span>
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
import { listenForSearch } from '../../lib/widgetSearch.js'
import { ownCollection, ownRows, ownShell } from '../ownData.js'
import {
	authoredSources,
	countedLede,
	displayIn,
	documentsReadOnce,
	downloadCardFile,
	downloadPaper,
	emptyState,
	hasActions,
	hasAmounts,
	hasDescriptions,
	hasDueDates,
	hasSizes,
	headingIn,
	openRows,
	readCardFiles,
	readPapers,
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
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
/**
 * Read one source: its rows, or the papers of its group on its rows.
 *
 * @param {{mijn: object|null, api: object|null}} reader The shell's signed-in data and the portal api the papers are read through, shared by the sources of one load.
 * @param {object} source One source.
 * @return {Promise<{key: string, collection: object, rows: Array<object>|null}|null>} The read, null when the visitor's contributions do not declare it.
 * @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4
 */
async function readSource({ mijn, api }, source) {
	const collection = ownCollection(mijn, source.app, source.collection)
	if (!collection) {
		return null
	}
	const rows = await ownRows(mijn, collection)
	const group = source.documents
	const read = { api, collection, rows, group }
	return {
		key: sourceKey(source),
		collection,
		rows: group ? await readPapers(read) : rows,
	}
}

/**
 * Read every source in turn, each contract's papers once for all of them.
 *
 * @param {object|null} mijn The shell's signed-in data.
 * @param {Array<object>} sources The sources.
 * @return {Promise<Array<{key: string, collection: object, rows: Array<object>|null}>>} The reads of the sources the visitor's contributions declare.
 * @spec openspec/changes/client-documents-overview/tasks.md#task-4
 */
async function readSources(mijn, sources) {
	const reader = { mijn, api: documentsReadOnce(mijn?.api) }
	const reads = []
	for (const source of sources) {
		reads.push(await readSource(reader, source))
	}
	return reads.filter(Boolean)
}

/**
 * What a load keeps of its reads: the collections and the rows per source key,
 * and whether any read failed.
 *
 * @param {Array<{key: string, collection: object, rows: Array<object>|null}>} done The reads.
 * @return {{collections: object, store: object, failed: boolean}} The list's new state.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
function keptReads(done) {
	return {
		collections: Object.fromEntries(
			done.map((read) => [read.key, read.collection]),
		),
		store: Object.fromEntries(done.map((read) => [read.key, read.rows || []])),
		failed: done.some((read) => read.rows === null),
	}
}

/**
 * The released files of each open card whose row names no file address;
 * none when the list draws no cards.
 *
 * @param {{cards: boolean, cardRows: Array<object>, collections: {[key: string]: object}, mijn: object|null}} list The list.
 * @return {Promise<{[key: string]: {pdf: object|null, ubl: object|null}}>} The files per row key.
 * @spec openspec/changes/open-invoice-card-files/specs/client-documents-overview/spec.md#requirement-an-open-card-opens-its-released-pdf-and-ubl-file-req-cdo-016
 */
async function openCardFiles(list) {
	if (!list.cards) {
		return {}
	}
	return readCardFiles({
		api: list.mijn?.api,
		collections: list.collections,
		rows: list.cardRows.filter((row) => !row.download && !row.ubl),
	})
}

export default {
	name: 'NlOwnRecordList',

	components: { SignInPrompt },

	props: {
		/** The heading. */
		label: { type: String, default: '' },
		/** The heading per page language (`{en: 'To sign'}`); `label` stays the fallback. */
		labels: { type: Object, default: null },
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
		/** The `target` of a search field elsewhere on the page that narrows the table instead of its own field (board conduction/PtDocuments, the search in the head band). */
		searchFrom: { type: String, default: '' },
		/** Whether the list sits on a white card, with the search on the right of the heading (board conduction/PtDocuments). */
		card: { type: Boolean, default: false },
		/** Whether the lede stands on the right of the heading, on its line (board conduction/PtDocuments 'Facturen' and the count of 'Alle documenten'). */
		ledeBeside: { type: Boolean, default: false },
		/** `table` (the default) or `open-cards`: one card per row whose status a source names in `openStatuses`, with its number, status, amount, description, pay-by date and its `download` (PDF) and `ubl` files (board conduction/PtDocuments 'Facturen'). */
		display: { type: String, default: 'table' },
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
			cardFiles: {},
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
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		pageLocale() {
			return this.mijn?.locale || this.locale
		},

		/**
		 * @return {string} The heading in the page language.
		 * @spec openspec/changes/own-record-list-heading-language/specs/client-documents-overview/spec.md#requirement-the-own-record-list-heading-follows-the-page-language
		 */
		heading() {
			return headingIn(
				{ label: this.label, labels: this.labels },
				this.pageLocale,
			)
		},

		/**
		 * @return {Array<object>} The sources the placement names.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		ownSources() {
			return authoredSources(this.sources, this.pageLocale)
		},

		/**
		 * @return {Array<object>} The table's rows, newest first.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		rows() {
			if (!this.search && !this.searchFrom) {
				return this.allRows.slice(0, rowLimit(this.limit))
			}
			return rowsMatching(this.allRows, this.query).slice(
				0,
				rowLimit(this.limit),
			)
		},

		/**
		 * @return {Array<object>} Every row the sources hold, newest first, before the search and the limit.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-may-search-its-documents-req-cdo-005
		 */
		allRows() {
			return recordRows(this.ownSources, this.store, this.pageLocale)
		},

		/**
		 * @return {boolean} Whether the placement shows one card per open row instead of the table.
		 * @spec openspec/changes/open-invoice-cards/specs/client-documents-overview/spec.md#requirement-a-placement-may-show-each-open-row-as-a-card-req-cdo-015
		 */
		cards() {
			return displayIn(this.display) === 'open-cards'
		},

		/**
		 * @return {Array<object>} The open rows a card display shows, newest first, within the limit.
		 * @spec openspec/changes/open-invoice-cards/specs/client-documents-overview/spec.md#requirement-a-placement-may-show-each-open-row-as-a-card-req-cdo-015
		 */
		cardRows() {
			return openRows(this.allRows).slice(0, rowLimit(this.limit))
		},

		/**
		 * @return {boolean} Whether the table draws an amount column.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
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
		 * @return {boolean} Whether the table draws a pay-by column.
		 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
		 */
		withDueDates() {
			return hasDueDates(this.rows)
		},

		/**
		 * @return {boolean} Whether the table draws a description column.
		 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
		 */
		withDescriptions() {
			return hasDescriptions(this.rows)
		},

		/**
		 * @return {boolean} Whether the table draws a download and share column.
		 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-download-and-share-req-cdo-011
		 */
		withActions() {
			return hasActions(this.rows)
		},

		/**
		 * @return {string} The line under the heading, with the rows counted.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
		 */
		shownLede() {
			return countedLede(
				this.lede,
				this.loading ? 0 : recordCount(this.ownSources, this.store),
			)
		},

		/**
		 * @return {{text: string, action: object|null}} What an empty table says and offers.
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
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

	/**
	 * Listen for a search field elsewhere on the page that narrows this list, then load the rows.
	 *
	 * @return {void}
	 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
	 */
	mounted() {
		this.stopSearch = listenForSearch({
			widget: this.searchFrom,
			handler: (query) => {
				this.query = query
			},
		})
		this.load()
	},

	beforeUnmount() {
		this.stopSearch?.()
	},

	methods: {
		/**
		 * Read every source the visitor's contributions declare.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
		 */
		async load() {
			if (!this.signedIn) {
				return
			}
			this.loading = true
			this.failed = false
			const done = await readSources(this.mijn, this.ownSources)
			Object.assign(this, keptReads(done))
			this.loading = false
			this.cardFiles = await openCardFiles(this)
		},

		/**
		 * @param {{key: string}} row A card row.
		 * @return {{pdf: object|null, ubl: object|null}} The row's released pdf and UBL file, none while they are not read.
		 * @spec openspec/changes/open-invoice-card-files/specs/client-documents-overview/spec.md#requirement-an-open-card-opens-its-released-pdf-and-ubl-file-req-cdo-016
		 */
		filesOf(row) {
			return this.cardFiles[row.key] || { pdf: null, ubl: null }
		},

		/**
		 * Open one of a card's released files through the portal api.
		 *
		 * @param {{key: string}} row The card row.
		 * @param {object} entry The file entry.
		 * @return {Promise<void>}
		 * @spec openspec/changes/open-invoice-card-files/specs/client-documents-overview/spec.md#requirement-an-open-card-opens-its-released-pdf-and-ubl-file-req-cdo-016
		 */
		async openCardFile(row, entry) {
			await downloadCardFile({
				api: this.mijn?.api,
				collections: this.collections,
				row,
				entry,
			})
		},

		/**
		 * Open a paper through the row it hangs on.
		 *
		 * @param {{key: string, paper: {owner: string, entry: object}}} row The row.
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4
		 */
		async download(row) {
			await downloadPaper({
				api: this.mijn?.api,
				collections: this.collections,
				row,
			})
		},

		/**
		 * Follow a row's link inside the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} row The row.
		 * @return {void}
		 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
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

<style scoped>
.nl-own-record-list__actions {
	display: inline-flex;
	gap: var(--utrecht-space-inline-sm, 8px);
	align-items: center;
}

.nl-own-record-list__icon-action {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 36px;
	height: 36px;
	border: 1px solid var(--utrecht-form-control-border-color, currentColor);
	border-radius: var(--utrecht-button-border-radius, 6px);
	text-decoration: none;
}

.nl-own-record-list__icon {
	width: 18px;
	height: 18px;
}

.nl-own-record-list__sr {
	position: absolute;
	width: 1px;
	height: 1px;
	overflow: hidden;
	margin: -1px;
	padding: 0;
	border: 0;
	clip-path: inset(50%);
	white-space: nowrap;
}

/* Board conduction/PtDocuments 'Facturen': each open invoice on its own white card. */
.nl-own-record-list__cards {
	display: grid;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-own-record-list__card {
	padding: var(--utrecht-space-block-md, 1rem) var(--utrecht-space-inline-md, 1rem);
	border: 1px solid var(--nldesign-color-border, CanvasText);
	border-radius: var(--nldesign-website-border-radius, 4px);
	background: var(--nldesign-color-background, Canvas);
}

.nl-own-record-list__card-head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}

.nl-own-record-list__card-title {
	font-weight: 600;
}

.nl-own-record-list__card-amount {
	margin-inline-start: auto;
	font-weight: 600;
}

/* An invoice still to pay: its pay-by date reads in the warning tone. */
.nl-own-record-list__due--warning {
	color: var(--nldesign-color-warning, currentcolor);
	font-weight: 600;
}

/* Board conduction/PtDocumentsPhone: in a narrow box (a phone, a side
   column) each row reads as a card, its name on top and one "label value"
   line per column; the column heads stay for a screen reader only. */
.nl-own-record-list {
	container: nl-own-record-list / inline-size;
}

/* A gap between the table's columns, so a header or a value never runs into the next one
   ('GrootteStatus'); a theme's own table padding wins through the same tokens. */
.nl-own-record-list__table .utrecht-table__cell,
.nl-own-record-list__table .utrecht-table__header-cell {
	padding-inline-end: var(--utrecht-table-cell-padding-inline-end, 1rem);
}

.nl-own-record-list__table .utrecht-table__header-cell {
	padding-inline-end: var(--utrecht-table-header-cell-padding-inline-end, 1rem);
}

.nl-own-record-list__table .utrecht-table__row > :last-child {
	padding-inline-end: 0;
}

/* A theme that pads cells on both sides made the table wider than the card it sits in (the
   Acties column ran past the card's edge at 1440 px): the gap sits at the end of a column only. */
.nl-own-record-list__table .utrecht-table__cell,
.nl-own-record-list__table .utrecht-table__header-cell {
	padding-inline-start: 0;
}

@container nl-own-record-list (max-width: 37.5rem) {
	.nl-own-record-list__table,
	.nl-own-record-list__table .utrecht-table__body,
	.nl-own-record-list__table .utrecht-table__row,
	.nl-own-record-list__table .utrecht-table__cell,
	.nl-own-record-list__table .utrecht-table__header-cell {
		display: block;
	}

	.nl-own-record-list__table .utrecht-table__header {
		position: absolute;
		inline-size: 1px;
		block-size: 1px;
		overflow: hidden;
		clip-path: inset(50%);
		white-space: nowrap;
	}

	.nl-own-record-list__table .utrecht-table__body .utrecht-table__row {
		margin-block-end: var(--utrecht-space-block-sm, 0.5rem);
		padding: var(--utrecht-space-block-sm, 0.5rem)
			var(--utrecht-space-inline-md, 1rem);
		border: 1px solid var(--nldesign-color-border, CanvasText);
		border-radius: var(--nldesign-website-border-radius, 4px);
	}

	.nl-own-record-list__table .utrecht-table__body .utrecht-table__cell,
	.nl-own-record-list__table .utrecht-table__body .utrecht-table__header-cell {
		padding-block: 0.125rem;
		padding-inline: 0;
		border: 0;
		text-align: start;
	}

	.nl-own-record-list__table .utrecht-table__cell[data-label] {
		display: grid;
		grid-template-columns: minmax(6rem, 40%) 1fr;
		gap: var(--utrecht-space-inline-sm, 0.5rem);
	}

	.nl-own-record-list__table .utrecht-table__cell[data-label]::before {
		content: attr(data-label);
		color: var(
			--nldesign-color-text-muted,
			var(--utrecht-color-grey-30, GrayText)
		);
	}

	.nl-own-record-list__table .utrecht-table__cell:empty {
		display: none;
	}
}
</style>
