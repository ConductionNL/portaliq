<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<p
		v-if="!row && !quietWhenEmpty"
		class="utrecht-paragraph pq-detail__empty"
		data-testid="detail-card-empty">
		<em>{{ t('Select an item.') }}</em>
	</p>
	<div
		v-else-if="row"
		class="pq-detail"
		:class="`pq-detail--${layout}`"
		data-testid="detail-card">
		<p v-if="notice" class="utrecht-paragraph pq-detail__notice" role="status">
			{{ notice }}
		</p>
		<!-- A heading over the facts when the block names one
		     (zuiddrecht-resident-pages-match-the-boards). -->
		<component
			:is="`h${level}`"
			v-if="label"
			class="utrecht-heading-3 pq-detail__label"
			data-testid="detail-card-label">
			{{ label }}
		</component>
		<!-- The fields as a description list (site-mijn-omgeving-components
		     REQ-SMO-005, design D2). -->
		<DescriptionList :items="facts" itemTestid="detail-card-field">
			<!-- A `qr` field draws its code in full (link-field-qr-code). -->
			<template
				v-for="field in qrFields"
				:key="field.field"
				#[`value-${field.field}`]>
				<QrValue
					:value="String(detailRow[field.field] ?? '')"
					:column="field"
					:locale="locale" />
			</template>
			<!-- A consent the resident turns on or off here: a switch that
			     runs the block's update action for that state (board
			     zuidwaard/PtAccount, Machtigingen en toestemmingen). -->
			<template
				v-for="entry in switchesHere"
				:key="`switch-${entry.field}`"
				#[`value-${entry.field}`]>
				<button
					type="button"
					role="switch"
					class="pq-detail__switch"
					:class="{ 'pq-detail__switch--on': isOn(entry.field) }"
					:aria-checked="isOn(entry.field) ? 'true' : 'false'"
					:aria-label="labelOf(entry.field)"
					:disabled="switching === entry.field"
					data-testid="detail-card-switch"
					@click="flip(entry)">
					<span class="pq-detail__switch-track" aria-hidden="true" />
				</button>
			</template>
		</DescriptionList>

		<!-- A field of lines reads as a table with its totals under it
		     (board zuidwaard/PtInvoices). -->
		<div
			v-for="table in lineTables"
			:key="table.field"
			class="pq-detail__lines"
			data-testid="detail-card-lines">
			<h3 v-if="table.label" class="utrecht-heading-4">
				{{ table.label }}
			</h3>
			<table class="utrecht-table pq-detail__lines-table">
				<thead class="utrecht-table__header">
					<tr class="utrecht-table__row">
						<th
							v-for="(column, c) in table.columns"
							:key="column.field"
							scope="col"
							class="utrecht-table__header-cell"
							:class="{ 'pq-detail__num': c > 0 && column.render !== 'text' }">
							{{ column.label }}
						</th>
					</tr>
				</thead>
				<tbody class="utrecht-table__body">
					<tr
						v-for="(cells, r) in table.rows"
						:key="r"
						class="utrecht-table__row"
						data-testid="detail-card-line">
						<td
							v-for="(cell, c) in cells"
							:key="c"
							class="utrecht-table__cell"
							:class="{ 'pq-detail__num': c > 0 && table.columns[c].render !== 'text' }">
							{{ cell }}
						</td>
					</tr>
				</tbody>
			</table>
			<dl v-if="table.totals.length > 0" class="pq-detail__totals">
				<div
					v-for="(total, i) in table.totals"
					:key="i"
					class="pq-detail__total"
					:class="{ 'pq-detail__total--emphasis': total.emphasis }"
					data-testid="detail-card-total">
					<dt>{{ total.label }}</dt>
					<dd class="pq-detail__num">
						{{ total.text }}
					</dd>
				</div>
			</dl>
		</div>

		<!-- Notes the collection declares under the record, filled from it
		     (board zuidwaard/PtInvoices: how to transfer an open invoice). -->
		<section
			v-for="(note, i) in notes"
			:key="`note-${i}`"
			class="pq-detail__note"
			data-testid="detail-card-note">
			<h3 v-if="note.label" class="utrecht-heading-4">
				{{ note.label }}
			</h3>
			<p class="utrecht-paragraph">
				{{ note.text }}
			</p>
		</section>

		<!-- The record as a PDF, when its collection opted in (cases-export-own-data-pdf). -->
		<PdfDownloadButton
			v-if="collection.exportPdf === true"
			:id="rowId"
			:collection="collection"
			:api="api"
			:locale="locale" />

		<div
			v-if="collection.filesUpload === true && api"
			class="pq-detail__upload"
			data-testid="detail-card-upload">
			<label class="utrecht-form-label" :for="uploadId">{{
				t('Add an attachment')
			}}</label>
			<input
				:id="uploadId"
				ref="upload"
				class="pq-detail__upload-input"
				type="file"
				:disabled="upload.busy"
				@change="onUpload" />
			<p v-if="upload.busy" class="utrecht-paragraph" role="status">
				{{ t('Loading…') }}
			</p>
			<p v-if="upload.message" class="utrecht-paragraph" role="status">
				{{ upload.message }}
			</p>
		</div>

		<div
			v-if="collection.filesDownload === true && api && files.length > 0"
			class="pq-detail__files"
			data-testid="detail-card-files">
			<h3 class="utrecht-heading-4">
				{{ t('Attachments') }}
			</h3>
			<ul class="utrecht-unordered-list">
				<li
					v-for="file in files"
					:key="file.id"
					class="utrecht-unordered-list__item">
					<button
						type="button"
						class="utrecht-button utrecht-button--subtle"
						:disabled="download.busyId === file.id"
						data-testid="detail-card-download"
						@click="onDownload(file)">
						{{ file.name || t('File {id}', { id: file.id }) }}
					</button>
				</li>
			</ul>
			<p v-if="download.message" class="utrecht-paragraph" role="status">
				{{ download.message }}
			</p>
		</div>

		<SlotHost
			v-if="proposeAction && api"
			name="proposals"
			:action="proposeAction"
			:row="detailRow"
			:api="api"
			:t="t"
			:locale="locale" />

		<ItemList
			v-if="collection.itemList && api"
			:collection="collection"
			:row="detailRow"
			:api="api"
			:t="t" />

		<SlotHost
			name="attachedActions"
			:collection="collection"
			:row="detailRow"
			:api="api"
			:t="t"
			:locale="locale" />

		<TimelineList
			v-if="collection.timeline && timeline !== false && showTimeline"
			:label="collection.timeline.label || ''"
			:entries="timeline ? timeline.entries || [] : null"
			:t="t"
			:locale="locale" />
	</div>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import DescriptionList from '../mijn/DescriptionList.vue'
