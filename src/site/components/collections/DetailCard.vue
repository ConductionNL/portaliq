<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!-- A block that wrote its own empty sentence keeps its card frame and
	     heading and says that sentence (board conduction/PtHome 'Je
	     omgeving', env-portal-match-1220 C); never "Select an item." on an
	     overview that has no list to choose from. -->
	<div
		v-if="!row && !quietWhenEmpty && emptyText"
		class="pq-detail pq-detail--empty"
		:class="`pq-detail--${layout}`"
		data-testid="detail-card-empty">
		<div v-if="label" class="pq-detail__head">
			<component
				:is="`h${level}`"
				class="utrecht-heading-3 pq-detail__label"
				data-testid="detail-card-label">
				{{ label }}
			</component>
		</div>
		<p class="utrecht-paragraph pq-detail__empty">
			{{ emptyText }}
		</p>
	</div>
	<p
		v-else-if="!row && !quietWhenEmpty"
		class="utrecht-paragraph pq-detail__empty"
		data-testid="detail-card-empty">
		<em>{{ t('Select an item.') }}</em>
	</p>
	<div
		v-else-if="row && !(quietWhenNoFacts && facts.length === 0)"
		class="pq-detail"
		:class="`pq-detail--${layout}`"
		data-testid="detail-card">
		<p v-if="notice" class="utrecht-paragraph pq-detail__notice" role="status">
			{{ notice }}
		</p>
		<!-- A heading over the facts when the block names one
		     (zuiddrecht-resident-pages-match-the-boards). -->
		<!-- The heading carries the card's one edit link when its
		     collection offers an update action that asks input (board
		     zuidwaard/PtAccount, Contact 'Wijzigen'). -->
		<div v-if="label || offeredEdit || link" class="pq-detail__head">
			<component
				:is="`h${level}`"
				v-if="label"
				class="utrecht-heading-3 pq-detail__label"
				data-testid="detail-card-label">
				{{ label }}
			</component>
			<button
				v-if="offeredEdit"
				type="button"
				class="utrecht-button utrecht-button--subtle pq-detail__edit"
				data-testid="detail-card-edit"
				:aria-label="editAriaLabel"
				@click="$emit('edit', offeredEdit, detailRow)">
				{{ t('Change') }}
			</button>
			<!-- The portal's one in-site link beside the heading (blockLayout
			     `link`, board kvk/PtStatus 'Al je gegevens'). -->
			<a
				v-if="link && !offeredEdit"
				class="utrecht-link pq-detail__link"
				data-testid="detail-card-link"
				:href="linkHref"
				@click.prevent="$emit('navigate', link.route)"
				>{{ link.label }}</a
			>
		</div>
		<!-- The fields as a description list (site-mijn-omgeving-components
		     REQ-SMO-005, design D2). -->
		<DescriptionList
			:items="facts"
			:pairs="display === 'pairs'"
			itemTestid="detail-card-field">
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
			<!-- A `meter` field draws its bar (meter-render). -->
			<template
				v-for="field in meterFields"
				:key="field.field"
				#[`value-${field.field}`]>
				<MeterValue
					:value="detailRow[field.field]"
					:label="field.label || ''"
					:pausedNote="field.note || ''"
					:locale="locale" />
			</template>
			<!-- A `links` field draws its rows, each a title over one line
			     (detail-link-rows, board conduction/PtTicket 'Hoort bij'). -->
			<template
				v-for="field in linkFields"
				:key="field.field"
				#[`value-${field.field}`]>
				<LinkRowsValue
					:rows="field.rows"
					@navigate="$emit('navigate', $event)" />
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
			<!-- A table wider than a phone scrolls inside its own box, never
			     the page (board commonground/PtEnvironment at 390 px); the box
			     takes focus so the keyboard can scroll it too. -->
			<div
				class="pq-detail__lines-scroll"
				tabindex="0"
				role="region"
				:aria-label="table.label || null"
				data-testid="detail-card-lines-scroll">
				<table class="utrecht-table pq-detail__lines-table">
					<thead class="utrecht-table__header">
						<tr class="utrecht-table__row">
							<th
								v-for="(column, c) in table.columns"
								:key="column.field"
								scope="col"
								class="utrecht-table__header-cell"
								:class="{
									'pq-detail__num':
										c > 0
										&& !['text', 'chip', 'link'].includes(
											column.render,
										),
								}">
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
								:class="{
									'pq-detail__num':
										c > 0
										&& !['text', 'chip', 'link'].includes(
											table.columns[c].render,
										),
								}">
								<DataBadge
									v-if="
										table.columns[c].render === 'chip'
										&& cell !== ''
									"
									:text="cell"
									:state="table.tones[r][c]" />
								<a
									v-else-if="
										table.links[r][c] !== '' && cell !== ''
									"
									class="utrecht-link"
									:href="table.links[r][c]"
									data-testid="detail-card-line-link"
									>{{ cell }}</a
								>
								<template v-else>
									{{ cell }}
								</template>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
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

		<!-- One row action as a card of its own (`detailAction`): a heading, a
		     line, one button the record words and the portal's closing line
		     (board zuidwaard/PtInvoices 'Betalen'). Only on a record the
		     action is offered on. -->
		<section
			v-if="offeredCard"
			class="pq-detail__action"
			data-testid="detail-card-action">
			<div
				v-if="offeredCard.label || offeredCard.text"
				class="pq-detail__action-head">
				<h3
					v-if="offeredCard.label"
					class="utrecht-heading-4 pq-detail__action-label">
					{{ offeredCard.label }}
				</h3>
				<span v-if="offeredCard.text" class="pq-detail__action-text">
					{{ offeredCard.text }}
				</span>
			</div>
			<div class="pq-detail__action-row">
				<button
					type="button"
					class="utrecht-button utrecht-button--primary-action"
					data-testid="detail-card-action-button"
					@click="$emit('action', offeredCard.action, detailRow)">
					{{ offeredCard.button }}
				</button>
				<span
					v-if="actionNote"
					class="pq-detail__action-text"
					data-testid="detail-card-action-note">
					{{ actionNote }}
				</span>
			</div>
			<!-- A second action under the button, as a line and a quiet button
			     (board conduction/PtContractSign 'Liever niet tekenen?'). -->
			<div
				v-if="offeredSecondary"
				class="pq-detail__action-row"
				data-testid="detail-card-action-secondary">
				<span v-if="offeredSecondary.label" class="pq-detail__action-text">
					{{ offeredSecondary.label }}
				</span>
				<button
					type="button"
					class="utrecht-button utrecht-button--subtle"
					data-testid="detail-card-action-secondary-button"
					@click="$emit('action', offeredSecondary.action, detailRow)">
					{{ offeredSecondary.button }}
				</button>
			</div>
		</section>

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

		<!-- Link rows drawn apart, after the timeline (blockLayout
		     `apartFields`, board conduction/PtTicket 'Hoort bij'). Where the
		     timeline is a block of its own, `apartTarget` is the place after
		     it and the rows are a card of their own there. -->
		<Teleport defer :to="apartTarget || 'body'" :disabled="!apartTarget">
			<section
				v-for="field in apartLinks"
				:key="`apart-${field.field}`"
				class="pq-detail__apart"
				:class="{ 'pq-detail__apart--own': !!apartTarget }"
				data-testid="detail-card-apart">
				<h3 v-if="field.label" class="utrecht-heading-4">
					{{ field.label }}
				</h3>
				<LinkRowsValue
					:rows="field.rows"
					@navigate="$emit('navigate', $event)" />
			</section>
		</Teleport>
	</div>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import DataBadge from '../mijn/DataBadge.vue'
