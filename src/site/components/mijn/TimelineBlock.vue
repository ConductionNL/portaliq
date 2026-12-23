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
		v-if="recordId"
		class="pq-timeline-block"
		:aria-labelledby="headingId"
		data-testid="mijn-timeline-block">
		<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
			{{ heading }}
		</component>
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
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { withOwnEntryWords } from '../collections/timeline.js'
import { loadRecordAnswer, recordIdOf } from './recordAnswer.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export default {
	name: 'TimelineBlock',

	components: { ContactTimeline, EmptyState, LoadError, Skeleton },

	props: {
		/** The normalised block: `collection`, `label?`, `oldestFirst?`, `upcoming?`, `notYet?`. */
		block: { type: Object, required: true },
		/** The collection, with its `timeline` declaration. */
		collection: { type: Object, default: null },
		/** The open record. */
		record: { type: Object, default: null },
		/** The shared portal api (`fetchTimeline`). */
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
		return { answer: this.initialAnswer, failed: false }
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The open record's id, or ''.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		recordId() {
			return recordIdOf(this.record)
		},

		/**
		 * @return {string} The block's label, else the app's, else "Wat er is gebeurd".
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		heading() {
			return (
				this.block?.label
				|| this.answer?.label
				|| this.collection?.timeline?.label
				|| this.tr('What happened')
			)
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		headingId() {
			return `pq-timeline-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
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
				entries,
				typeof this.t === 'function' ? this.t.portalWords : null,
			)
		},
	},

	watch: {
		/**
		 * Another record opened: read its history.
		 *
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		recordId() {
			this.load()
		},
	},

	/**
	 * Read the open record's history on arrival.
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
		 * Read the history; a read that fails says so, it is not "nothing yet".
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		load() {
			return loadRecordAnswer(this, {
				api: this.api,
				fetch: 'fetchTimeline',
				list: 'entries',
			})
		},
	},
}
</script>

<style scoped>
.pq-timeline-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}
</style>