import ItemList from './ItemList.vue'
import QrValue from './QrValue.vue'
import SlotHost from './SlotHost.vue'
import TimelineList from './TimelineList.vue'
import { rowNotice } from '../../../shared/rowAction.js'
import { detailFields, formatCell, rowIdOf, templated } from './cells.js'
import { detailNotes } from './detailNotes.js'
import { isLineFieldOf, lineTable } from './lineTable.js'

let uploadCounter = 0

/**
 * The file a change event chose, if any.
 *
 * @param {Event} event The change event.
 * @return {File|undefined} The first chosen file.
 */
function chosenFile(event) {
	return event?.target?.files?.[0]
}

/**
 * The name to report for an upload, or null when it did not work.
 *
 * @param {object|null} result The upload's answer.
 * @param {File} file The chosen file.
 * @return {string|null} The stored name, else the chosen one; null on a refusal.
 */
function addedName(result, file) {
	if (!result || !result.ok) {
		return null
	}
	return result.file?.name || file.name
}

/**
 * One record of a collection (slice b, b4): its fields with their labels, its
 * files with upload and download when the collection opts in, the place for
 * its change proposals and another app's actions, its item list and its
 * timeline.
 *
 * The full single-record read carries the `_files` listing the download list
 * needs; the list projection leaves it out. So the card reads the record once
 * it is selected and again after an upload, while the upload keeps the stable
 * list row as its target.
 *
 * The server checks ownership and the opt-in on every upload and download;
 * these controls are a convenience, not the authority.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-detail-card-must-show-one-record-req-srp-017
 */