import DescriptionList from '../mijn/DescriptionList.vue'
import ItemList from './ItemList.vue'
import LinkRowsValue from './LinkRowsValue.vue'
import MeterValue from './MeterValue.vue'
import QrValue from './QrValue.vue'
import SlotHost from './SlotHost.vue'
import TimelineList from './TimelineList.vue'
import { offersRowAction, rowNotice } from '../../../shared/rowAction.js'
import { addEdit, removeEdit } from '../../pages/e/detailsEdits.js'
import { siteHref } from '../mijn/siteHref.js'
import {
	detailFields,
	fieldsWorded,
	formatCell,
	rowIdOf,
	templated,
} from './cells.js'
import { detailNotes, filled } from './detailNotes.js'
import {
	factEntries,
	isFactListFieldOf,
	joinedFacts,
	orderedFields,
} from './factList.js'
import { isLineFieldOf, lineTable } from './lineTable.js'
import { isLinkRowsFieldOf, linkRowsOf } from './linkRows.js'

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
 * The first of the values that is a non-empty string, else ''.
 *
 * @param {...unknown} values The candidate texts, in order of preference.
 * @return {string} The text.
 */
function firstText(...values) {
	return values.find((value) => typeof value === 'string' && value !== '') || ''
}

/**
 * The words written for a page language, else for its base language, else none.
 *
 * @param {object} all The words per language code.
 * @param {string} locale The page language, such as `en` or `en-GB`.
 * @return {object} The words.
 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-has-words-per-language-req-csa-005
 */
