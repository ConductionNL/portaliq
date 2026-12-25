<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- SPDX-FileCopyrightText: 2026 Conduction B.V. -->
<!--
  - One opened conversation of the staff conversations page (board
  - portaliq/PtRecordConversations): the messages oldest first with day
  - separators and the "new since your last visit" separator, the record link,
  - and the reply box. Opening it marks it read for the staff member; a reply
  - that is refused keeps its text.
  -
  - @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
  -->
<template>
	<section
		class="conversation-thread"
		:aria-labelledby="titleId"
		data-testid="conversation-thread">
		<p v-if="state === 'loading'" class="conversation-thread__state">
			<NcLoadingIcon :size="20" />
			{{ tr('Loading the conversation') }}
		</p>
		<p
			v-else-if="state === 'missing'"
			:id="titleId"
			class="conversation-thread__state"
			data-testid="conversation-not-found">
			{{ notFound }}
		</p>
		<p
			v-else-if="state === 'error'"
			:id="titleId"
			class="conversation-thread__state">
			{{ tr('The conversation could not be loaded. Try again later.') }}
		</p>
		<template v-else>
			<header class="conversation-thread__head">
				<div class="conversation-thread__title-row">
					<div class="conversation-thread__who">
						<span
							class="conversation-thread__avatar"
							aria-hidden="true"
							>{{ initials }}</span
						>
						<span class="conversation-thread__titles">
							<h2 :id="titleId" class="conversation-thread__title">
								{{ subject }}
							</h2>
							<span class="conversation-thread__byline">{{
								byline
							}}</span>
						</span>
					</div>
					<a
						v-if="recordHref"
						class="conversation-thread__record-link"
						:href="recordHref"
						data-testid="conversation-record-link">
						<AccountIcon :size="16" />
						{{ tr('Record of {name}', { name: recordShortName }) }}
						<OpenInNewIcon :size="14" />
					</a>
				</div>
				<div class="conversation-thread__chips">
					<span v-if="recordLabel" class="conversation-thread__chip">{{
						tr('about {record}', { record: recordLabel })
					}}</span>
					<span
						v-if="waiting"
						class="conversation-thread__chip conversation-thread__chip--waiting"
						data-testid="conversation-waiting">
						{{ tr('Waiting for your reply') }}
					</span>
				</div>
			</header>
			<ol class="conversation-thread__messages" :aria-label="tr('Messages')">
				<template v-for="item in items" :key="item.key">
					<li v-if="item.type === 'day'" class="conversation-thread__day">
						{{ item.label }}
					</li>
					<li
						v-else-if="item.type === 'new'"
						role="separator"
						:aria-label="tr('New messages')"
						class="conversation-thread__new"
						data-testid="conversation-new-marker">
						<span class="conversation-thread__new-line" />{{ item.label
						}}<span class="conversation-thread__new-line" />
					</li>
					<li
						v-else
						class="conversation-thread__message"
						:class="{ 'conversation-thread__message--mine': item.mine }"
						data-testid="conversation-message">
						<span
							v-if="!item.mine"
							class="conversation-thread__avatar conversation-thread__avatar--small"
							aria-hidden="true"
							>{{ item.initials }}</span
						>
						<div class="conversation-thread__column">
							<div class="conversation-thread__bubble">
								{{ item.text }}
							</div>
							<span class="conversation-thread__meta">
								{{ item.meta }}
								<span
									v-if="item.read"
									class="conversation-thread__read">
									<CheckAllIcon :size="14" />
									{{ item.read }}
								</span>
							</span>
						</div>
					</li>
				</template>
			</ol>
			<form class="conversation-thread__reply" @submit.prevent="send">
				<label :for="replyId" class="conversation-thread__reply-label">{{
					replyLabel
				}}</label>
				<NcTextArea
					:id="replyId"
					v-model="reply"
					:label="replyLabel"
					labelOutside
					resize="vertical"
					rows="3"
					:disabled="sending"
					data-testid="conversation-reply" />
				<NcNoteCard
					v-if="refused"
					type="error"
					data-testid="conversation-refused">
					{{ tr('Your reply could not be sent. Try again.') }}
				</NcNoteCard>
				<div class="conversation-thread__reply-row">
					<span class="conversation-thread__hint">{{ hint }}</span>
					<div class="conversation-thread__buttons">
						<NcButton
							variant="secondary"
							:disabled="marking"
							@click="markRead">
							{{ tr('Mark as read') }}
						</NcButton>
						<NcButton
							variant="primary"
							type="submit"
							:disabled="sending || !reply.trim()">
							<template #icon>
								<SendIcon :size="16" />
							</template>
							{{ tr('Send') }}
						</NcButton>
					</div>
				</div>
				<p class="conversation-thread__live" aria-live="polite">
					{{ live }}
				</p>
			</form>
		</template>
	</section>
