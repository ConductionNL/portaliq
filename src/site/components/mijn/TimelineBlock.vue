<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `timeline` block on a record page: what happened to the open record,
	from its collection's timeline provider, as a Den Haag contact timeline,
	newest first. Loading shows a skeleton, a failed read an alert with
	"Opnieuw proberen", and nothing yet a sentence.
-->
<template>
	<section
		v-if="recordId || (overRows && !nothingRead)"
		class="pq-timeline-block"
		:class="{ 'pq-timeline-block--card': block && block.card === true }"
		:aria-labelledby="headingId"
		data-testid="mijn-timeline-block">
		<LevelHeading :id="headingId" :level="level" :text="heading" />
		<Skeleton
			v-if="answer === null && !failed"
			:label="tr('Loading')"
			:rows="3" />
		<LoadError
			v-else-if="failed"
			:text="tr('What happened could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="load" />
		<EmptyState
			v-else-if="entries.length === 0"
			:text="tr('Nothing has happened yet.')" />
		<ContactTimeline
			v-else
			:entries="entries"
			:tr="tr"
			:locale="locale"
			:oldestFirst="block.oldestFirst === true"
			:upcoming="Array.isArray(block.upcoming) ? block.upcoming : []"
			:notYet="block.notYet || ''" />
	</section>
</template>

<script>
import ContactTimeline from './ContactTimeline.vue'
import EmptyState from './EmptyState.vue'
import LevelHeading from './LevelHeading.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { readRowsLog } from '../../lib/rowsLog.js'
import { rowIdOf } from '../collections/cells.js'
import { inPageLanguage, withOwnEntryWords } from '../collections/timeline.js'
import { loadRecordAnswer } from './recordAnswer.js'
import { recordBlock } from './recordBlock.js'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export default {
	name: 'TimelineBlock',

	components: { LevelHeading, ContactTimeline, EmptyState, LoadError, Skeleton },

	mixins: [
		recordBlock({ kind: 'timeline', fetch: 'fetchTimeline', list: 'entries' }),
	],

	props: {
		/**
		 * The list's rows, for a block with `overRows: true` on a list page
		 * (board commonground/PtCredentials "Logboek"); null on a record page.
		 */
		rows: { type: Array, default: null },
	},

	data() {
		return {
			/** Over the list's rows, no log could be read: the block is not drawn. */
			nothingRead: false,
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether the block shows one log over the list's rows.
		 * @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows
		 */
		overRows() {
			return this.block?.overRows === true && Array.isArray(this.rows) && !this.recordId
		},

		/**
		 * @return {string} The ids of the rows whose log is read, in order.
		 * @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows
		 */
		rowsKey() {
			return this.overRows ? this.rows.map((row) => String(rowIdOf(row) ?? '')).join('|') : ''
		},

		/**
		 * @return {string} The heading when nobody names one.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		headingFallback() {
			return this.tr('What happened')
		},

		/**
		 * @return {Array<object>} The entries.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		entries() {
			const entries = Array.isArray(this.answer?.entries)
				? this.answer.entries
				: []
			return withOwnEntryWords(
				inPageLanguage(entries, this.locale),
				typeof this.t === 'function' ? this.t.portalWords : null,
			)
		},
	},

	watch: {
		// The ids, not the array: the page hands a fresh array on every render.
		rowsKey() {
			if (this.overRows) {
				this.load()
			}
		},
	},

	methods: {
		/**
		 * Read the block: the open record's timeline, or one log over the
		 * list's rows (`overRows`), newest first; a log that cannot be read
		 * leaves the block out.
		 *
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows
		 */
		async load() {
			if (!this.overRows) {
				return loadRecordAnswer(this, { api: this.api, fetch: 'fetchTimeline', list: 'entries' })
			}
			const api = this.api
			if (!api || typeof api.fetchTimeline !== 'function') {
				return
			}
			const answer = await readRowsLog(
				this.rows,
				(row) => api.fetchTimeline(this.collection, rowIdOf(row)),
				Number(this.block?.limit) > 0 ? Number(this.block.limit) : 8,
			)
			this.nothingRead = answer === null
			this.answer = answer || { label: '', entries: [] }
		},
	},
}
</script>

<style scoped>
.pq-timeline-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

/* A timeline that stands in a card (`card: true`, board conduction/PtTicket
   'Tijdlijn'): the detail card's own tokens, so both cards match. */
.pq-timeline-block--card {
	padding: var(--nldesign-website-detail-card-padding, 0);
	border: var(--nldesign-website-detail-card-border-width, 0) solid
		var(--nldesign-website-detail-card-border-color, transparent);
	border-radius: var(--nldesign-website-detail-card-border-radius, 0);
	background: var(--nldesign-website-detail-card-background, transparent);
}
</style>