function wordsForLocale(all, locale) {
	return all[locale] || all[locale.split('-')[0]] || {}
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
		DataBadge,
		DescriptionList,
		ItemList,
		LinkRowsValue,
		// On demand: only a collection that opted in with `exportPdf` loads it.
		PdfDownloadButton: defineAsyncComponent(
			() => import('./PdfDownloadButton.vue'),
		),

		MeterValue,
		QrValue,
		SlotHost,
		TimelineList,
	},

	// My details' 'Change details' button opens this card's edit (board
	// zuidwaard/PtAccount); absent on every other page.
	inject: { pqDetailsEdits: { default: null } },

	props: {
		/** The collection: `detail`, `columns`, `filesUpload`, `filesDownload`, `itemList`, `timeline`. */
		collection: { type: Object, required: true },
		/** The selected row, or null. */
		row: { type: Object, default: null },
		/** Say nothing while no row is selected: the table above already invites a choice. */
		quietWhenEmpty: { type: Boolean, default: false },
		/** The block's own sentence for no record (blockLayout `empty`/`empties`), or '': then the card asks to select an item. */
		emptyText: { type: String, default: '' },
		/** The portal api. */
		api: { type: Object, default: null },
		/** The collection's propose-change action, or null. */
		proposeAction: { type: Object, default: null },
		/** The collection's update action that asks input, or null: the card's edit link. */
		editAction: { type: Object, default: null },
		/** The row action offered as a card under the record (`{action, label, text, buttonTemplate}`), or null. */
		cardAction: { type: Object, default: null },
		/** The portal's closing line in that card, or ''. */
		actionNote: { type: String, default: '' },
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
		/** How the facts draw: '' as rows, 'pairs' as label-over-value pairs in two columns (blockLayout `display`). */
		display: { type: String, default: '' },
		/** One in-site link beside the heading, `{label, route}`, or null (blockLayout `link`). */
		link: { type: Object, default: null },
		/** The fields this card leaves out (blockLayout `omit`), so a fact a side note shows reads once. */
		omit: { type: Array, default: () => [] },
		/** Leaves the whole card out when none of its fields has a value (blockLayout `quietWhenNoFacts`). */
		quietWhenNoFacts: { type: Boolean, default: false },
		// The fields the card keeps alone; every field when empty (board
		// commonground/PtStart 'Apps' draws one field of a record with many).
		only: { type: Array, default: () => [] },
		/** The fields (and facts, `<field>:<label>`) drawn first, in this order (blockLayout `fieldOrder`). */
		fieldOrder: { type: Array, default: () => [] },
		/** Facts read as one, `{field, facts, label, template}` (blockLayout `joinFacts`). */
		joinFacts: { type: Array, default: () => [] },
		/** Where a `links` field's rows lead, per kind (blockLayout `kindRoutes`). */
		kindRoutes: { type: Object, default: () => ({}) },
		/** Link-rows fields drawn as a section of their own after the timeline (blockLayout `apartFields`). */
		apartFields: { type: Array, default: () => [] },
		/** Where the apart link rows go instead of the card: the selector of the place after the page's own timeline block ('' keeps them in the card). */
		apartTarget: { type: String, default: '' },
		/** The block's own label and render per field (blockLayout `fieldWords`, board conduction/PtTicket 'Gemeld 9 december, 11:20'). */
		fieldWords: { type: Object, default: () => ({}) },
	},

	emits: ['edit', 'action', 'navigate'],

	data() {
		uploadCounter++
		return {
			full: null,
			timeline: null,
			upload: { busy: false, message: '' },
			download: { busyId: null, message: '' },
			uploadId: `pq-detail-upload-${uploadCounter}`,
		}
	},

	computed: {
		rowId() {
			return rowIdOf(this.row)
		},

		detailRow() {
			return this.full || this.row
		},

		/**
		 * The edit action when this row offers it (its rowWhen holds), else null.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-detail-card-offers-its-update-action-in-its-heading
		 */
		offeredEdit() {
			if (!this.editAction || !this.detailRow) {
				return null
			}
			return offersRowAction(this.editAction, this.detailRow)
				? this.editAction
				: null
		},

		/**
		 * The card's second action, when the card shows and the record offers it.
		 *
		 * @return {object|null} `{action, label, button}`.
		 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-may-offer-a-second-action-req-csa-003
		 */
		offeredSecondary() {
			const second = this.offeredCard ? this.cardAction.secondary : null
			if (!second || !offersRowAction(second.action, this.detailRow)) {
				return null
			}
			const words = this.cardWords.secondary || {}
			return {
				...second,
				label: firstText(words.label, second.label),
				button: firstText(words.button, second.button),
			}
		},

		/**
		 * The card's words the portal wrote for the page language, else none.
		 *
		 * @return {object} `{label, textTemplate, buttonTemplate, secondary}`, parts optional.
		 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-has-words-per-language-req-csa-005
		 */
		cardWords() {
			const all = this.cardAction ? this.cardAction.labels : null
			return wordsForLocale(all || {}, String(this.locale || ''))
		},

		/**
		 * Whether this row offers the card's action.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
		 */
		offersCardAction() {
			const card = this.cardAction
			return Boolean(
				card
				&& card.action
				&& this.detailRow
				&& offersRowAction(card.action, this.detailRow),
			)
		},

		/**
		 * The action card when this row offers its action and fills its
		 * button's places, else null. The page language's words come first;
		 * the line may name the record's fields, as the button does.
		 *
		 * @return {object|null} `{action, label, text, button}`.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
		 */
		offeredCard() {
			if (!this.offersCardAction) {
				return null
			}
			const card = this.cardAction
			const words = this.cardWords
			const button = this.fillTemplate(
				firstText(words.buttonTemplate, card.buttonTemplate),
			)
			if (button === '') {
				return null
			}
			const text = this.fillTemplate(firstText(words.textTemplate, card.text))
			return {
				action: card.action,
				label: firstText(words.label, card.label),
				text,
				button,
			}
		},

		/**
		 * The edit link's accessible name: which facts it changes.
		 *
		 * @return {string}
		 */
		editAriaLabel() {
			return this.label
				? this.t('Change {label}', { label: this.label })
				: this.t('Change')
		},

		linkHref() {
			return this.link ? siteHref(this.link.route) : ''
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
			const context = { locale: this.locale, t: this.t }
			const entries = fieldsWorded(
				detailFields(this.collection, row),
				this.fieldWords,
			)
				.filter((field) => !isLineFieldOf(this.collection, field.field))
				.filter((field) => this.shown(field.field))
				// A field of facts reads as one fact each, in its place among
				// the others (board rijkshuisstijl/PtCase 'Uw verzoek').
				.flatMap((field) =>
					isLinkRowsFieldOf(this.collection, field.field)
						? this.linkEntry(field, row[field.field])
						: isFactListFieldOf(this.collection, field.field)
							? factEntries(field.field, row[field.field], context)
							: [
									{
										...field,
										text: templated(
											formatCell(
												row[field.field],
												field.render,
												{
													...context,
													valueLabels: field.valueLabels,
												},
											),
											field.template,
											row,
										),
									},
								],
				)
				.filter((field) => field.text !== '')
			// Facts the block reads as one, and the block's order (board
			// rijkshuisstijl/PtCase: Periode on one line, Contact last).
			return orderedFields(
				joinedFacts(entries, this.joinFacts),
				this.fieldOrder,
			)
		},

		/**
		 * The fields as facts for the description list.
		 *
		 * @return {Array<{key: string, label: string, value: string}>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		facts() {
			return this.factFields.map((field) => ({
				key: field.field,
				label: field.label,
				value: field.text,
				slot:
					field.render === 'qr'
					|| field.render === 'meter'
					|| field.render === 'links',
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
		 * @return {Array<object>} The fields that render as a meter.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-may-draw-its-value-as-a-meter
		 */
		meterFields() {
			return this.fields.filter((field) => field.render === 'meter')
		},

		/**
		 * @return {Array<object>} The fields that render as link rows.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
		 */
		linkFields() {
			return this.factFields.filter((field) => field.render === 'links')
		},

		/**
		 * @return {Array<object>} The fields drawn among the facts: all but the link rows drawn apart.
		 */
		factFields() {
			return this.fields.filter((field) => !this.isApart(field))
		},

		/**
		 * @return {Array<object>} The link-rows fields drawn as a section of their own.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-block-may-draw-link-rows-as-a-section-of-their-own
		 */
		apartLinks() {
			return this.fields.filter((field) => this.isApart(field))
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
				.filter((field) => this.kept(field.field))
				.map((field) =>
					lineTable(this.collection, field.field, row, context),
				)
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
		offeredEdit: {
			immediate: true,
			handler(action) {
				if (action) {
					addEdit(this.pqDetailsEdits, {
						el: this.$el || null,
						open: this.openEdit,
					})
				} else {
					removeEdit(this.pqDetailsEdits, this.openEdit)
				}
			},
		},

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
		// The offer registered before the card had an element: give it its place.
		const offer = this.pqDetailsEdits?.offers.find(
			(o) => o.open === this.openEdit,
		)
		if (offer) {
			offer.el = this.$el
		}
	},

	beforeUnmount() {
		removeEdit(this.pqDetailsEdits, this.openEdit)
	},

	methods: {
		/**
		 * A template with this record's fields filled in.
		 *
		 * @param {string} template The template.
		 * @return {string} The filled text.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
		 */
		fillTemplate(template) {
			return filled(template, this.detailRow, {
				locale: this.locale,
				t: this.t,
			})
		},

		/**
		 * Whether the block keeps a field: every field without `only`, else
		 * the fields it names.
		 *
		 * @param {string} name The field.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-detail-block-on-the-overview-may-keep-only-the-fields-it-names
		 * @return {boolean}
		 */
		kept(name) {
			return this.only.length === 0 || this.only.includes(name)
		},

		/**
		 * Whether a field reads among the facts: kept and not omitted.
		 *
		 * @param {string} name The field.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-detail-block-on-the-overview-may-keep-only-the-fields-it-names
		 * @return {boolean}
		 */
		shown(name) {
			return !this.omit.includes(name) && this.kept(name)
		},

		/**
		 * A `links` field as one entry with its rows, or none without a row.
		 *
		 * @param {object} field The field.
		 * @param {unknown} value The field's value.
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
		 */
		/**
		 * Whether a field is a link-rows field drawn apart.
		 *
		 * @param {object} field The field.
		 * @return {boolean}
		 */
		isApart(field) {
			return (
				field.render === 'links'
				&& (this.apartFields || []).includes(field.field)
			)
		},

		linkEntry(field, value) {
			const rows = linkRowsOf(value, this.kindRoutes || {})
			if (rows.length === 0) {
				return []
			}
			return [
				{
					...field,
					render: 'links',
					rows,
					text: rows.map((item) => item.title).join(', '),
				},
			]
		},

		/**
		 * Open the card's edit form, as its own 'Change' does.
		 *
		 * @return {void}
		 */
		openEdit() {
			if (!this.offeredEdit) {
				return
			}
			this.$el?.scrollIntoView?.({ block: 'nearest' })
			this.$emit('edit', this.offeredEdit, this.detailRow)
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
/* A card-layout detail on its own surface (boards conduction/PtHome 'Je
   omgeving', a white card with a cobalt-200 border on the grey ground).
   Every look is a set token; unset, the card draws flat as before. */
.pq-detail--card {
	padding: var(--nldesign-website-detail-card-padding, 0);
	border: var(--nldesign-website-detail-card-border-width, 0) solid
		var(--nldesign-website-detail-card-border-color, transparent);
	border-radius: var(--nldesign-website-detail-card-border-radius, 0);
	background: var(--nldesign-website-detail-card-background, transparent);
}

/* Apart link rows after a timeline block of their own: a card like the
   detail card (board conduction/PtTicket 'Hoort bij'). */
.pq-detail__apart--own {
	padding: var(--nldesign-website-detail-card-padding, 0);
	border: var(--nldesign-website-detail-card-border-width, 0) solid
		var(--nldesign-website-detail-card-border-color, transparent);
	border-radius: var(--nldesign-website-detail-card-border-radius, 0);
	background: var(--nldesign-website-detail-card-background, transparent);
}

/* Board kvk/PtStatus 'Al je gegevens': 15, weight 500, not underlined (a
   link standing alone at the end of the heading, not inside running text).
   Only a portal that sets blockLayout `link` draws it; a theme may override. */
.pq-detail__link {
	margin-inline-start: auto;
	font-size: var(--nldesign-website-record-link-font-size, 0.9375rem);
	font-weight: var(--nldesign-website-record-link-font-weight, 500);
	text-decoration-line: var(
		--nldesign-website-record-link-text-decoration-line,
		none
	);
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

.pq-detail__head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: var(--utrecht-space-inline-md, 1rem);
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

/* The action card ('Betalen'): its own bordered block under the record. */
.pq-detail__action {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-sm, 0.75rem);
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
	padding: var(--utrecht-space-block-md, 1rem);
	border: 1px solid var(--color-border, #e4e6ea);
	border-radius: var(--utrecht-border-radius-md, 6px);
}

.pq-detail__action-head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	gap: 0.25rem 0.75rem;
}

.pq-detail__action-label {
	margin: 0;
}

.pq-detail__action-row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.75rem;
}

.pq-detail__action-text {
	color: var(--color-text-maxcontrast, #5e6168);
	font-size: 0.875rem;
}

.pq-detail__lines {
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
}

.pq-detail__lines-table {
	width: 100%;
	border-collapse: collapse;
}

.pq-detail__lines-scroll {
	max-width: 100%;
	overflow-x: auto;
}

.pq-detail__lines-scroll:focus-visible {
	outline: 2px solid var(--color-primary-element, #00679e);
	outline-offset: 2px;
}

.pq-detail__lines-table th,
.pq-detail__lines-table td {
	padding-block: var(--utrecht-space-block-sm, 0.5rem);
	text-align: start;
	vertical-align: top;
	border-block-end: 1px solid var(--color-border, #e4e6ea);
}

/* Columns keep a gap, so two headings never run together. */
.pq-detail__lines-table th:not(:last-child),
.pq-detail__lines-table td:not(:last-child) {
	padding-inline-end: var(--utrecht-space-inline-md, 1rem);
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
