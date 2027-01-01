<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<p
		v-if="loading"
		class="utrecht-paragraph pq-collection-table__status"
		role="status"
		data-testid="collection-table-loading">
		{{ t('Loading…') }}
	</p>
	<div
		v-else-if="rows.length === 0"
		class="pq-collection-table__empty"
		data-testid="collection-table-empty">
		<p class="utrecht-paragraph">{{ empty.text }}</p>
		<p v-if="empty.action" class="utrecht-paragraph">
			<a
				class="utrecht-link"
				:href="empty.action.href"
				data-testid="collection-table-empty-action">
				{{ empty.action.label }}
			</a>
		</p>
	</div>
	<div v-else class="pq-collection-table__scroll">
		<!-- The sentence the collection declares above its rows (board zuidwaard/PtInvoices). -->
		<p
			v-if="lead !== ''"
			class="utrecht-paragraph pq-collection-table__lead"
			data-testid="collection-table-lead">
			{{ lead }}
		</p>
		<!-- The table drawn as a list (a portal's `display: list`, board
		     zuidwaard/PtInvoices "Al je facturen"): a title and a line, on
		     the right an amount over a status pill. A row opens its record;
		     its actions stay on the record's card. -->
		<!-- With `tiles` the same entries stand as tiles, three to a row
		     (board commonground/PtStart "Gezondheid van je omgeving"): a
		     status mark in the row's tone, the title and its line; the
		     status reads in words for a screen reader. -->
		<ul
			v-if="rowsLayout"
			class="pq-collection-table__list"
			:class="{ 'pq-collection-table__list--tiles': tiles }"
			:aria-labelledby="labelledby || undefined"
			data-testid="collection-list">
			<li
				v-for="(entry, rowIndex) in listEntries"
				:key="keyOf(entry.row, rowIndex)"
				class="pq-collection-table__item"
				:class="{
					'pq-collection-table__item--current': isCurrent(entry.row),
				}"
				:aria-current="isCurrent(entry.row) ? 'true' : undefined"
				data-testid="collection-list-row">
				<span
					v-if="tiles"
					class="pq-collection-table__item-mark"
					:class="`pq-collection-table__item-mark--${entry.tone || 'neutral'}`"
					aria-hidden="true"
					data-testid="collection-tile-mark" />
				<!-- With `rows.numbered` a list row leads with its place in a
				     badge in the row's tone (board commonground/PtStart: Open
				     tickets); the shape is a theme token. -->
				<span
					v-else-if="numbered"
					class="pq-collection-table__item-number"
					:class="`pq-collection-table__item-number--${entry.tone || 'neutral'}`"
					aria-hidden="true"
					data-testid="collection-list-number"
					>{{ rowIndex + 1 }}</span
				>
				<span class="pq-collection-table__item-text">
					<button
						v-if="selectable"
						type="button"
						class="pq-collection-table__item-title pq-collection-table__item-open"
						data-testid="collection-list-open"
						@click="select(entry.row)">
						{{ entry.title || t('Open') }}
					</button>
					<strong v-else class="pq-collection-table__item-title">{{
						entry.title
					}}</strong>
					<span
						v-if="entry.subtitle"
						class="pq-collection-table__item-meta"
						>{{ entry.subtitle }}</span
					>
					<span
						v-if="tiles && entry.status"
						class="sr-only"
						data-testid="collection-tile-status"
						>{{ entry.status }}</span
					>
				</span>
				<span
					v-if="!tiles && (entry.amount || entry.status)"
					class="pq-collection-table__item-end">
					<strong
						v-if="entry.amount"
						class="pq-collection-table__item-amount"
						>{{ entry.amount }}</strong
					>
					<DataBadge
						v-if="entry.status"
						:text="entry.status"
						:state="entry.tone" />
				</span>
			</li>
		</ul>
		<!-- The table roles are named because a narrow box draws the rows as
		     blocks, and a display change can drop a table's semantics. -->
		<table
			v-else
			class="utrecht-table pq-collection-table"
			role="table"
			:aria-labelledby="labelledby || undefined"
			data-testid="collection-table">
			<thead class="utrecht-table__header" role="rowgroup">
				<tr class="utrecht-table__row" role="row">
					<template v-for="column in columns">
						<th
							v-if="column.render !== 'open'"
							:key="column.field"
							scope="col"
							role="columnheader"
							class="utrecht-table__header-cell"
							:class="{
								'utrecht-table__header-cell--numeric-column':
									isAmount(column),
							}">
							{{ column.label }}
						</th>
						<!-- An open column's heading is for screen readers
						     only (board commonground/PtInvoices draws none). -->
						<th
							v-else
							:key="column.field"
							scope="col"
							role="columnheader"
							class="utrecht-table__header-cell">
							<span class="sr-only">{{ column.label }}</span>
						</th>
					</template>
					<th
						v-if="actions.length > 0"
						scope="col"
						role="columnheader"
						class="utrecht-table__header-cell">
						{{ t('Actions') }}
					</th>
				</tr>
			</thead>
			<tbody class="utrecht-table__body" role="rowgroup">
				<!-- The row click stays as a mouse convenience; the keyboard
				     path is the button in the first cell (WCAG 2.1.1,
				     portaliq#722). Enter and Space on a button fire its click,
				     and Tab reaches it. -->
				<tr
					v-for="(row, rowIndex) in rows"
					:key="keyOf(row, rowIndex)"
					class="utrecht-table__row"
					role="row"
					:class="{
						'pq-collection-table__row--selectable': selectable,
						'pq-collection-table__row--current': isCurrent(row),
					}"
					:aria-current="isCurrent(row) ? 'true' : undefined"
					:aria-busy="isBusy(row) ? 'true' : undefined"
					data-testid="collection-table-row"
					@click="selectable ? select(row) : undefined">
					<td
						v-for="(column, columnIndex) in rowColumns(row)"
						:key="column.field"
						role="cell"
						:data-label="columnIndex === 0 ? '' : column.label"
						class="utrecht-table__cell"
						:class="{
							'pq-collection-table__cell--moment':
								column.render === 'date'
								|| column.render === 'datetime',
							'utrecht-table__cell--numeric-column utrecht-table__cell--numeric-data':
								isAmount(column),
							'pq-collection-table__cell--strong':
								column.emphasis === 'strong',
						}">
						<button
							v-if="selectable && columnIndex === 0"
							type="button"
							class="utrecht-button utrecht-button--subtle pq-collection-table__select"
							data-testid="collection-table-select"
							@click.stop="select(row)">
							{{ cellText(row, column) || t('Open') }}
						</button>
						<span
							v-else-if="
								column.render === 'badge'
								&& cellText(row, column) !== ''
							"
							class="utrecht-badge-status pq-collection-table__badge"
							:class="`pq-collection-table__badge--${badge(row, column)}`"
							:style="badgeLook(row, column)">
							{{ cellText(row, column) }}
						</span>
						<!-- A person's name with its initials (render `user`, board
						     conduction/PtTickets 'Behandelaar'). The mark is decorative. -->
						<span
							v-else-if="
								column.render === 'user'
								&& cellText(row, column) !== ''
							"
							class="pq-collection-table__person"
							data-testid="collection-table-person">
							<span
								v-if="initialsOf(row, column.field) !== ''"
								class="pq-collection-table__initials"
								aria-hidden="true"
								>{{ initialsOf(row, column.field) }}</span
							>
							{{ cellText(row, column) }}
						</span>
						<MeterValue
							v-else-if="column.render === 'meter'"
							:value="fieldValue(row, column.field)"
							:label="column.label || ''"
							:locale="locale"
							compact />
						<QrValue
							v-else-if="column.render === 'qr'"
							:value="String(fieldValue(row, column.field) ?? '')"
							:column="column"
							compact
							:open="openQr === qrKey(row, column)"
							:locale="locale"
							@toggle="toggleQr(row, column)" />
						<!-- One word that opens the row, like its first cell
						     (board commonground/PtInvoices "pdf · UBL": the
						     papers are on the record's detail). -->
						<button
							v-else-if="
								column.render === 'open' && selectable && column.word
							"
							type="button"
							class="utrecht-button utrecht-button--subtle pq-collection-table__open"
							:aria-label="openLabel(row, column)"
							data-testid="collection-table-open"
							@click.stop="select(row)">
							{{ column.word }}
						</button>
						<template v-else-if="column.render === 'open'" />
						<a
							v-else-if="
								column.render === 'link' && href(row, column) !== ''
							"
							class="utrecht-link"
							:href="href(row, column)">
							{{ column.linkLabel || cellText(row, column) }}
						</a>
						<template v-else>
							{{ cellText(row, column) }}
						</template>
						<!-- The line under a row's first cell, from the table's
						     `rows.subtitleTemplate` (board conduction/PtTickets:
						     "T-2026-0871 · OpenCatalogi" under the ticket's title). -->
						<span
							v-if="columnIndex === 0 && cellLineOf(row) !== ''"
							class="pq-collection-table__cell-line"
							data-testid="collection-table-cell-line"
							>{{ cellLineOf(row) }}</span
						>
					</td>
					<td
						v-if="actions.length > 0"
						role="cell"
						data-label=""
						class="utrecht-table__cell pq-collection-table__actions">
						<button
							v-for="action in actionsFor(row)"
							:key="action.id"
							type="button"
							class="utrecht-button utrecht-button--secondary-action pq-collection-table__action"
							:disabled="isBusy(row)"
							data-testid="collection-table-action"
							@click.stop="rowAction(action, row)">
							{{ action.label || action.id }}
						</button>
						<!-- Where an action is not offered on this row, the reason the
						     contribution gives (case-actions-row-inputs-and-conditions). -->
						<span
							v-for="reason in reasonsFor(row)"
							:key="reason.id"
							class="pq-collection-table__reason"
							data-testid="collection-table-reason">
							{{ reason.text }}
						</span>
					</td>
				</tr>
			</tbody>
		</table>
		<!-- The sums the collection declares, under its rows (board zuidwaard/PtInvoices). -->
		<dl
			v-if="sums.length > 0"
			class="pq-collection-table__sums"
			data-testid="collection-table-sums">
			<div
				v-for="(sum, i) in sums"
				:key="i"
				class="pq-collection-table__sum"
				data-testid="collection-table-sum">
				<dt>{{ sum.label }}</dt>
				<dd>{{ sum.text }}</dd>
			</div>
		</dl>
	</div>
</template>

<script>
import DataBadge from '../mijn/DataBadge.vue'
import MeterValue from './MeterValue.vue'
import QrValue from './QrValue.vue'
import { unavailableReason } from '../../../shared/rowAction.js'
import {
	amountOf,
	initialsOf as nameInitials,
	statusText,
	subtitleOf,
	titled,
	toneOf,
} from '../mijn/displays.js'
import { badgeTypography } from './badgeTypography.js'
import {
	badgeModifier,
	columnValue,
	deriveColumns,
	fieldValue,
	formatCell,
	rowColumn,
	rowIdOf,
	safeHref,
} from './cells.js'
import { emptyState } from './emptyState.js'
import { collectionLead } from './lead.js'
import { collectionSums } from './sums.js'

/**
 * One collection's rows as a table (slice b, b2).
 *
 * Columns follow the app's declared `columns` with their labels and `render`
 * formatter, else the fields the rows carry, written as words. The rows are
 * already scoped to the resident and projected by the server, so a column
 * naming a field that was projected away renders blank, never leaks.
 *
 * Each row opens through a real button in its first cell, so a keyboard user
 * reaches every row with Tab. The open row carries `aria-current`. Row action
 * buttons show on the rows `offers` names, and are disabled on the row whose
 * action is running.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-collection-table-must-follow-the-declared-columns-req-srp-015
 */
export default {
	name: 'CollectionTable',

	components: { DataBadge, MeterValue, QrValue },

	props: {
		/** The collection: `id`, `kind`, `columns`. */
		collection: { type: Object, required: true },
		/** Its rows. */
		objects: { type: Array, default: () => [] },
		/** The rows the lead counts, before tabs, search and paging; the rows on screen without it. */
		leadRows: { type: Array, default: null },
		/** Whether the rows are still loading. */
		loading: { type: Boolean, default: false },
		/** Whether a row can be opened; the table emits `select` then. */
		selectable: { type: Boolean, default: false },
		/** The open row. */
		selectedRow: { type: Object, default: null },
		/** The row actions the buttons offer. */
		rowActions: { type: Array, default: () => [] },
		/** `(action, row) => boolean`: whether a row offers an action. */
		offers: { type: Function, default: null },
		/** The id of the row whose action is running. */
		busyRow: { type: [String, Number], default: null },
		/** The id of the heading that names the table. */
		labelledby: { type: String, default: '' },
		/** The translator. */
		t: { type: Function, required: true },
		/** The language. */
		locale: { type: String, default: 'nl' },
		/**
		 * How the rows read as a list (a portal's `display: list`):
		 * `{titleTemplate, subtitleTemplate, subtitleTemplates, amountField,
		 * statusField, statusTones}`. Null draws the table.
		 */
		rowsLayout: { type: Object, default: null },
		/** Draw the list as tiles, three to a row (a portal's `display: tiles`). */
		tiles: { type: Boolean, default: false },
		/**
		 * How the table's rows read under their first cell, when drawn as a
		 * table: `{subtitleTemplate, subtitleTemplates}`. Null draws no line.
		 */
		cellLine: { type: Object, default: null },
	},

	emits: ['select', 'rowAction'],

	data() {
		return { openQr: '' }
	},

	computed: {
		/**
		 * What the table says without rows: the collection's own sentence and action, else a calm default.
		 *
		 * @return {{text: string, action: ({label: string, href: string}|null)}}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		empty() {
			return emptyState(this.collection, this.t)
		},

		/**
		 * Whether a list's rows lead with their place (`rows.numbered`).
		 *
		 * @return {boolean}
		 * @spec openspec/changes/archive/2026-12-26-list-row-numbers/specs/portal-contribution-contract/spec.md#requirement-a-list-may-number-its-rows
		 */
		numbered() {
			return this.rowsLayout?.numbered === true
		},

		/**
		 * The rows as list entries: title (else the first column's text), the
		 * line under it, the amount and the status in words with its tone.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
		 */
		listEntries() {
			const layout = this.rowsLayout || {}
			const first = this.columns[0]
			return this.objects.map((row) => ({
				row,
				title:
					titled(row, layout, this.collection, this.locale)
					|| (first ? this.cellText(row, first) : ''),
				subtitle: subtitleOf(row, layout, this.collection, this.locale),
				amount: amountOf(row, layout, this.locale),
				status: layout.statusField
					? statusText(row, layout, this.collection, this.locale)
					: '',
				tone: toneOf(row, layout),
			}))
		},

		/**
		 * The collection's sums over the rows on screen.
		 *
		 * @return {Array<{label: string, text: string}>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
		 */
		sums() {
			return collectionSums(this.collection, this.objects, {
				locale: this.locale,
				t: this.t,
			})
		},

		/**
		 * The collection's sentence about its rows (`leadRows`, else the rows
		 * on screen), or ''.
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
		 */
		lead() {
			return collectionLead(this.collection, this.leadRows ?? this.objects, {
				locale: this.locale,
				t: this.t,
			})
		},

		rows() {
			return Array.isArray(this.objects) ? this.objects : []
		},

		columns() {
			return deriveColumns(this.collection, this.rows)
		},

		actions() {
			return Array.isArray(this.rowActions) ? this.rowActions : []
		},

		selectedId() {
			return rowIdOf(this.selectedRow)
		},
	},

	methods: {
		/**
		 * The columns as this row reads them, with its case type's settings.
		 *
		 * @param {object} row The row.
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-case-row-reads-with-its-case-types-columns
		 */
		rowColumns(row) {
			return this.columns.map((column) => rowColumn(column, row))
		},

		/**
		 * The line under a row's first cell, or '' without a template or when
		 * a field it names has no value.
		 *
		 * @param {object} row The row.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-draw-a-line-under-its-first-cell
		 */
		cellLineOf(row) {
			if (!this.cellLine) {
				return ''
			}
			return subtitleOf(row, this.cellLine, this.collection, this.locale)
		},

		keyOf(row, index) {
			return rowIdOf(row) || `row-${index}`
		},

		/**
		 * Whether a column holds amounts (`render: currency`): its cells and its
		 * heading stand right, in figures of one width, so the amounts line up
		 * (board commonground/PtInvoices "Bedrag (zonder btw)").
		 *
		 * @param {object} column The column.
		 * @return {boolean} Whether it holds amounts.
		 * @spec openspec/changes/table-amounts-right/specs/portal-contribution-contract/spec.md#requirement-a-table-column-of-amounts-stands-right
		 */
		isAmount(column) {
			return column?.render === 'currency'
		},

		isCurrent(row) {
			return this.selectedId !== undefined && this.selectedId === rowIdOf(row)
		},

		isBusy(row) {
			return (
				this.busyRow !== null
				&& this.busyRow !== undefined
				&& this.busyRow === rowIdOf(row)
			)
		},

		/**
		 * @param {object} row A row.
		 * @param {object} column A `qr` column.
		 * @return {string} The key of that cell, to open one code at a time.
		 * @spec openspec/specs/portal-contribution-contract/spec.md
		 */
		qrKey(row, column) {
			return `${rowIdOf(row)}:${column.field}`
		},

		/**
		 * Open this cell's code, or close it when it is the open one; opening one closes the other.
		 *
		 * @param {object} row A row.
		 * @param {object} column A `qr` column.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md
		 */
		fieldValue,

		toggleQr(row, column) {
			const key = this.qrKey(row, column)
			this.openQr = this.openQr === key ? '' : key
		},

		/**
		 * The initials of the name in a `user` cell: "JB" for Jules Bakker.
		 *
		 * @param {object} row The row.
		 * @param {string} field The field that holds the name.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-user-column-may-show-the-persons-initials-beside-the-name
		 */
		initialsOf(row, field) {
			return nameInitials(row, field)
		},

		/**
		 * An open cell's name for a screen reader: its word and the row's
		 * first cell, so each row's button says which row it opens.
		 *
		 * @param {object} row The row.
		 * @param {object} column The open column.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-open-its-row-with-one-word
		 */
		openLabel(row, column) {
			const first = this.columns[0]
			const name = first && first !== column ? this.cellText(row, first) : ''
			return name ? `${column.word}, ${name}` : column.word
		},

		/**
		 * A cell's text, its column's field read from the row (an envelope moment too).
		 *
		 * @param {object} row The row.
		 * @param {object} column The column.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
		 */
		cellText(row, column) {
			return formatCell(columnValue(row, column), column.render, {
				locale: this.locale,
				t: this.t,
				valueLabels: column.valueLabels,
			})
		},

		/**
		 * A badge cell's tone, from its column's field.
		 *
		 * @param {object} row The row.
		 * @param {object} column The column.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
		 */
		badge(row, column) {
			return badgeModifier(fieldValue(row, column.field))
		},

		/**
		 * A badge cell's look from the set's tokens: the colour of its mark
		 * by value (`--nldesign-website-table-badge-<value>-color`, board
		 * conduction/PtTickets: P1 red, P2 orange) and whether its column
		 * draws it as a pill (`--nldesign-website-table-badge-<field>-border-width`),
		 * and the pill's fill and words by value (`-<value>-background`,
		 * `-<value>-text-color`, board commonground/PtInvoices: "Betaald" green
		 * on pale green). Unset tokens leave the badge as it was.
		 *
		 * @param {object} row The row.
		 * @param {object} column The column.
		 * @return {Record<string, string>} The custom properties.
		 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
		 */
		badgeLook(row, column) {
			const value = this.badge(row, column)
			const field = badgeModifier(column.field)
			return {
				'--pq-badge-tone': `var(--nldesign-website-table-badge-${value}-color, currentColor)`,
				'--pq-badge-pill-border-width': `var(--nldesign-website-table-badge-${field}-border-width, 0)`,
				'--pq-badge-pill-padding': `var(--nldesign-website-table-badge-${field}-padding-inline, 0)`,
				'--pq-badge-fill': `var(--nldesign-website-table-badge-${value}-background, transparent)`,
				'--pq-badge-text': `var(--nldesign-website-table-badge-${value}-text-color, currentColor)`,
				...badgeTypography(field),
			}
		},

		/**
		 * The link of a `link` cell: the column's own value, or the value of
		 * `hrefField` when the column names one, so the text and the address
		 * may come from two fields ("Groen dak", `/besluit/1`).
		 *
		 * @param {object} row A row.
		 * @param {object} column A `link` column.
		 * @return {string} A site path or an http(s) address, or ''.
		 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t3
		 */
		href(row, column) {
			return safeHref(row?.[column.hrefField || column.field])
		},

		actionsFor(row) {
			return this.actions.filter(
				(action) => !this.offers || this.offers(action, row),
			)
		},

		/**
		 * @param {object} row A row.
		 * @return {Array<{id: string, text: string}>} The reasons its actions are not offered.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-can-be-offered-on-some-rows-only-req-rai-004
		 */
		reasonsFor(row) {
			const out = []
			for (const action of this.actions) {
				if (this.offers && !this.offers(action, row)) {
					const text = unavailableReason(action, row)
					if (text !== '') {
						out.push({ id: action.id, text })
					}
				}
			}
			return out
		},

		select(row) {
			this.$emit('select', row)
		},

		rowAction(action, row) {
			this.$emit('rowAction', action, row)
		},
	},
}
</script>

<style scoped>
.pq-collection-table__list {
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-collection-table__item {
	display: flex;
	align-items: flex-start;
	gap: 0.75rem;
	padding-block: 0.75rem;
}

.pq-collection-table__item + .pq-collection-table__item {
	border-block-start: 1px solid var(--color-border, #e4e6ea);
}

.pq-collection-table__list--tiles {
	display: grid;
	grid-template-columns: repeat(3, minmax(0, 1fr));
	gap: 1rem;
}

.pq-collection-table__list--tiles .pq-collection-table__item {
	padding: 0.75rem;
	border: 1px solid var(--color-border, #e4e6ea);
	/* A set may round its tiles less than its cards (board
	   commonground/PtStart: 6px tiles inside 12px cards). */
	border-radius: var(
		--nldesign-website-collection-tile-border-radius,
		var(--utrecht-border-radius-md, 6px)
	);
	font-size: 0.875rem;
}

.pq-collection-table__list--tiles
	.pq-collection-table__item
	+ .pq-collection-table__item {
	border-block-start: 1px solid var(--color-border, #e4e6ea);
}

@media (max-width: 767px) {
	.pq-collection-table__list--tiles {
		grid-template-columns: minmax(0, 1fr);
	}
}

.pq-collection-table__item-number {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: 1.625rem;
	block-size: 1.625rem;
	border-radius: var(--nldesign-website-collection-list-number-radius, 50%);
	clip-path: var(--nldesign-website-collection-list-number-clip-path, none);
	background: var(--nldesign-color-primary, #143462);
	color: var(--nldesign-color-primary-inverse, #ffffff);
	font-size: 0.6875rem;
	font-weight: 800;
	line-height: 1;
}

.pq-collection-table__item-number--warning {
	background: var(
		--nldesign-website-collection-list-number-warning-background,
		#f6ad00
	);
	color: var(--nldesign-website-collection-list-number-warning-color, #143462);
}

.pq-collection-table__item-mark {
	flex: none;
	inline-size: var(--nldesign-website-collection-tile-mark-size, 0.625rem);
	block-size: var(--nldesign-website-collection-tile-mark-size, 0.625rem);
	margin-block-start: var(
		--nldesign-website-collection-tile-mark-offset,
		0.375rem
	);
	/* A set may size and place the mark (board commonground/PtStart: an
	   8px diamond 2px below the title's top, so a tile's content starts
	   33px in: 1px edge, 12px padding, 8px mark, 12px gap). */
	/* A set may draw the mark in its own shape (board commonground/PtStart:
	   the house diamond). */
	border-radius: var(--nldesign-website-collection-tile-mark-radius, 50%);
	clip-path: var(--nldesign-website-collection-tile-mark-clip-path, none);
	background-color: var(--nldesign-color-text-muted, #6b6b6b);
}

.pq-collection-table__item-mark--success {
	background-color: var(
		--utrecht-data-badge-success-background-color,
		var(--color-success, #1a7f37)
	);
}

.pq-collection-table__item-mark--warning {
	background-color: var(
		--utrecht-data-badge-warning-background-color,
		var(--color-warning, #9a3412)
	);
}

.pq-collection-table__item-mark--error {
	background-color: var(
		--utrecht-data-badge-error-background-color,
		var(--color-error, #c00)
	);
}

.pq-collection-table__item--current {
	padding-inline: 0.75rem;
	background-color: var(
		--utrecht-table-row-selected-background-color,
		var(--nldesign-color-primary-light, Highlight)
	);
	color: var(--utrecht-table-row-selected-color, inherit);
}

.pq-collection-table__item-text {
	display: flex;
	flex: 1;
	flex-direction: column;
	gap: 2px;
	min-inline-size: 0;
}

.pq-collection-table__item-title {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-collection-table__item-open {
	padding: 0;
	border: 0;
	background: none;
	color: inherit;
	font: inherit;
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
	text-align: start;
	cursor: pointer;
}

.pq-collection-table__item-open:hover,
.pq-collection-table__item-open:focus-visible {
	text-decoration: underline;
}

.pq-collection-table__item-meta {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.875rem;
}

.pq-collection-table__item-end {
	display: flex;
	flex: none;
	flex-direction: column;
	align-items: flex-end;
	gap: 4px;
}

.pq-collection-table__item-amount {
	font-variant-numeric: tabular-nums;
	white-space: nowrap;
}

.pq-collection-table__lead {
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
}

.pq-collection-table__sums {
	margin: var(--utrecht-space-block-sm, 0.5rem) 0 0;
}

.pq-collection-table__sum {
	display: flex;
	justify-content: space-between;
	gap: var(--utrecht-space-inline-md, 1rem);
	padding-block: 0.25rem;
}

.pq-collection-table__sum:first-child {
	border-block-start: 1px solid var(--color-border, #e4e6ea);
	padding-block-start: 0.5rem;
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-collection-table__sum dd {
	margin: 0;
	font-variant-numeric: tabular-nums;
	white-space: nowrap;
}

.pq-collection-table__scroll {
	overflow-x: auto;
	container: pq-collection-table / inline-size;
	/*
	 * On a tinted page ground the board draws the table as a card
	 * (conduction/PtTickets): a set gives it ground, border and radius.
	 * Unset, the table sits on the page as before.
	 */
	border: var(--nldesign-website-collection-table-border-width, 0) solid
		var(--nldesign-website-collection-table-border-color, transparent);
	border-radius: var(--nldesign-website-collection-table-border-radius, 0);
	background: var(--nldesign-website-collection-table-background, transparent);
}

.pq-collection-table__scroll > .pq-collection-table__lead {
	padding-inline: var(--nldesign-website-collection-table-padding-inline, 0);
}

.pq-collection-table {
	inline-size: 100%;
}

/* In a narrow table (a phone) the cells stay apart and a long word breaks
   instead of running into the next column. */
.pq-collection-table .utrecht-table__header-cell,
.pq-collection-table .utrecht-table__cell {
	padding-inline-end: var(--utrecht-space-inline-sm, 0.5rem);
	overflow-wrap: anywhere;
}

/* A header cell centres by browser default; the values below it start at the
   inline edge, so the label sat over the gap between two columns. */
.pq-collection-table .utrecht-table__header-cell {
	text-align: start;
}

.pq-collection-table__row--selectable {
	cursor: pointer;
}

.pq-collection-table__row--current {
	background-color: var(
		--utrecht-table-row-selected-background-color,
		var(--nldesign-color-primary-light, Highlight)
	);
	color: var(--utrecht-table-row-selected-color, inherit);
}

.pq-collection-table__person {
	display: inline-flex;
	align-items: center;
	gap: 0.5rem;
}

.pq-collection-table__initials {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-table-initials-size, 1.75rem);
	block-size: var(--nldesign-website-table-initials-size, 1.75rem);
	border-radius: var(--nldesign-website-table-initials-radius, 50%);
	background: var(
		--nldesign-color-primary-light,
		var(--utrecht-color-grey-90, transparent)
	);
	color: var(
		--nldesign-color-primary-hover,
		var(--utrecht-document-color, CanvasText)
	);
	font-size: 0.75rem;
	font-weight: 700;
}

.pq-collection-table__select {
	text-align: start;
}

/* An open cell reads as a link and stays on one line. */
.pq-collection-table__open {
	font-weight: 700;
	white-space: nowrap;
	text-decoration: underline;
}

/* The line under a row's first cell reads as the list's meta line. */
.pq-collection-table__cell-line {
	display: block;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.875rem;
}

/* Amounts stand right in figures of one width, so they line up under their
   heading (board commonground/PtInvoices). */
.pq-collection-table .utrecht-table__header-cell--numeric-column,
.pq-collection-table .utrecht-table__cell--numeric-column {
	text-align: end;
	white-space: nowrap;
}

.pq-collection-table .utrecht-table__cell--numeric-data {
	font-variant-numeric: lining-nums tabular-nums;
}

/* A date reads on one line; it wrapped at the hyphen ("15-12-" over "2026")
   in a narrow column. */
.pq-collection-table .utrecht-table__cell.pq-collection-table__cell--moment {
	white-space: nowrap;
}

.pq-collection-table__actions {
	white-space: nowrap;
}

.pq-collection-table__action + .pq-collection-table__action {
	margin-inline-start: var(--utrecht-space-inline-sm, 0.5rem);
}

/* A set draws the row height of its board (conduction/PtTickets: 119px); a
   cell's height is a floor, so unset the rows keep their natural height. */
.pq-collection-table .utrecht-table__body .utrecht-table__cell {
	block-size: var(--nldesign-website-table-row-block-size, auto);
}

/* A set draws the cell metrics of its board (conduction/PtTickets: 18px text
   lines, 14px above a body cell, a 10px head, a tinted body cell); each is
   unset by default, so other sets keep the library look. */
.pq-collection-table .utrecht-table__header-cell {
	padding-block: var(--nldesign-website-table-head-padding-block, revert-layer);
	line-height: var(--nldesign-website-table-line-height, inherit);
}

.pq-collection-table .utrecht-table__body .utrecht-table__cell {
	padding-block-start: var(
		--nldesign-website-table-cell-padding-block-start,
		revert-layer
	);
	line-height: var(--nldesign-website-table-line-height, inherit);
	background-color: var(--nldesign-website-table-cell-background, revert-layer);
}

/* A cell holding a list reads one value per line (cells.js joins with a
   line break; array-cells-one-line-per-item). */
.pq-collection-table .utrecht-table__cell {
	white-space: pre-line;
}

/* In a narrow box (a phone, a side column) each row reads as a block: its
   name on top, then one "label value" line per column, then its actions; the
   column heads stay for a screen reader only. */
@container pq-collection-table (max-width: 30rem) {
	.pq-collection-table,
	.pq-collection-table .utrecht-table__body,
	.pq-collection-table .utrecht-table__row,
	.pq-collection-table .utrecht-table__cell {
		display: block;
	}

	.pq-collection-table .utrecht-table__header {
		position: absolute;
		inline-size: 1px;
		block-size: 1px;
		overflow: hidden;
		clip-path: inset(50%);
		white-space: nowrap;
	}

	.pq-collection-table .utrecht-table__body .utrecht-table__row {
		padding-block: var(--utrecht-space-block-sm, 0.5rem);
		border-block-end: 1px solid var(--color-border, #e4e6ea);
	}

	.pq-collection-table .utrecht-table__body .utrecht-table__cell {
		padding-block: 0.125rem;
		padding-inline: 0;
		border: 0;
	}

	.pq-collection-table .utrecht-table__cell[data-label]:not([data-label='']) {
		display: grid;
		grid-template-columns: minmax(6rem, 40%) 1fr;
		gap: var(--utrecht-space-inline-sm, 0.5rem);
	}

	.pq-collection-table
		.utrecht-table__cell[data-label]:not([data-label=''])::before {
		content: attr(data-label);
		color: var(--color-text-maxcontrast, #545454);
	}

	.pq-collection-table .utrecht-table__cell:empty {
		display: none;
	}

	/* As label-and-value rows an amount reads after its label, at the start. */
	.pq-collection-table .utrecht-table__cell--numeric-column {
		text-align: start;
	}

	.pq-collection-table__actions {
		white-space: normal;
		padding-block-start: var(--utrecht-space-block-sm, 0.5rem);
	}
}

/* A badge's mark and pill (board conduction/PtTickets: a small hexagon in
   the value's colour, the priority in an outlined pill). Size, shape and
   pill are tokens; unset, the badge reads as plain text as before. */
.pq-collection-table__badge {
	display: inline-flex;
	align-items: center;
	justify-self: start;
	inline-size: fit-content;
	gap: var(--nldesign-website-table-badge-gap, 0);
	padding-block: var(--nldesign-website-table-badge-padding-block, 0);
	padding-inline: var(--pq-badge-pill-padding, 0);
	border: var(--pq-badge-pill-border-width, 0) solid
		var(--nldesign-website-table-badge-border-color, currentColor);
	border-radius: var(--nldesign-website-table-badge-border-radius, 0);
	background-color: var(--pq-badge-fill, transparent);
	color: var(--pq-badge-text, currentColor);
	font-family: var(--pq-badge-font-family, inherit);
	font-size: var(--pq-badge-font-size, inherit);
	font-weight: var(--pq-badge-font-weight, inherit);
	letter-spacing: var(--pq-badge-letter-spacing, normal);
	text-transform: var(--pq-badge-text-transform, none);
}

.pq-collection-table__badge::before {
	content: '';
	flex: 0 0 auto;
	inline-size: var(--nldesign-website-table-badge-mark-size, 0);
	block-size: var(--nldesign-website-table-badge-mark-block-size, 0);
	clip-path: var(--nldesign-website-table-badge-mark-clip-path, none);
	background-color: var(--pq-badge-tone, currentColor);
}
</style>