export default {
	name: 'DetailCard',

	components: {
		DescriptionList,
		ItemList,
		// On demand: only a collection that opted in with `exportPdf` loads it.
		PdfDownloadButton: defineAsyncComponent(
			() => import('./PdfDownloadButton.vue'),
		),

		QrValue,
		SlotHost,
		TimelineList,
	},

	props: {
		/** The collection: `detail`, `columns`, `filesUpload`, `filesDownload`, `itemList`, `timeline`. */
		collection: { type: Object, required: true },
		/** The selected row, or null. */
		row: { type: Object, default: null },
		/** Say nothing while no row is selected: the table above already invites a choice. */
		quietWhenEmpty: { type: Boolean, default: false },
		/** The portal api. */
		api: { type: Object, default: null },
		/** The collection's propose-change action, or null. */
		proposeAction: { type: Object, default: null },
		/** The translator. */
		t: { type: Function, required: true },
		/** The language. */
		locale: { type: String, default: 'nl' },
		/** A heading over the facts, or '' (the block's `label`). */
		label: { type: String, default: '' },
		/** The heading's level. */
		level: { type: Number, default: 2 },
		/** Whether the card draws the collection's history (the block's `timeline`). */
		showTimeline: { type: Boolean, default: true },
		/** Fields drawn as an on/off switch: `{field, on, off}`, `on`/`off` the update actions that set it. */
		switches: { type: Array, default: () => [] },
	},

	emits: ['switch'],

	data() {
		uploadCounter++
		return {
			full: null,
			timeline: null,
			upload: { busy: false, message: '' },
			download: { busyId: null, message: '' },
			uploadId: `pq-detail-upload-${uploadCounter}`,
			switching: '',
		}
	},

	computed: {
		rowId() {
			return rowIdOf(this.row)
		},

		detailRow() {
			return this.full || this.row
		},

		layout() {
			return this.collection.detail?.layout || 'card'
		},

		notice() {
			return this.detailRow ? rowNotice(this.collection, this.detailRow) : ''
		},

		/**
		 * The fields that have a value, formatted for reading.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		fields() {
			const row = this.detailRow || {}
			// A fact without a value says nothing, declared or not: a case
			// with no public team read "Behandeld door" over an empty line.
			// `false` reads "No" and 0 reads "0", so only a value that is
			// really absent is left out.
			return detailFields(this.collection, row)
				.filter((field) => !isLineFieldOf(this.collection, field.field))
				.map((field) => ({
					...field,
					text: templated(formatCell(row[field.field], field.render, {
						locale: this.locale,
						t: this.t,
						valueLabels: field.valueLabels,
					}), field.template),
				}))
				.filter((field) => field.text !== '' || this.switchFields.includes(field.field))
		},

		/**
		 * The names of the fields drawn as a switch.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-card-may-draw-a-yes-no-field-as-a-switch
		 */
		switchFields() {
			return (Array.isArray(this.switches) ? this.switches : []).map((entry) => entry.field)
		},

		/**
		 * The switches whose field the card shows.
		 *
		 * @return {Array<object>}
		 */
		switchesHere() {
			const shown = this.fields.map((field) => field.field)
			return (Array.isArray(this.switches) ? this.switches : []).filter((entry) => shown.includes(entry.field))
		},

		/**
		 * The fields as facts for the description list.
		 *
		 * @return {Array<{key: string, label: string, value: string}>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		facts() {
			const configs = this.collection.fieldConfigs || {}
			return this.fields.map((field) => ({
				key: field.field,
				label: field.label,
				value: field.text,
				hint: typeof configs[field.field]?.hint === 'string' ? configs[field.field].hint : '',
				slot: field.render === 'qr' || this.switchFields.includes(field.field),
			}))
		},

		/**
		 * @return {Array<object>} The fields that render as a QR code.
		 * @spec openspec/specs/portal-contribution-contract/spec.md
		 */
		qrFields() {
			return this.fields.filter((field) => field.render === 'qr')
		},

		/**
		 * The detail fields that read as a table of lines, with a line each.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
		 */
		lineTables() {
			const row = this.detailRow || {}
			const context = { locale: this.locale, t: this.t }
			return detailFields(this.collection, row)
				.map((field) => lineTable(this.collection, field.field, row, context))
				.filter((table) => table !== null)
		},

		/**
		 * The notes under the record whose condition holds and whose places it fills.
		 *
		 * @return {Array<{label: string, text: string}>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-a-records-card-with-notes
		 */
		notes() {
			return detailNotes(this.collection, this.detailRow, {
				locale: this.locale,
				t: this.t,
			})
		},

		files() {
			return Array.isArray(this.detailRow?._files) ? this.detailRow._files : []
		},
	},

	watch: {
		rowId: {
			handler() {
				this.full = null
				this.readFull()
				this.readTimeline()
			},
		},
	},

	mounted() {
		this.readFull()
		this.readTimeline()
	},

	methods: {
		/**
		 * Whether a switch field is on: only a true value is.
		 *
		 * @param {string} field The field.
		 * @return {boolean}
		 */
		isOn(field) {
			return (this.detailRow || {})[field] === true
		},

		/**
		 * The label of a field, for its switch's name.
		 *
		 * @param {string} field The field.
		 * @return {string}
		 */
		labelOf(field) {
			return this.fields.find((entry) => entry.field === field)?.label || field
		},

		/**
		 * Turn a switch: ask the page to run the action for the other state,
		 * then show the state the server wrote.
		 *
		 * @param {{field: string, on: object, off: object}} entry The switch.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-card-may-draw-a-yes-no-field-as-a-switch
		 */
		flip(entry) {
			const action = this.isOn(entry.field) ? entry.off : entry.on
			this.switching = entry.field
			/**
			 * A switch was turned: run this update action on the row.
			 *
			 * @event switch
			 */
			this.$emit('switch', action, this.detailRow, () => {
				this.switching = ''
				this.full = null
				this.readFull()
			})
		},

		/**
		 * Read the full record, for its file listing.
		 *
		 * @return {Promise<void>}
		 */
		async readFull() {
			const id = this.rowId
			if (
				!id
				|| this.collection.filesDownload !== true
				|| !this.api
				|| typeof this.api.fetchObject !== 'function'
			) {
				return
			}
			const full = await this.api.fetchObject(this.collection, id)
			if (full && this.rowId === id) {
				this.full = full
			}
		},

		/**
		 * Read the record's declared history. `false` leaves the section out.
		 * A row read under a mandate asks its history under that mandate, as
		 * the steps, timeline and documents blocks do.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md
		 */
		async readTimeline() {
			this.timeline = null
			const id = this.rowId
			if (
				!id
				|| !this.collection.timeline
				|| !this.api
				|| typeof this.api.fetchTimeline !== 'function'
			) {
				return
			}
			const answer = await this.api.fetchTimeline(
				this.collection,
				id,
				this.row?._mandate?.id || '',
			)
			if (this.rowId === id) {
				this.timeline = answer || false
			}
		},

		/**
		 * Upload the chosen file to the record.
		 *
		 * @param {Event} event The change event.
		 * @return {Promise<void>}
		 */
		async onUpload(event) {
			const file = chosenFile(event)
			const id = this.rowId
			if (!file || !id) {
				return
			}
			this.upload = { busy: true, message: '' }
			const name = addedName(
				await this.api.uploadFile(this.collection, id, file),
				file,
			)
			this.upload = {
				busy: false,
				message:
					name === null
						? this.t('The upload did not work.')
						: this.t('File added: {name}', { name }),
			}
			if (this.$refs.upload) {
				this.$refs.upload.value = ''
			}
			if (name !== null) {
				await this.readFull()
			}
		},

		/**
		 * Download one file through the portal api, with the resident's bearer.
		 *
		 * @param {object} file The file: `id`, `name`.
		 * @return {Promise<void>}
		 */
		async onDownload(file) {
			const id = this.rowId
			if (!id) {
				return
			}
			this.download = { busyId: file.id, message: '' }
			const result = await this.api.downloadFile(this.collection, id, file)
			this.download = {
				busyId: null,
				message:
					result && result.ok ? '' : this.t('The download did not work.'),
			}
		},
	},
}
</script>

