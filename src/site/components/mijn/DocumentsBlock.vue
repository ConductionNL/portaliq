<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `documents` block on a case's record page: the documents the case app
	lets the resident see, as Den Haag file items, read through the case
	screen's own route (so a document is only listed when the case is the
	resident's). Loading shows a skeleton, a failed read an alert with
	"Opnieuw proberen", and none a sentence.
-->
<template>
	<section
		v-if="shown"
		class="pq-documents-block"
		:aria-labelledby="headingId"
		data-testid="mijn-documents-block">
		<!-- With `upload` an outlined button beside the heading adds a
		     document through the case screen's route
		     (zuiddrecht-resident-pages-match-the-boards). -->
		<div
			v-if="block.upload === true && api && isCase"
			class="pq-documents-block__head">
			<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
				{{ heading }}
			</component>
			<label
				class="utrecht-button utrecht-button--secondary-action pq-documents-block__upload"
				:class="{ 'utrecht-button--disabled': uploading }">
				<input
					type="file"
					class="pq-documents-block__file"
					data-testid="mijn-documents-upload"
					:disabled="uploading"
					@change="addDocument" />
				{{ tr('Add a document') }}
			</label>
		</div>
		<div v-else class="pq-documents-block__title">
			<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
				{{ heading }}
			</component>
			<span
				v-if="block.subtitle"
				class="pq-documents-block__subtitle"
				data-testid="mijn-documents-subtitle">
				{{ block.subtitle }}
			</span>
		</div>
		<p
			v-if="uploadNotice"
			class="utrecht-paragraph"
			role="status"
			data-testid="mijn-documents-upload-notice">
			{{ uploadNotice }}
		</p>
		<!-- The bundle button above the list and the media groups after it
		     load on demand, only for a block that declares them
		     (documents-grouped-per-record). -->
		<DocumentsExtras
			v-if="block.bulkDownload && api"
			part="bundle"
			v-bind="$props" />
		<Skeleton
			v-if="answer === null && !failed"
			:label="tr('Loading')"
			:rows="2" />
		<LoadError
			v-else-if="failed"
			:text="tr('The documents could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="load" />
		<EmptyState
			v-else-if="documents.length === 0"
			:text="
				block.emptyLabel || tr('There are no documents on this case yet.')
			" />
		<template v-else>
			<section
				v-for="(group, g) in groups"
				:key="`group-${g}`"
				class="pq-documents-block__group"
				data-testid="mijn-documents-group">
				<component
					:is="`h${Math.min(level + 1, 6)}`"
					v-if="group.heading"
					class="utrecht-heading-4 pq-documents-block__group-heading">
					{{ group.heading }}
				</component>
				<ul class="pq-documents-block__list">
					<FileItem
						v-for="entry in group.entries"
						:key="keyOf(entry)"
						:name="entry.title || entry.id"
						:line="lineOf(entry)"
						:busy="busyId === keyOf(entry)"
						:isNew="entry.isNew === true"
						:newLabel="tr('New')"
						:status="
							typeof entry.status === 'string' ? entry.status : ''
						"
						:statusState="stateOf(entry)"
						@open="openDocument(entry)" />
				</ul>
			</section>
			<p
				v-if="block.note"
				class="utrecht-paragraph pq-documents-block__note"
				data-testid="mijn-documents-note">
				{{ block.note }}
			</p>
			<section
				v-if="pendingTerms"
				class="pq-documents-block__terms"
				data-testid="mijn-documents-terms"
				:aria-label="
					tr('Conditions for {name}', {
						name: pendingTerms.entry.title || pendingTerms.entry.id,
					})
				">
				<p class="utrecht-paragraph">
					{{
						pendingTerms.message
						|| tr(
							'Read the conditions and accept them before you download this document.',
						)
					}}
				</p>
				<p class="utrecht-paragraph pq-documents-block__terms-text">
					{{ pendingTerms.text }}
				</p>
				<div class="pq-documents-block__terms-actions">
					<button
						type="button"
						class="utrecht-button utrecht-button--primary-action"
						data-testid="mijn-documents-terms-accept"
						:disabled="busyId !== null"
						@click="acceptAndOpen">
						{{ tr('Accept and download') }}
					</button>
					<button
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						@click="pendingTerms = null">
						{{ tr('Cancel') }}
					</button>
				</div>
				<p v-if="termsNotice" class="utrecht-paragraph" role="alert">
					{{ termsNotice }}
				</p>
			</section>
			<p v-if="openFailed" class="utrecht-paragraph" role="alert">
				{{ tr('The document could not be opened. Try again.') }}
			</p>
		</template>
		<DocumentsExtras
			v-if="block.extraGroups && api"
			part="media"
			v-bind="$props" />
	</section>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import EmptyState from './EmptyState.vue'
