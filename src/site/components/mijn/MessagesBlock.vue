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
		<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
			{{ heading }}
		</component>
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
		<ol
			v-else-if="conversation"
			class="pq-messages-block__list pq-messages-block__list--conversation"
			data-testid="case-messages">
			<template v-for="(message, index) in messages">
				<li
					v-if="message.system === true"
					:key="message.id || index"
					class="pq-messages-block__system"
					:class="{
						'pq-messages-block__system--attention':
							message.tone === 'attention',
					}"
					data-testid="case-message-system">
					<span
						class="pq-messages-block__system-mark"
						aria-hidden="true" />
					<span class="pq-messages-block__system-text">{{
						message.body
					}}</span>
					<time
						v-if="momentOf(message.receivedAt)"
						class="pq-messages-block__moment"
						:datetime="message.receivedAt">
						{{ momentOf(message.receivedAt) }}
					</time>
				</li>
				<li
					v-else
					:key="message.id || index"
					class="pq-messages-block__turn"
					:class="{
						'pq-messages-block__turn--own':
							message.fromResident === true,
					}"
					data-testid="case-message">
					<span class="pq-messages-block__mark" aria-hidden="true">
						{{ initialsOf(message.senderName) }}
					</span>
					<div class="pq-messages-block__card">
						<p class="utrecht-paragraph pq-messages-block__sender">
							<strong class="pq-messages-block__name">{{
								senderOf(message, tr)
							}}</strong>
							<span
								v-if="organisationOf(message)"
								class="pq-messages-block__organisation">
								{{ organisationOf(message) }}
							</span>
							<time
								v-if="momentOf(message.receivedAt)"
								class="pq-messages-block__moment"
								:datetime="message.receivedAt">
								{{ momentOf(message.receivedAt) }}
							</time>
							<span
								v-if="
									message.fromResident !== true
									&& message.read === false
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
						<ul
							v-if="filesOf(message).length > 0"
							class="pq-messages-block__files"
							:aria-label="tr('Attachments')"
							data-testid="case-message-files">
							<li
								v-for="name in filesOf(message)"
								:key="name"
								class="pq-messages-block__file">
								<svg
									class="pq-messages-block__file-mark"
									width="14"
									height="14"
									viewBox="0 0 24 24"
									aria-hidden="true"
									focusable="false">
									<path
										d="M16.5,6V17.5A4,4 0 0,1 12.5,21.5A4,4 0 0,1 8.5,17.5V5A2.5,2.5 0 0,1 11,2.5A2.5,2.5 0 0,1 13.5,5V15.5A1,1 0 0,1 12.5,16.5A1,1 0 0,1 11.5,15.5V6H10V15.5A2.5,2.5 0 0,0 12.5,18A2.5,2.5 0 0,0 15,15.5V5A4,4 0 0,0 11,1A4,4 0 0,0 7,5V17.5A5.5,5.5 0 0,0 12.5,23A5.5,5.5 0 0,0 18,17.5V6H16.5Z" />
								</svg>
								{{ name }}
							</li>
						</ul>
					</div>
				</li>
			</template>
		</ol>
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
					<span v-if="message.system !== true">{{
						writerOf(message, tr)
					}}</span>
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
				<ul
					v-if="filesOf(message).length > 0"
					class="pq-messages-block__files"
					:aria-label="tr('Attachments')"
					data-testid="case-message-files">
					<li
						v-for="name in filesOf(message)"
						:key="name"
						class="pq-messages-block__file">
						<svg
							class="pq-messages-block__file-mark"
							width="14"
							height="14"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path
								d="M16.5,6V17.5A4,4 0 0,1 12.5,21.5A4,4 0 0,1 8.5,17.5V5A2.5,2.5 0 0,1 11,2.5A2.5,2.5 0 0,1 13.5,5V15.5A1,1 0 0,1 12.5,16.5A1,1 0 0,1 11.5,15.5V6H10V15.5A2.5,2.5 0 0,0 12.5,18A2.5,2.5 0 0,0 15,15.5V5A4,4 0 0,0 11,1A4,4 0 0,0 7,5V17.5A5.5,5.5 0 0,0 12.5,23A5.5,5.5 0 0,0 18,17.5V6H16.5Z" />
						</svg>
						{{ name }}
					</li>
				</ul>
			</li>
		</ol>
	</section>
