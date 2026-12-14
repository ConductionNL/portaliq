<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- SPDX-FileCopyrightText: 2026 Conduction B.V. -->
<!--
  - The staff conversations page (board portaliq/PtRecordConversations): the
  - threads residents started with the signed-in staff member about one of
  - their records, with filters, a record choice and a search, next to the
  - opened thread. The thread in view is the route's `thread` query, so a row
  - is a link and the address names the open conversation.
  -
  - @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
  -->
<template>
	<div class="record-conversations" data-testid="record-conversations">
		<section class="record-conversations__intro">
			<div class="record-conversations__title-row">
				<h1 class="record-conversations__title">
					{{ tr('Conversations') }}
				</h1>
				<NcButton
					v-if="threads.length > 0"
					variant="secondary"
					:disabled="markingAll || unreadListed.length === 0"
					data-testid="conversations-mark-all"
					@click="markAllRead">
					<template #icon>
						<CheckAllIcon :size="16" />
					</template>
					{{ tr('Mark all as read') }}
				</NcButton>
			</div>
			<p v-if="threads.length > 0" class="record-conversations__summary">
				{{ summary }}
			</p>
		</section>

		<p v-if="loading" class="record-conversations__state">
			<NcLoadingIcon :size="20" />
			{{ tr('Loading your conversations') }}
		</p>
		<NcNoteCard v-else-if="loadFailed" type="error">
			{{ tr('Your conversations could not be loaded. Try again later.') }}
		</NcNoteCard>
		<NcEmptyContent
			v-else-if="threads.length === 0 && !openId"
			:name="empty.title"
			:description="empty.text"
			data-testid="conversations-empty">
			<template #icon>
				<ForumOutlineIcon />
			</template>
		</NcEmptyContent>
		<template v-else>
			<div class="record-conversations__toolbar">
				<button
					v-for="button in filters"
					:key="button.key"
					type="button"
					class="record-conversations__filter"
					:aria-pressed="button.pressed ? 'true' : 'false'"
					:data-testid="`conversations-filter-${button.key}`"
					@click="filter = button.key">
					{{ button.label
					}}<span class="record-conversations__filter-count">{{
						button.count
					}}</span>
				</button>
				<span class="record-conversations__spacer" />
				<label
					for="record-conversations-record"
					class="record-conversations__record-label"
					>{{ tr('About') }}</label
				>
				<select
					id="record-conversations-record"
					v-model="record"
					class="record-conversations__record"
					data-testid="conversations-record">
					<option
						v-for="option in records"
						:key="option.key"
						:value="option.key">
						{{ option.label }}
					</option>
				</select>
			</div>

			<div class="record-conversations__panel">
				<nav
					class="record-conversations__list"
					:aria-label="tr('Conversations')">
					<div class="record-conversations__search">
						<NcTextField
							v-model="query"
							type="search"
							:label="tr('Search by name, record or subject')"
							data-testid="conversations-search">
							<template #icon>
								<MagnifyIcon :size="18" />
							</template>
						</NcTextField>
					</div>
					<ul class="record-conversations__rows">
						<li
							v-for="row in rows"
							:key="row.id"
							class="record-conversations__row-item">
							<router-link
								:to="{ query: { ...$route.query, thread: row.id } }"
								class="record-conversations__row"
								:class="{
									'record-conversations__row--current':
										row.id === openId,
								}"
								:aria-current="
									row.id === openId ? 'page' : undefined
								"
								data-testid="conversation-row">
								<span
									class="record-conversations__avatar"
									aria-hidden="true"
									>{{ row.initials }}</span
								>
								<span class="record-conversations__row-body">
									<span class="record-conversations__row-top">
										<span
											class="record-conversations__name"
											:class="{
												'record-conversations__name--unread':
													row.unread > 0,
											}"
											>{{ row.name }}</span
										>
										<span class="record-conversations__when">{{
											row.when
										}}</span>
									</span>
									<span
										v-if="row.record"
										class="record-conversations__about"
										>{{ row.record }}</span
									>
									<span
										class="record-conversations__subject"
										:class="{
											'record-conversations__subject--unread':
												row.unread > 0,
										}"
										>{{ row.subject }}</span
									>
									<span class="record-conversations__preview-row">
										<span
											class="record-conversations__preview"
											>{{ row.preview }}</span
										>
										<span
											v-if="row.unread > 0"
											class="record-conversations__badge"
											:aria-label="row.unreadLabel"
											data-testid="conversation-unread"
											>{{ row.unread }}</span
										>
									</span>
								</span>
							</router-link>
						</li>
						<li
							v-if="rows.length === 0"
							class="record-conversations__none">
							{{ tr('No conversations match.') }}
						</li>
					</ul>
					<div class="record-conversations__footer">
						{{ footer }}
					</div>
				</nav>
				<ConversationThread
					v-if="openId"
					:threadId="openId"
					:thread="openThread"
					:me="me"
					:session="session"
					:clock="clock"
					@read="onRead"
					@replied="onReplied" />
				<p v-else class="record-conversations__choose">
					{{ tr('Choose a conversation to read it and reply.') }}
				</p>
			</div>
		</template>
	</div>