import FileItem from './FileItem.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { documentTermsApi } from '../../../shared/documentTermsApi.js'
import {
	fileLine,
	groupDocuments,
	idOfRow,
	mergeRecordDocuments,
	paperLine,
	statusState,
} from './documents.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export default {
	name: 'DocumentsBlock',

	components: {
		DocumentsExtras: defineAsyncComponent(() => import('./DocumentsExtras.vue')),
		EmptyState,
		FileItem,
		LoadError,
		Skeleton,
	},

	// The portal's organisation type label, from the site shell (App.vue);
	// none reads "de organisatie" (portal-identity-from-the-admin REQ-PIA-003).
	inject: { siteOrganisationType: { default: () => () => '' } },

	props: {
		/** The normalised block: `collection`, `label?`. */
		block: { type: Object, required: true },
		/** The collection, with its `documents` declaration. */
		collection: { type: Object, default: null },
		/** The open record (the case). */
		record: { type: Object, default: null },
		/**
		 * With a `together` block: the records whose papers the one card
		 * lists, read one by one through the collection's own route.
		 */
		records: { type: Array, default: null },
		/** The shared portal api (`fetchCitizenCase`, `downloadCitizenDocument`). */
		api: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** An answer to start from, for a test. */
		initialAnswer: { type: Object, default: null },
	},

	data() {
		return {
			answer: this.initialAnswer,
			failed: false,
			busyId: null,
			openFailed: false,
			uploading: false,
			uploadNotice: '',
			pendingTerms: null,
			termsNotice: '',
		}
	},

	computed: {
		/**
		 * Whether the collection is a case collection, read through the case
		 * screen's route; any other collection with `documents` reads its own.
		 *
		 * @return {boolean}
		 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
		 */
		isCase() {
			return this.collection?.kind === 'cases'
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The open case's id, or ''.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		recordId() {
			return idOfRow(this.record)
		},

		/**
		 * @return {Array<string>} The ids of the records a `together` block reads.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		recordIds() {
			return Array.isArray(this.records)
				? this.records.map(idOfRow).filter(Boolean)
				: []
		},

		/**
		 * @return {boolean} Whether the block reads several records at once.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		together() {
			return Array.isArray(this.records) && !this.isCase
		},

		/**
		 * @return {boolean} Whether there is anything to read: the open
		 *     record, or with `together` at least one record.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		shown() {
			return this.together ? this.recordIds.length > 0 : this.recordId !== ''
		},

		/**
		 * @return {string} The block's label, else the app's, else "Documenten".
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		heading() {
			return (
				this.block?.label
				|| this.answer?.documentsLabel
				|| this.collection?.documents?.label
				|| this.tr('Documents')
			)
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-documents-block-for-each-record-shows-one-group-per-record
		 */
		headingId() {
			// One block per record draws several headings: each its own id.
			const own = this.together
				? '-together'
				: this.block?.eachRecord === true
					? `-${this.recordId}`
					: ''
			return `pq-documents-${`${this.block?.collection || ''}${own}`.replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * @return {Array<object>} The listed documents.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		groups() {
			return groupDocuments(this.documents, this.block?.groupBy)
		},

		documents() {
			return Array.isArray(this.answer?.documents) ? this.answer.documents : []
		},
	},

	watch: {
		/**
		 * Another case opened: read its documents.
		 *
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		recordId() {
			if (!this.together) {
				this.load()
			}
		},

		/**
		 * Another set of records: read their papers again.
		 *
		 * @param {Array<string>} now The ids now.
		 * @param {Array<string>} before The ids before.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		recordIds(now, before) {
			if (this.together && now.join('|') !== (before || []).join('|')) {
				this.load()
			}
		},
	},

	/**
	 * Read the open case's documents on arrival.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
	 */
	created() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the case's documents; a read that fails says so.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		async load() {
			if (this.together) {
				return this.loadTogether()
			}
			const id = this.recordId
			if (!id || !this.collection) {
				return
			}
			this.answer = null
			this.failed = false
			let answer
			try {
				// A case reads its documents through the case screen's route;
				// any other collection that declares `documents` through its own
				// (site-member-voting-record-and-confidential-papers, T4).
				answer = this.isCase
					? await this.api?.fetchCitizenCase?.(
							this.collection,
							id,
							this.record?._mandate?.id || '',
						)
					: await this.api?.fetchCollectionDocuments?.(this.collection, id)
			} catch {
				answer = null
			}
			if (id !== this.recordId) {
				return
			}
			this.failed = !answer || !Array.isArray(answer.documents)
			this.answer = this.failed ? null : answer
		},

		/**
		 * Read the papers of every record of a `together` block, in the
		 * records' order, each paper marked with its record; one failed read
		 * fails the card, as one record's read does.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		async loadTogether() {
			const ids = this.recordIds
			if (ids.length === 0 || !this.collection) {
				return
			}
			const key = ids.join('|')
			this.answer = null
			this.failed = false
			let answers
			try {
				answers = await Promise.all(
					ids.map((id) =>
						this.api?.fetchCollectionDocuments?.(this.collection, id),
					),
				)
			} catch {
				answers = null
			}
			if (key !== this.recordIds.join('|')) {
				return
			}
			const merged = mergeRecordDocuments(ids, answers)
			this.failed = merged === null
			this.answer = merged === null ? null : { documents: merged }
		},

		/**
		 * @param {object} entry A document.
		 * @return {string} Its key: with `together` its record's id before its own.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		keyOf(entry) {
			return entry?._record ? `${entry._record}/${entry.id}` : entry?.id
		},

		/**
		 * @param {object} entry A document.
		 * @return {string} The record it belongs to.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		recordOf(entry) {
			return entry?._record || this.recordId
		},

		/**
		 * @param {object} entry A document.
		 * @return {string} Who added it, when, its type and size.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-documents-block-for-each-record-shows-one-group-per-record
		 */
		lineOf(entry) {
			// The provider's own line is shown as written; a paper that is not
			// a case's names no sender.
			if (typeof entry?.meta === 'string' && entry.meta !== '') {
				return entry.meta
			}
			return this.isCase
				? fileLine(entry, this.tr, this.locale, this.siteOrganisationType())
				: paperLine(entry, this.locale)
		},

		/**
		 * @param {object} entry A document.
		 * @return {string} The state of its status pill.
		 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-2
		 */
		stateOf(entry) {
			return statusState(entry)
		},

		/**
		 * Download one document; a failure says so. A document whose app
		 * declares download conditions the resident has not accepted shows
		 * them first, with Accept and download (document-download-terms).
		 *
		 * @param {object} entry A document.
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 * @spec openspec/changes/archive/2026-11-28-document-download-terms/tasks.md#task-3
		 */
		async openDocument(entry) {
			this.openFailed = false
			this.termsNotice = ''
			if (
				!this.isCase
				&& this.collection?.documents?.terms
				&& this.api?.request
			) {
				this.busyId = this.keyOf(entry)
				let terms
				try {
					terms = await documentTermsApi(this.api).fetchTerms(
						this.collection,
						this.recordOf(entry),
						entry,
					)
				} catch {
					terms = null
				}
				this.busyId = null
				const agreement = terms?.agreement
				if (
					terms?.mayDownload === false
					&& agreement
					&& typeof agreement.version === 'string'
					&& agreement.version !== ''
				) {
					this.pendingTerms = {
						entry,
						version: agreement.version,
						text:
							typeof agreement.text === 'string' ? agreement.text : '',

						message:
							typeof terms.message === 'string' ? terms.message : '',
					}
					return
				}
			}
			await this.download(entry)
		},

		/**
		 * Accept the conditions shown, then download the document.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-11-28-document-download-terms/tasks.md#task-3
		 */
		async acceptAndOpen() {
			const pending = this.pendingTerms
			if (!pending) {
				return
			}
			this.busyId = this.keyOf(pending.entry)
			let result
			try {
				result = await documentTermsApi(this.api).acceptTerms(
					this.collection,
					this.recordOf(pending.entry),
					pending.entry,
					pending.version,
				)
			} catch {
				result = null
			}
			this.busyId = null
			if (result?.ok !== true) {
				this.termsNotice =
					result?.message
					|| this.tr('The conditions could not be accepted. Try again.')
				return
			}
			this.pendingTerms = null
			await this.download(pending.entry)
		},

		/**
		 * Stream one document through the case or collection route.
		 *
		 * @param {object} entry A document.
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		async download(entry) {
			this.busyId = this.keyOf(entry)
			let result
			try {
				const download = this.isCase
					? this.api?.downloadCitizenDocument
					: this.api?.downloadCollectionDocument
				result = await download?.(
					this.collection,
					this.recordOf(entry),
					entry,
				)
			} catch {
				result = null
			}
			this.busyId = null
			this.openFailed = result?.ok !== true
		},

		/**
		 * Add a document to the case through the case screen's route; the
		 * list is read again on success, a failure says so.
		 *
		 * @param {Event} event The file input's change event.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		async addDocument(event) {
			const file = event?.target?.files?.[0]
			if (!file || !this.recordId) {
				return
			}
			this.uploading = true
			this.uploadNotice = ''
			let result
			try {
				result = await this.api?.addCitizenDocument?.(
					this.collection,
					this.recordId,
					file,
				)
			} catch {
				result = null
			}
			this.uploading = false
			if (event.target) {
				event.target.value = ''
			}
			if (result?.ok === true) {
				this.uploadNotice = this.tr('{name} has been added to your case.', {
					name: result.document?.name || file.name,
				})
				await this.load()
				return
			}
			this.uploadNotice =
				result?.message
				|| this.tr('The document could not be added. Try again.')
		},
	},
}
</script>

<style scoped>
.pq-documents-block__terms {
	margin-block: var(--utrecht-space-block-md, 1rem);
	padding: var(--utrecht-space-block-md, 1rem);
	border: 1px solid var(--utrecht-color-grey-80, #ccc);
}

.pq-documents-block__terms-text {
	white-space: pre-line;
}

.pq-documents-block__terms-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.75rem;
}

.pq-documents-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-documents-block__list {
	margin: 0;
	padding: 0;
}

/* The heading with the upload button beside it; the file input stays
   reachable by keyboard behind the button. */
.pq-documents-block__head {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 0.75rem;
	margin-block-end: var(--utrecht-space-block-sm, 0.5rem);
}

.pq-documents-block__head > * {
	margin: 0;
}

/* The heading with its subtitle on one baseline ("Vera  Groep 7"). */
.pq-documents-block__title {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	column-gap: 0.875rem;
}

.pq-documents-block__subtitle {
	color: var(--nldesign-color-text-muted, inherit);
}

.pq-documents-block__upload {
	position: relative;
	cursor: pointer;
}

.pq-documents-block__file {
	position: absolute;
	inset: 0;
	inline-size: 100%;
	block-size: 100%;
	opacity: 0;
	cursor: pointer;
}

.pq-documents-block__upload:has(.pq-documents-block__file:focus-visible) {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}
</style>
