<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `messages` block on a record page: the messages about the open record,
	both ways, newest first, from its collection's messages provider (dossiq:
	`caseMessages`). Each message says who wrote it and when. Loading shows a
	skeleton, a failed read an alert with "Opnieuw proberen", and nothing yet a
	sentence. The ask button above it is the page's cta for the block's
	`askAction`, so the question is stored on this case.
-->
<template>
	<section
		v-if="recordId"
		class="pq-messages-block"
		:aria-labelledby="headingId"
		data-testid="mijn-messages-block">
		<LevelHeading :id="headingId" :level="level" :text="heading" />
		<Skeleton
			v-if="answer === null && !failed"
			:label="tr('Loading')"
			:rows="3" />
		<LoadError
			v-else-if="failed"
			:text="tr('The messages could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="load" />
		<EmptyState
			v-else-if="messages.length === 0"
			:text="tr('There are no messages about this case yet.')" />
		<ol v-else class="pq-messages-block__list" data-testid="case-messages">
			<li
				v-for="(message, index) in messages"
				:key="message.id || index"
				class="pq-messages-block__item"
				:class="{
					'pq-messages-block__item--own': message.fromResident === true,
				}"
				data-testid="case-message">
				<p class="utrecht-paragraph pq-messages-block__meta">
					<span>{{ writerOf(message, tr) }}</span>
					<time v-if="message.receivedAt" :datetime="message.receivedAt">
						{{ dateOf(message.receivedAt) }}
					</time>
					<span
						v-if="
							message.fromResident !== true && message.read === false
						"
						class="pq-messages-block__unread"
						data-testid="case-message-unread">
						{{ tr('Unread') }}
					</span>
				</p>
				<p
					v-if="message.subject"
					class="utrecht-paragraph pq-messages-block__subject">
					<strong>{{ message.subject }}</strong>
				</p>
				<p
					v-if="message.body"
					class="utrecht-paragraph pq-messages-block__body">
					{{ message.body }}
				</p>
			</li>
		</ol>
	</section>
</template>

<script>
import EmptyState from './EmptyState.vue'
import LevelHeading from './LevelHeading.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { newestMessagesFirst, writerOf } from './caseMessages.js'
import { longDate } from './dates.js'
import { recordBlock } from './recordBlock.js'

/**
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
export default {
	name: 'MessagesBlock',

	components: { LevelHeading, EmptyState, LoadError, Skeleton },

	mixins: [
		recordBlock({
			kind: 'messages',
			fetch: 'fetchCaseMessages',
			list: 'messages',
		}),
	],

	props: {
		/** Changes after the resident asked a question: read again. */
		reloadKey: { type: Number, default: 0 },
	},

	computed: {
		/**
		 * @return {string} The heading when nobody names one.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		headingFallback() {
			return this.tr('Messages')
		},

		/**
		 * @return {Array<object>} The messages, newest first.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		messages() {
			return newestMessagesFirst(this.answer?.messages)
		},
	},

	watch: {
		/**
		 * The resident asked a question: read the messages again.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		reloadKey() {
			this.load()
		},
	},

	methods: {
		writerOf,

		/**
		 * @param {string} value The date.
		 * @return {string} The date in words, or the value as it came.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		dateOf(value) {
			return longDate(value, this.locale) || value
		},
	},
}
</script>

<style scoped>
.pq-messages-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-messages-block__list {
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-messages-block__item {
	border-block-end: 1px solid var(--utrecht-color-grey-80, var(--color-border));
	padding-block: var(--utrecht-space-block-sm, 0.75rem);
}

.pq-messages-block__item--own {
	padding-inline-start: var(--utrecht-space-inline-md, 1rem);
}

.pq-messages-block__meta {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	color: var(--utrecht-color-grey-30, var(--color-text-maxcontrast));
	margin-block-end: 0;
}

.pq-messages-block__unread {
	font-weight: bold;
	color: var(--utrecht-color-blue-35, var(--color-primary-element));
}

.pq-messages-block__subject,
.pq-messages-block__body {
	margin-block: var(--utrecht-space-block-2xs, 0.25rem);
	white-space: pre-line;
}
</style>