</template>

<script>
import { getCurrentUser, getRequestToken } from '@nextcloud/auth'
import { getLanguage, translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import {
	NcButton,
	NcEmptyContent,
	NcLoadingIcon,
	NcNoteCard,
	NcTextField,
} from '@nextcloud/vue'
import CheckAllIcon from 'vue-material-design-icons/CheckAll.vue'
import ForumOutlineIcon from 'vue-material-design-icons/ForumOutline.vue'
import MagnifyIcon from 'vue-material-design-icons/Magnify.vue'
import ConversationThread from './ConversationThread.vue'
import { staffMessaging } from '../../shared/portalApi.js'
import {
	emptyWords,
	filterButtons,
	listedThreads,
	listFooter,
	pageSummary,
	recordChoices,
	threadId,
	threadRow,
} from './conversations.js'
import { setConversationsCounter } from './conversationsCounter.js'

export default {
	name: 'RecordConversationsView',

	components: {
		CheckAllIcon,
		ConversationThread,
		ForumOutlineIcon,
		MagnifyIcon,
		NcButton,
		NcEmptyContent,
		NcLoadingIcon,
		NcNoteCard,
		NcTextField,
	},

	data() {
		return {
			threads: [],
			loading: true,
			loadFailed: false,
			markingAll: false,
			filter: 'all',
			record: '',
			query: '',
			me: getCurrentUser()?.uid || '',
			session: {
				appRoot: generateUrl('/apps/portaliq'),
				requestToken: getRequestToken() || '',
			},

			clock: { now: new Date(), locale: getLanguage() },
		}
	},

	computed: {
		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {object} What the staff member chose above the list.
		 */
		choice() {
			return { filter: this.filter, record: this.record, query: this.query }
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {Array<object>} The listed threads.
		 */
		listed() {
			return listedThreads(this.threads, this.choice)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {Array<object>} The listed threads with unread messages.
		 */
		unreadListed() {
			return this.listed.filter(
				(thread) => Number(thread?.summary?.unread) > 0,
			)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {Array<object>} The rows of the list.
		 */
		rows() {
			return this.listed.map((thread) =>
				threadRow(thread, this.tr, this.clock),
			)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {Array<object>} The filter buttons with their counts.
		 */
		filters() {
			return filterButtons(this.threads, this.choice, this.tr)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {Array<object>} The record choice.
		 */
		records() {
			return recordChoices(this.threads, this.tr)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The words under the title.
		 */
		summary() {
			return pageSummary(this.threads, this.tr)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The words under the list.
		 */
		footer() {
			return listFooter(this.listed.length, this.threads.length, this.tr)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {{title: string, text: string}} The words of the empty page.
		 */
		empty() {
			return emptyWords(this.tr)
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {string} The id of the opened thread, or ''.
		 */
		openId() {
			return String(this.$route?.query?.thread || '')
		},

		/**
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 * @return {object|null} The opened thread as the list has it.
		 */
		openThread() {
			return (
				this.threads.find((thread) => threadId(thread) === this.openId)
				|| null
			)
		},
	},

	created() {
		this.load()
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
		 * Load the staff member's threads.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		async load() {
			this.loading = true
			const result = await staffMessaging(
				'GET',
				'/threads',
				null,
				this.session,
			)
			this.loading = false
			this.loadFailed = !result.ok || !Array.isArray(result.data)
			this.threads = this.loadFailed ? [] : result.data
			this.clock = { ...this.clock, now: new Date() }
			setConversationsCounter(this.threads)
		},

		/**
		 * Change one thread's summary and set the menu counter again.
		 *
		 * @param {string} id The thread id.
		 * @param {object} change The summary fields that change.
		 * @return {void}
		 */
		updateSummary(id, change) {
			this.threads = this.threads.map((thread) =>
				threadId(thread) === id
					? {
							...thread,
							summary: { ...(thread.summary || {}), ...change },
						}
					: thread,
			)
			setConversationsCounter(this.threads)
		},

		/**
		 * The opened thread was marked read: its badge goes.
		 *
		 * @param {string} id The thread id.
		 * @return {void}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		onRead(id) {
			this.updateSummary(id, { unread: 0 })
		},

		/**
		 * A reply was sent: it is the thread's newest message now.
		 *
		 * @param {string} id The thread id.
		 * @param {object} message The sent message.
		 * @return {void}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		onReplied(id, message) {
			this.updateSummary(id, {
				lastBody: message.body,
				lastSentAt: message.sentAt,
				lastFromMe: true,
			})
		},

		/**
		 * Mark every listed thread with unread messages read.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
		 */
		async markAllRead() {
			this.markingAll = true
			for (const thread of this.unreadListed) {
				const id = threadId(thread)
				const result = await staffMessaging(
					'POST',
					`/threads/${encodeURIComponent(id)}/read`,
					{},
					this.session,
				)
				if (result.ok) {
					this.updateSummary(id, { unread: 0 })
				}
			}
			this.markingAll = false
		},
	},
}
</script>

<style scoped>
.record-conversations {
	display: flex;
	flex-direction: column;
	gap: 20px;
	box-sizing: border-box;
	width: 100%;
	max-width: 1240px;
	padding: 24px 28px;
}

.record-conversations__intro {
	display: flex;
	flex-direction: column;
	gap: 6px;
	padding: 4px 0 8px;
}

.record-conversations__title-row {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: flex-start;
	gap: 12px 24px;
}

.record-conversations__title {
	flex: 1 1 320px;
	min-width: 0;
	margin: 0;
	font-size: 28px;
	font-weight: 700;
	line-height: 1.2;
}

.record-conversations__summary {
	margin: 0;
	font-size: 15px;
	color: var(--color-text-maxcontrast);
}

.record-conversations__state {
	display: flex;
	gap: 8px;
	align-items: center;
	color: var(--color-text-maxcontrast);
}

.record-conversations__toolbar {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	align-items: center;
}

.record-conversations__filter {
	display: flex;
	align-items: center;
	gap: 8px;
	height: 38px;
	margin: 0;
	padding: 0 14px;
	border: 1px solid var(--color-border-dark);
	border-radius: 19px;
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-weight: 600;
	font-size: 14px;
	cursor: pointer;
}

.record-conversations__filter[aria-pressed='true'] {
	border-color: var(--color-main-text);
	background: var(--color-main-text);
	color: var(--color-main-background);
}

.record-conversations__filter-count {
	padding: 1px 7px;
	border-radius: 10px;
	background: var(--color-background-dark);
	color: var(--color-main-text);
	font-size: 12px;
}

.record-conversations__filter[aria-pressed='true']
	.record-conversations__filter-count {
	background: color-mix(
		in srgb,
		var(--color-main-background) 22%,
		var(--color-main-text)
	);
	color: var(--color-main-background);
}

.record-conversations__spacer {
	flex: 1;
}

.record-conversations__record-label {
	font-size: 14px;
	font-weight: 600;
}

.record-conversations__record {
	height: 36px;
	min-width: 220px;
	margin: 0;
	padding: 0 10px;
	border: 1px solid var(--color-border-dark);
	border-radius: var(--border-radius-element, 8px);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 14px;
}

.record-conversations__panel {
	display: flex;
	flex-wrap: wrap;
	align-items: stretch;
	overflow: hidden;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
}

.record-conversations__list {
	flex: 1 1 300px;
	max-width: 360px;
	display: flex;
	flex-direction: column;
	border-inline-end: 1px solid var(--color-border);
	background: var(--color-main-background);
}

.record-conversations__search {
	padding: 12px 14px;
	border-bottom: 1px solid var(--color-border);
}

.record-conversations__rows {
	flex: 1 1 auto;
	margin: 0;
	padding: 0;
	list-style: none;
}

.record-conversations__row-item {
	border-bottom: 1px solid var(--color-border);
}

.record-conversations__row {
	display: flex;
	gap: 12px;
	align-items: flex-start;
	padding: 14px 16px;
	color: var(--color-main-text);
	text-decoration: none;
}

.record-conversations__row:hover,
.record-conversations__row:focus-visible {
	background: var(--color-background-hover);
}

.record-conversations__row--current,
.record-conversations__row--current:hover {
	background: var(--color-primary-element-light);
	box-shadow: inset 3px 0 0 var(--color-primary-element);
}

.record-conversations__avatar {
	width: 40px;
	height: 40px;
	border-radius: 50%;
	flex: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	background: var(--color-primary-element-light);
	color: var(--color-primary-element-light-text);
	font-weight: 700;
	font-size: 14px;
}

.record-conversations__row--current .record-conversations__avatar {
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
}

.record-conversations__row-body {
	flex: 1 1 auto;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 3px;
}

.record-conversations__row-top {
	display: flex;
	gap: 8px;
	align-items: baseline;
	justify-content: space-between;
}

.record-conversations__name {
	font-size: 15px;
	font-weight: 600;
}

.record-conversations__name--unread,
.record-conversations__subject--unread {
	font-weight: 700;
}

.record-conversations__when,
.record-conversations__about {
	font-size: 13px;
	color: var(--color-text-maxcontrast);
}

.record-conversations__when {
	white-space: nowrap;
}

.record-conversations__subject {
	font-size: 14px;
	font-weight: 500;
}

.record-conversations__preview-row {
	display: flex;
	gap: 8px;
	align-items: center;
}

.record-conversations__preview {
	flex: 1 1 auto;
	min-width: 0;
	overflow: hidden;
	font-size: 14px;
	color: var(--color-text-maxcontrast);
	white-space: nowrap;
	text-overflow: ellipsis;
}

.record-conversations__badge {
	flex: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	box-sizing: border-box;
	min-width: 22px;
	height: 22px;
	padding: 0 7px;
	border-radius: 11px;
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
	font-size: 12px;
	font-weight: 700;
}

.record-conversations__none,
.record-conversations__choose {
	margin: 0;
	padding: 24px 22px;
	color: var(--color-text-maxcontrast);
}

.record-conversations__choose {
	flex: 999 1 460px;
	min-width: 0;
}

.record-conversations__footer {
	padding: 12px 16px;
	border-top: 1px solid var(--color-border);
	font-size: 13px;
	color: var(--color-text-maxcontrast);
}
</style>