<style scoped>
.pq-detail__switch {
	display: inline-flex;
	align-items: center;
	gap: 0.5rem;
	padding: 0;
	border: 0;
	background: none;
	color: inherit;
	font: inherit;
	cursor: pointer;
}

.pq-detail__switch:disabled {
	cursor: progress;
}

.pq-detail__switch-track {
	position: relative;
	inline-size: 2.5rem;
	block-size: 1.375rem;
	border-radius: 999px;
	background: var(--utrecht-color-grey-80, #c7c9cd);
	transition: background-color 0.15s;
}

.pq-detail__switch-track::after {
	position: absolute;
	inset-block-start: 0.1875rem;
	inset-inline-start: 0.1875rem;
	inline-size: 1rem;
	block-size: 1rem;
	border-radius: 50%;
	background: var(--utrecht-color-white, #fff);
	content: '';
	transition: transform 0.15s;
}

.pq-detail__switch--on .pq-detail__switch-track {
	background: var(--utrecht-button-primary-action-background-color, #182a4f);
}

.pq-detail__switch--on .pq-detail__switch-track::after {
	transform: translateX(1.125rem);
}

.pq-detail__switch:focus-visible {
	outline: 2px solid var(--utrecht-focus-outline-color, currentColor);
	outline-offset: 2px;
}

.pq-detail__fields {
	display: grid;
	grid-template-columns: minmax(8rem, max-content) 1fr;
	gap: var(--utrecht-space-block-sm, 0.5rem) var(--utrecht-space-inline-md, 1rem);
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
}

.pq-detail__field {
	display: contents;
}

.pq-detail__label {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-detail__value {
	margin: 0;
	overflow-wrap: anywhere;
}

.pq-detail__note {
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
	padding-block-start: var(--utrecht-space-block-sm, 0.5rem);
	border-block-start: 1px solid var(--color-border, #e4e6ea);
}

.pq-detail__note h3,
.pq-detail__note p {
	margin: 0 0 0.25rem;
}

.pq-detail__lines {
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
}

.pq-detail__lines-table {
	width: 100%;
	border-collapse: collapse;
}

.pq-detail__lines-table th,
.pq-detail__lines-table td {
	padding-block: var(--utrecht-space-block-sm, 0.5rem);
	text-align: start;
	vertical-align: top;
	border-block-end: 1px solid var(--color-border, #e4e6ea);
}

.pq-detail__lines-table .pq-detail__num,
.pq-detail__total .pq-detail__num {
	text-align: end;
	font-variant-numeric: tabular-nums;
	white-space: nowrap;
}

.pq-detail__totals {
	margin: var(--utrecht-space-block-sm, 0.5rem) 0 0 auto;
	max-width: 22rem;
}

.pq-detail__total {
	display: flex;
	justify-content: space-between;
	gap: var(--utrecht-space-inline-md, 1rem);
	padding-block: 0.25rem;
}

.pq-detail__total dd {
	margin: 0;
}

.pq-detail__total--emphasis {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
	border-block-start: 2px solid currentColor;
	margin-block-start: 0.25rem;
	padding-block-start: 0.5rem;
}

.pq-detail__upload,
.pq-detail__files {
	margin-block: var(--utrecht-space-block-md, 1rem);
}

.pq-detail__upload-input {
	display: block;
	margin-block-start: var(--utrecht-space-block-xs, 0.25rem);
}
</style>
