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
import { inPageLanguage, withOwnEntryWords } from '../collections/timeline.js'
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

	computed: {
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