</template>

<script>
import EmptyState from './EmptyState.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import {
	conversationMoment,
	filesOf,
	initialsOf,
	messagesInOrder,
	organisationOf,
	senderOf,
	writerOf,
} from './caseMessages.js'
import { longDate } from './dates.js'
import { loadRecordAnswer, recordIdOf } from './recordAnswer.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
export default {
	name: 'MessagesBlock',

	components: { EmptyState, LoadError, Skeleton },

	props: {
		/** The normalised block: `collection`, `label?`, `askAction?`, `staffOrganisation?`. */
		block: { type: Object, required: true },
		/** The collection, with its `messages` declaration. */
		collection: { type: Object, default: null },
		/** The open record. */
		record: { type: Object, default: null },
		/** The shared portal api (`fetchCaseMessages`). */
		api: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Changes after the resident asked a question: read again. */
		reloadKey: { type: Number, default: 0 },
		/** An answer to start from, for a test. */
		initialAnswer: { type: Object, default: null },
	},

	data() {
		return { answer: this.initialAnswer, failed: false }
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The open record's id, or ''.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		recordId() {
			return recordIdOf(this.record)
		},

		/**
		 * @return {string} The block's label, else the app's, else "Berichten".
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		heading() {
			return (
				this.block?.label
				|| this.answer?.label
				|| this.collection?.messages?.label
				|| this.tr('Messages')
			)
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		headingId() {
			return `pq-messages-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * @return {Array<object>} The messages, newest first unless the block reads oldest first.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		messages() {
			return messagesInOrder(this.answer?.messages, this.block?.oldestFirst)
		},

		/**
		 * @return {boolean} True when the portal draws the block as a conversation: each message a card with its sender's mark, name, organisation and moment (board conduction/PtTicket).
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
		 */
		conversation() {
			return this.block?.display === 'conversation'
		},
	},

	watch: {
		/**
		 * Another record opened: read its messages.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		recordId() {
			this.load()
		},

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

	/**
	 * Read the open record's messages on arrival.
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
	 */
	created() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		writerOf,
		/**
		 * @param {object} message A message.
		 * @return {string} The line beside its sender's name.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
		 */
		organisationOf(message) {
			return organisationOf(message, this.block)
		},

		senderOf,
		initialsOf,
		filesOf,

		/**
		 * @param {string} value The moment.
		 * @return {string} "9 dec, 11:20", "Gisteren, 16:12", or ''.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
		 */
		momentOf(value) {
			return conversationMoment(value, { locale: this.locale })
		},

		/**
		 * @param {string} value The date.
		 * @return {string} The date in words, or the value as it came.
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		dateOf(value) {
			return longDate(value, this.locale) || value
		},

		/**
		 * Read the messages; a read that fails says so, it is not "none yet".
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		load() {
			return loadRecordAnswer(this, {
				api: this.api,
				fetch: 'fetchCaseMessages',
				list: 'messages',
			})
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

.pq-messages-block__list--conversation {
	display: grid;
	gap: var(--utrecht-space-block-md, 1rem);
}

.pq-messages-block__turn {
	display: grid;
	grid-template-columns: 2.5rem minmax(0, 1fr);
	gap: var(--utrecht-space-inline-md, 1rem);
	align-items: start;
}

/* The mark's shape is a token: round by default, a portal may give its own
   (--nldesign-website-messages-mark-shape, e.g. a hexagon polygon). */
.pq-messages-block__mark {
	display: grid;
	place-items: center;
	inline-size: 2.5rem;
	block-size: 2.75rem;
	clip-path: var(
		--nldesign-website-messages-mark-shape,
		ellipse(50% 46% at 50% 50%)
	);
	background-color: var(
		--nldesign-website-messages-mark-background,
		var(--utrecht-link-color, LinkText)
	);
	color: var(--nldesign-website-messages-mark-color, Canvas);
	font-size: 0.75rem;
	font-weight: 700;
}

.pq-messages-block__turn--own .pq-messages-block__mark {
	background-color: var(
		--nldesign-website-messages-own-mark-background,
		color-mix(in srgb, CanvasText 10%, Canvas)
	);
	color: var(--nldesign-website-messages-own-mark-color, CanvasText);
}

.pq-messages-block__card {
	padding: var(--utrecht-space-block-md, 1rem)
		var(--utrecht-space-inline-md, 1.25rem);
	border: 1px solid
		var(
			--nldesign-website-messages-card-border-color,
			color-mix(in srgb, CanvasText 14%, Canvas)
		);
	border-radius: var(--nldesign-website-messages-card-radius, 0.5rem);
	background-color: var(--nldesign-website-messages-card-background, Canvas);
}

.pq-messages-block__turn--own .pq-messages-block__card {
	background-color: var(
		--nldesign-website-messages-own-card-background,
		var(--nldesign-website-messages-card-background, Canvas)
	);
}

.pq-messages-block__sender {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	gap: 0 var(--utrecht-space-inline-xs, 0.375rem);
	margin-block: 0 var(--utrecht-space-block-xs, 0.5rem);
}

.pq-messages-block__organisation {
	color: var(--utrecht-color-grey-30, var(--color-text-maxcontrast));
	font-size: 0.875em;
}

.pq-messages-block__moment {
	margin-inline-start: auto;
	color: var(--utrecht-color-grey-30, var(--color-text-maxcontrast));
	font-family: var(--nldesign-website-messages-moment-font-family, inherit);
	font-size: 0.8125em;
}

/* A system line ('Toegewezen aan Jules Bakker', board conduction/PtTicket):
   no card, a small mark in the portal's link colour, orange-ish when it waits
   on the resident (--nldesign-website-messages-system-attention-color). */
.pq-messages-block__system {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0 var(--utrecht-space-inline-sm, 0.5rem);
	padding-inline-start: calc(2.5rem + var(--utrecht-space-inline-md, 1rem));
	color: var(--utrecht-color-grey-30, var(--color-text-maxcontrast));
	font-size: 0.875em;
}

.pq-messages-block__system-mark {
	inline-size: 0.625rem;
	block-size: 0.6875rem;
	clip-path: var(
		--nldesign-website-messages-mark-shape,
		ellipse(50% 46% at 50% 50%)
	);
	background-color: var(
		--nldesign-website-messages-system-color,
		var(--utrecht-link-color, LinkText)
	);
}

.pq-messages-block__system--attention .pq-messages-block__system-mark {
	background-color: var(
		--nldesign-website-messages-system-attention-color,
		var(--utrecht-color-orange-40, Mark)
	);
}

.pq-messages-block__system--attention .pq-messages-block__system-text {
	color: var(--nldesign-website-messages-system-attention-text-color, CanvasText);
	font-weight: 600;
}

@media (max-width: 479px) {
	.pq-messages-block__turn {
		grid-template-columns: minmax(0, 1fr);
	}

	.pq-messages-block__mark {
		display: none;
	}

	.pq-messages-block__system {
		padding-inline-start: 0;
	}
}

.pq-messages-block__subject,
.pq-messages-block__body {
	margin-block: var(--utrecht-space-block-2xs, 0.25rem);
	white-space: pre-line;
}
/* The files a message came with, as chips under its text (board conduction/PtTicket). */
.pq-messages-block__files {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-xs, 0.375rem);
	margin: var(--utrecht-space-block-xs, 0.5rem) 0 0;
	padding: 0;
	list-style: none;
}

.pq-messages-block__file {
	display: inline-flex;
	align-items: center;
	gap: var(--utrecht-space-inline-xs, 0.375rem);
	min-block-size: 1.75rem;
	padding-inline: var(--utrecht-space-inline-sm, 0.625rem);
	border-radius: 999px;
	background-color: var(
		--nldesign-website-messages-file-background,
		var(--utrecht-color-grey-90, Canvas)
	);
	color: var(--nldesign-website-messages-file-color, CanvasText);
	font-size: 0.8125em;
	font-weight: 600;
	overflow-wrap: anywhere;
}

.pq-messages-block__file-mark {
	flex: none;
	fill: currentColor;
}
</style>