</template>

<script>
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { NcButton, NcLoadingIcon, NcNoteCard, NcTextArea } from '@nextcloud/vue'
import AccountIcon from 'vue-material-design-icons/Account.vue'
import CheckAllIcon from 'vue-material-design-icons/CheckAll.vue'
import OpenInNewIcon from 'vue-material-design-icons/OpenInNew.vue'
import SendIcon from 'vue-material-design-icons/Send.vue'
import { staffMessaging } from '../../shared/portalApi.js'
import {
	initialsOf,
	isWaiting,
	notFoundWords,
	recordName,
	threadByline,
	threadItems,
	threadName,
	threadSubject,
} from './conversations.js'

export default {
	name: 'ConversationThread',

	components: {
		AccountIcon,
		CheckAllIcon,
		NcButton,
		NcLoadingIcon,
		NcNoteCard,
		NcTextArea,
		OpenInNewIcon,
		SendIcon,
	},

	props: {
		/** The id of the opened thread. */
		threadId: {
			type: String,
			required: true,
		},

		/** The thread as the list has it, or null when the list does not hold it. */
		thread: {
			type: Object,
			default: null,
		},

		/** The staff member's own subjectRef: their Nextcloud user id. */
		me: {
			type: String,
			required: true,
		},

		/** The app root and request token for the staff endpoints. */
		session: {
			type: Object,
			required: true,
		},

		/** The clock the moments are said by: `{ now, locale, timeZone }`. */
		clock: {
			type: Object,
			default: () => ({}),
		},
	},

	emits: ['read', 'replied'],

	data() {
		return {
			state: 'loading',
			messages: [],
			reply: '',
			sending: false,
			marking: false,
			refused: false,
			live: '',
		}
	},

	computed: {
		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The id of the thread's heading.
		 */
		titleId() {
			return `conversation-title-${this.threadId}`
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The id of the reply box.
		 */
		replyId() {
			return `conversation-reply-${this.threadId}`
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The resident's name, or ''.
		 */
		residentName() {
			return String(this.thread?.residentName || '').trim()
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The initials beside the subject.
		 */
		initials() {
			return initialsOf(threadName(this.thread))
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The subject.
		 */
		subject() {
			return (
				threadSubject(this.thread, this.messages) || this.tr('Conversation')
			)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} Who, when it started and how many messages.
		 */
		byline() {
			return threadByline(this.thread, this.messages, this.tr, this.clock)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The record's words, or ''.
		 */
		recordLabel() {
			return String(this.thread?.recordLabel || '').trim()
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The record's short name for the link.
		 */
		recordShortName() {
			return recordName(this.recordLabel) || this.tr('the record')
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} Where the record opens, or '' without a link of this instance.
		 */
		recordHref() {
			const url = String(this.thread?.recordUrl || '')
			return url.startsWith('/apps/') ? generateUrl(url) : ''
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {boolean} Whether the newest message is not the staff member's.
		 */
		waiting() {
			const newest = this.items.filter((item) => item.type === 'message').pop()
			return newest ? !newest.mine : isWaiting(this.thread)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {Array<object>} The day separators, the new marker and the messages.
		 */
		items() {
			return threadItems(
				this.messages,
				this.me,
				this.residentName,
				this.tr,
				this.clock,
			)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The reply box's label.
		 */
		replyLabel() {
			return this.residentName
				? this.tr('Your reply to {name}', { name: this.residentName })
				: this.tr('Your reply')
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} Who reads the reply.
		 */
		hint() {
			return this.residentName
				? this.tr('Only {name} reads this.', { name: this.residentName })
				: this.tr('Only the resident reads this.')
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The words of a thread that is not found.
		 */
		notFound() {
			return notFoundWords(this.tr)
		},
	},

	watch: {
		threadId: {
			immediate: true,
			/**
			 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
			 * @return {void}
			 */
			handler() {
				this.reply = ''
				this.refused = false
				this.live = ''
				this.open()
			},
		},
	},

	methods: {
		/**
		 * The page's words, translated.
		 *
		 * @param {string} key The English words.
		 * @param {object} [vars] The values to put in.
		 * @return {string}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		tr(key, vars = {}) {
			return t('portaliq', key, vars, undefined, { escape: false })
		},

		/**
		 * Load the messages, then mark the thread read: the "new since your
		 * last visit" marker is placed from what was unread before.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		async open() {
			const id = this.threadId
			this.state = 'loading'
			this.messages = []
			const result = await staffMessaging(
				'GET',
				`/threads/${encodeURIComponent(id)}/messages`,
				null,
				this.session,
			)
			if (id !== this.threadId) {
				return
			}
			if (result.status === 404) {
				this.state = 'missing'
				return
			}
			if (!result.ok || !Array.isArray(result.data)) {
				this.state = 'error'
				return
			}
			this.messages = result.data
			this.state = 'ready'
			await this.markRead()
		},

		/**
		 * Mark the thread read for the staff member.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		async markRead() {
			this.marking = true
			const id = this.threadId
			const result = await staffMessaging(
				'POST',
				`/threads/${encodeURIComponent(id)}/read`,
				{},
				this.session,
			)
			this.marking = false
			if (result.ok) {
				this.$emit('read', id)
			}
		},

		/**
		 * Send the reply: it shows on the right and the box empties; a refusal
		 * says so and keeps the text.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		async send() {
			const body = this.reply.trim()
			if (!body || this.sending) {
				return
			}
			this.sending = true
			this.refused = false
			const id = this.threadId
			const result = await staffMessaging(
				'POST',
				`/threads/${encodeURIComponent(id)}/messages`,
				{ body },
				this.session,
			)
			this.sending = false
			if (!result.ok) {
				this.refused = true
				this.live = this.tr('Your reply could not be sent. Try again.')
				return
			}
			const message = {
				senderRef: this.me,
				body,
				sentAt: new Date().toISOString(),
				readBy: [this.me],
			}
			this.messages = [...this.messages, message]
			this.reply = ''
			this.live = this.tr('Your reply has been sent.')
			this.$emit('replied', id, message)
		},
	},
}
</script>

<style scoped>
.conversation-thread {
	flex: 999 1 460px;
	min-width: 0;
	display: flex;
	flex-direction: column;
}

.conversation-thread__state {
	display: flex;
	gap: 8px;
	align-items: center;
	margin: 0;
	padding: 24px 22px;
	color: var(--color-text-maxcontrast);
	font-size: 15px;
}

.conversation-thread__head {
	display: flex;
	flex-direction: column;
	gap: 12px;
	padding: 18px 22px;
	border-bottom: 1px solid var(--color-border);
}

.conversation-thread__title-row {
	display: flex;
	flex-wrap: wrap;
	gap: 12px 24px;
	align-items: flex-start;
	justify-content: space-between;
}

.conversation-thread__who {
	display: flex;
	gap: 12px;
	align-items: flex-start;
	min-width: 0;
	flex: 1 1 320px;
}

.conversation-thread__avatar {
	width: 44px;
	height: 44px;
	border-radius: 50%;
	flex: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	background: var(--color-primary-element-light);
	color: var(--color-primary-element-light-text);
	font-weight: 700;
	font-size: 16px;
}

.conversation-thread__avatar--small {
	width: 40px;
	height: 40px;
	font-size: 14px;
}

.conversation-thread__titles {
	flex: 1 1 auto;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.conversation-thread__title {
	margin: 0;
	font-size: 20px;
	font-weight: 700;
	line-height: 1.25;
}

.conversation-thread__byline {
	font-size: 14px;
	color: var(--color-text-maxcontrast);
}

.conversation-thread__record-link {
	flex: none;
	display: inline-flex;
	align-items: center;
	gap: 8px;
	height: 36px;
	padding: 0 12px;
	border: 1px solid var(--color-border-dark);
	border-radius: var(--border-radius-element, 8px);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-weight: 600;
	font-size: 14px;
	text-decoration: none;
	white-space: nowrap;
}

.conversation-thread__record-link:hover,
.conversation-thread__record-link:focus-visible {
	background: var(--color-background-hover);
}

.conversation-thread__chips {
	display: flex;
	flex-wrap: wrap;
	gap: 6px 10px;
	align-items: center;
}

.conversation-thread__chip {
	display: inline-flex;
	align-items: center;
	padding: 3px 10px;
	border-radius: 12px;
	background: var(--color-primary-element-light);
	color: var(--color-primary-element-light-text);
	font-weight: 600;
	font-size: 13px;
}

.conversation-thread__chip--waiting {
	background: color-mix(
		in srgb,
		var(--color-warning) 18%,
		var(--color-main-background)
	);
	color: var(--color-warning-text);
}

.conversation-thread__messages {
	margin: 0;
	padding: 20px 22px;
	list-style: none;
	display: flex;
	flex-direction: column;
	gap: 14px;
	flex: 1 1 auto;
	background: var(--color-background-hover);
}

.conversation-thread__day {
	text-align: center;
	font-size: 13px;
	font-weight: 600;
	color: var(--color-text-maxcontrast);
}

.conversation-thread__new {
	display: flex;
	align-items: center;
	gap: 12px;
	color: var(--color-primary-element-light-text);
	font-size: 13px;
	font-weight: 700;
}

.conversation-thread__new-line {
	flex: 1 1 auto;
	height: 2px;
	background: var(--color-primary-element);
}

.conversation-thread__message {
	display: flex;
	gap: 10px;
	align-items: flex-start;
	max-width: 78%;
}

.conversation-thread__message--mine {
	justify-content: flex-end;
	align-self: flex-end;
}

.conversation-thread__column {
	display: flex;
	flex-direction: column;
	gap: 4px;
	min-width: 0;
}

.conversation-thread__message--mine .conversation-thread__column {
	align-items: flex-end;
}

.conversation-thread__bubble {
	padding: 12px 14px;
	border-radius: 12px;
	border-top-left-radius: 4px;
	background: var(--color-main-background);
	border: 1px solid var(--color-border);
	font-size: 15px;
	line-height: 1.5;
	white-space: pre-wrap;
	overflow-wrap: anywhere;
}

.conversation-thread__message--mine .conversation-thread__bubble {
	border: 0;
	border-radius: 12px;
	border-top-right-radius: 4px;
	background: var(--color-primary-element-light);
}

.conversation-thread__meta {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	align-items: center;
	font-size: 13px;
	color: var(--color-text-maxcontrast);
}

.conversation-thread__read {
	display: inline-flex;
	gap: 4px;
	align-items: center;
	color: var(--color-success-text);
}

.conversation-thread__reply {
	display: flex;
	flex-direction: column;
	gap: 10px;
	padding: 16px 22px 18px;
	border-top: 1px solid var(--color-border);
	background: var(--color-main-background);
}

.conversation-thread__reply-label {
	font-size: 15px;
	font-weight: 600;
}

.conversation-thread__reply-row {
	display: flex;
	flex-wrap: wrap;
	gap: 10px 16px;
	align-items: center;
	justify-content: space-between;
}

.conversation-thread__hint {
	font-size: 13px;
	color: var(--color-text-maxcontrast);
}

.conversation-thread__buttons {
	display: flex;
	gap: 8px;
}

.conversation-thread__live {
	position: absolute;
	width: 1px;
	height: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}
</style>
