<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	An `inbox` block: the resident's newest messages, of one inbox collection
	or of every inbox, unread first. An unread row carries "Nieuw". A row
	opens the record it is about when a page shows it, else the inbox; "Alle
	berichten" always leads to the inbox.
-->
<template>
	<section
		class="pq-inbox-block"
		:aria-labelledby="label ? headingId : undefined"
		data-testid="mijn-inbox-block">
		<!-- Recent changes carry "Alles gezien" beside their heading while
		     any is unread (board MyOverview, "Recent"). -->
		<div v-if="label && recent" class="pq-inbox-block__head">
			<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
				{{ label }}
			</component>
			<button
				v-if="entries.some((entry) => entry.unread)"
				type="button"
				class="utrecht-button utrecht-button--subtle pq-inbox-block__seen"
				:disabled="marking"
				data-testid="mijn-inbox-all-seen"
				@click="markAllSeen">
				{{ tr('All seen') }}
			</button>
		</div>
		<!-- The plain list carries "Alle berichten" beside its heading
		     (zuiddrecht-resident-pages-match-the-boards). -->
		<div v-else-if="label && (plain || senders)" class="pq-inbox-block__head">
			<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
				{{ label }}
			</component>
			<a
				class="utrecht-link pq-inbox-block__all-link"
				:href="allHref"
				data-testid="mijn-inbox-all"
				@click="openAll"
				>{{ allText }}</a
			>
		</div>
		<component
			:is="`h${level}`"
			v-else-if="label"
			:id="headingId"
			class="utrecht-heading-3">
			{{ label }}
		</component>
		<Skeleton
			v-if="messages === null && !failed"
			:label="tr('Loading')"
			:rows="2" />
		<LoadError
			v-else-if="failed"
			:text="tr('Your messages could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="retry" />
		<EmptyState
			v-else-if="entries.length === 0"
			:text="
				recent
					? tr('Nothing has changed on your records lately.')
					: tr('You have no messages yet.')
			" />
		<!-- Recent changes: a mark, the change as a link with its line under
		     it, and the day at the end. -->
		<ul v-else-if="recent" class="pq-inbox-block__plain pq-inbox-block__recent">
			<li
				v-for="entry in entries"
				:key="entry.key"
				class="pq-inbox-block__plain-row"
				data-testid="mijn-inbox-recent-row">
				<span class="pq-inbox-block__plain-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" focusable="false">
						<path
							d="M13,9H18.5L13,3.5V9M6,2H14L20,8V20A2,2 0 0,1 18,22H6C4.89,22 4,21.1 4,20V4C4,2.89 4.89,2 6,2M6,20H18V11H11V4H6V20Z" />
					</svg>
				</span>
				<span class="pq-inbox-block__recent-words">
					<a
						class="utrecht-link pq-inbox-block__plain-title"
						:class="{
							'pq-inbox-block__plain-title--unread': entry.unread,
						}"
						:href="hrefOf(entry.route)"
						@click="openRow($event, entry)"
						>{{ entry.title }}</a
					>
					<span v-if="entry.summary" class="pq-inbox-block__recent-line">{{
						entry.summary
					}}</span>
				</span>
				<span class="pq-inbox-block__plain-day">{{ entry.day }}</span>
			</li>
		</ul>
		<!-- Messages by sender (board conduction/PtHome "Berichten"): the
		     sender's initials in a mark, the sender and the day, the subject
		     and the first line of the text; the whole row opens the message. -->
		<ul v-else-if="senders" class="pq-inbox-block__senders">
			<li
				v-for="entry in entries"
				:key="entry.key"
				class="pq-inbox-block__sender-row"
				data-testid="mijn-inbox-sender-row">
				<a
					class="pq-inbox-block__sender-link"
					:class="{ 'pq-inbox-block__sender-link--unread': entry.unread }"
					:href="hrefOf(entry.route)"
					@click="openRow($event, entry)">
					<span
						v-if="entry.initials"
						class="pq-inbox-block__sender-mark"
						aria-hidden="true"
						>{{ entry.initials }}</span
					>
					<span class="pq-inbox-block__sender-words">
						<span class="pq-inbox-block__sender-top">
							<strong class="pq-inbox-block__sender-name">{{
								entry.sender
							}}</strong>
							<span class="pq-inbox-block__sender-day">{{
								entry.day
							}}</span>
						</span>
						<span class="pq-inbox-block__sender-subject"
							><span v-if="entry.unread" class="sr-only"
								>{{ tr('New') }}: </span
							>{{ entry.title }}</span
						>
						<span
							v-if="entry.summary"
							class="pq-inbox-block__sender-preview"
							data-testid="mijn-inbox-sender-preview"
							>{{ entry.summary }}</span
						>
					</span>
				</a>
			</li>
		</ul>
		<!-- The plain list with the portal's line (board rijkshuisstijl/PtOverview):
		     a square while unread, the title over "sender · day". -->
		<ul
			v-else-if="plain && lined"
			class="pq-inbox-block__plain pq-inbox-block__plain--lined">
			<li
				v-for="entry in entries"
				:key="entry.key"
				class="pq-inbox-block__plain-row"
				data-testid="mijn-inbox-plain-row">
				<span
					class="pq-inbox-block__dot"
					:class="{ 'pq-inbox-block__dot--unread': entry.unread }"
					aria-hidden="true" />
				<span class="pq-inbox-block__recent-words">
					<a
						class="utrecht-link pq-inbox-block__plain-title"
						:class="{
							'pq-inbox-block__plain-title--unread': entry.unread,
						}"
						:href="hrefOf(entry.route)"
						@click="openRow($event, entry)"
						><span v-if="entry.unread" class="sr-only"
							>{{ tr('New') }}: </span
						>{{ entry.title }}</a
					>
					<span
						v-if="entry.line"
						class="pq-inbox-block__recent-line"
						data-testid="mijn-inbox-line"
						>{{ entry.line }}</span
					>
				</span>
			</li>
		</ul>
		<!-- The plain list: a title and the day, no badge, no chevron. -->
		<ul v-else-if="plain" class="pq-inbox-block__plain">
			<li
				v-for="entry in entries"
				:key="entry.key"
				class="pq-inbox-block__plain-row"
				data-testid="mijn-inbox-plain-row">
				<span class="pq-inbox-block__plain-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" focusable="false">
						<path
							d="M20,8L12,13L4,8V6L12,11L20,6M20,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V6C22,4.89 21.1,4 20,4Z" />
					</svg>
				</span>
				<a
					class="utrecht-link pq-inbox-block__plain-title"
					:class="{ 'pq-inbox-block__plain-title--unread': entry.unread }"
					:href="hrefOf(entry.route)"
					@click="openRow($event, entry)"
					>{{ entry.title }}</a
				>
				<span class="pq-inbox-block__plain-day">{{ entry.day }}</span>
			</li>
		</ul>
		<template v-else>
			<ul class="pq-inbox-block__list">
				<ActionRow
					v-for="entry in entries"
					:key="entry.key"
					:title="entry.title"
					:meta="entry.meta"
					:route="entry.route"
					:unread="entry.unread"
					:badges="
						entry.unread ? [{ text: tr('New'), state: 'success' }] : []
					"
					@open="open(entry)" />
			</ul>
			<p class="utrecht-paragraph pq-inbox-block__all">
				<a class="utrecht-link" :href="allHref" @click="openAll">
					{{ allText }}
				</a>
			</p>
		</template>
	</section>
</template>

<script>
import ActionRow from './ActionRow.vue'
import EmptyState from './EmptyState.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { routeForNav } from '../../../shared/portalNav.js'
import { filledLine } from '../../lib/recordHead.js'
import {
	keepRecordToOpen,
	recordRoute,
	sessionStore,
} from '../../pages/inbox/inbox.js'
import { messageRoute, senderOf } from '../../pages/inbox/message.js'
import { dayInWords } from './cases.js'
import { inboxCount, inboxRows, receivedInWords, senderInitials } from './rows.js'
import { siteHref } from './siteHref.js'
import { mijnTranslator } from './translator.js'

import '@utrecht/button-css/dist/index.css'

const DAY_MS = 24 * 60 * 60 * 1000

/**
 * The first line of a message's text, without markup, at most 160 characters.
 *
 * @param {*} body The message body.
 * @return {string} The line.
 */
function firstLine(body) {
	const text = String(body ?? '')
		.replace(/<[^>]*>/g, ' ')
		.split(/\r?\n/)
		.map((line) => line.trim())
		.find((line) => line !== '')
	return text ? text.replace(/\s+/g, ' ').slice(0, 160) : ''
}

/** The site route of the inbox, as the shell builds it. */
const INBOX_ROUTE = routeForNav({ special: 'inbox' })

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export default {
	name: 'InboxBlock',

	components: { ActionRow, EmptyState, LoadError, Skeleton },

	props: {
		/** The normalised block: `collection?`, `limit?`, `label?`. */
		block: { type: Object, required: true },
		/** The shared portal api (`fetchInbox`). */
		api: { type: Object, default: null },
		/** The app of the contribution the block belongs to. */
		app: { type: String, default: '' },
		/** The open record, when the block narrows to it (`recordField`). */
		record: { type: Object, default: null },
		/** Every navigation entry, to find the page that shows a record. */
		nav: { type: Array, default: () => [] },
		/** The heading level of the block's label. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Messages to start from, for a test. */
		initialMessages: { type: Array, default: null },
		/** Today; a test passes a fixed day. */
		today: { type: Date, default: null },
	},

	emits: ['navigate'],

	data() {
		return {
			messages: this.initialMessages,
			failed: false,
			marking: false,
		}
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The block's heading, or ''.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		label() {
			return this.block?.label || ''
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		headingId() {
			return `pq-inbox-${String(this.block?.collection || 'all').replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * The messages about the open record when the block names a
		 * `recordField` (REQ-SMO-025); every message otherwise. Without an
		 * open record such a block shows none.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-tasks-and-inbox-blocks-may-narrow-to-the-open-record-and-leave-rows-out-by-a-lookup-req-smo-025
		 */
		aboutTheRecord() {
			const field = this.block?.recordField
			if (!field) {
				return this.messages
			}
			const id = String(
				this.record?.id
					|| this.record?.uuid
					|| this.record?.['@self']?.id
					|| '',
			)
			return (this.messages || []).filter(
				(message) => id !== '' && String(message?.[field] ?? '') === id,
			)
		},

		/**
		 * @return {string} The inbox's real address.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		allHref() {
			return siteHref(INBOX_ROUTE)
		},

		/**
		 * "Alle berichten", with how many there are once they are read when the
		 * portal asks for it (`allCount`, board rijkshuisstijl/PtOverview:
		 * "Alle berichten (14)").
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-count-the-link-to-all-messages-or-all-cases
		 */
		allText() {
			const text = this.tr('All messages')
			if (
				this.block?.allCount !== true
				|| !Array.isArray(this.aboutTheRecord)
			) {
				return text
			}
			return `${text} (${inboxCount(this.aboutTheRecord, this.block, this.app)})`
		},

		/**
		 * @return {boolean} Whether the block draws the plain list.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		plain() {
			return this.block?.display === 'list'
		},

		/**
		 * Whether the block lists recent changes to the resident's records:
		 * only messages about a record, each with its first line.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-inbox-block-may-list-recent-changes-to-the-residents-records
		 */
		recent() {
			return this.block?.display === 'recent'
		},

		/**
		 * Whether the block lists the messages by sender (board
		 * conduction/PtHome "Berichten").
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-overview-inbox-may-list-its-messages-by-sender
		 */
		senders() {
			return this.block?.display === 'senders'
		},

		/**
		 * Whether the portal gives each row a line under its title
		 * (blockLayout `line`, "{senderRole} · {day}").
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		lined() {
			return typeof this.block?.line === 'string' && this.block.line !== ''
		},

		/**
		 * The rows on screen, each with where it leads.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		entries() {
			const source = this.recent
				? (this.aboutTheRecord || []).filter(
						(message) => message?.recordLink?.id,
					)
				: this.aboutTheRecord
			return inboxRows(source, this.block, this.app).map((message, index) =>
				this.entryOf(message, index),
			)
		},
	},

	/**
	 * Read on arrival.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
	 */
	created() {
		if (this.messages === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * One row on screen: the message with its words and where it leads.
		 *
		 * @param {object} message The message.
		 * @param {number} index Its place in the list.
		 * @return {object} The row.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		entryOf(message, index) {
			const sender = senderOf(message)
			return {
				key: String(message.id || message.uuid || index),
				title: message.subject || '',
				meta: this.metaOf(message, sender),
				unread: message.read !== true,
				summary: firstLine(message.body),
				sender,
				initials: senderInitials(sender),
				message,
				...this.whereTo(message),
				day: this.dayOf(message.receivedAt),
				line: this.lineOf(message),
			}
		},

		/**
		 * Where a row leads: the message's own page, else the page that shows
		 * the record it is about, else the inbox (a-resident-opens-one-message
		 * T06). `link` is the record link only when the row opens the record.
		 *
		 * @param {object} message The message.
		 * @return {{link: object|null, route: string}}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		whereTo(message) {
			const link = message.recordLink?.id ? message.recordLink : null
			const recordAt = link ? recordRoute(this.nav, link) : null
			const own = messageRoute(message, INBOX_ROUTE)
			return {
				link: !own && recordAt ? link : null,
				route: own || recordAt || INBOX_ROUTE,
			}
		},

		/**
		 * The action row's line: the sender and when the message came in.
		 *
		 * @param {object} message The message.
		 * @param {string} sender Its sender line.
		 * @return {string}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		metaOf(message, sender) {
			const when = receivedInWords(
				message.receivedAt,
				this.today || new Date(),
				this.tr,
				this.locale,
			)
			return [sender, when].filter(Boolean).join(', ')
		},

		/**
		 * The portal's own line under a row's title (blockLayout `line`), or ''.
		 *
		 * @param {object} message The message.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		lineOf(message) {
			if (!this.lined) {
				return ''
			}
			return filledLine(
				this.block.line,
				{ ...message, day: this.dayOf(message.receivedAt) },
				this.locale,
			)
		},

		/**
		 * The day a message came in, as the plain list says it: "vandaag",
		 * "gisteren", else the day in words.
		 *
		 * @param {string} value An ISO date-time.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		dayOf(value) {
			const at = value ? new Date(value) : null
			if (!at || Number.isNaN(at.getTime())) {
				return ''
			}
			const today = this.today || new Date()
			const midnight = (d) =>
				new Date(d.getFullYear(), d.getMonth(), d.getDate())
			const days = Math.round(
				(midnight(today).getTime() - midnight(at).getTime()) / DAY_MS,
			)
			if (days === 0) {
				return this.tr('today')
			}
			if (days === 1) {
				return this.tr('yesterday')
			}
			return dayInWords(value, today, this.locale)
		},

		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its real address.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * A plain click on a row of the plain list stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} entry The row.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		openRow(event, entry) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.open(entry)
		},

		/**
		 * Read the unified inbox; a read that fails says so, it is not empty.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		async load() {
			let answer
			try {
				answer = await this.api?.fetchInbox?.()
			} catch {
				answer = null
			}
			this.failed = !Array.isArray(answer)
			this.messages = Array.isArray(answer) ? answer : []
		},

		/**
		 * Try the read again after it failed, showing the skeleton meanwhile.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-loading-and-empty-states-must-say-what-is-happening-req-smo-009
		 */
		/**
		 * Mark every unread change in the list read, as the inbox marks a message.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-inbox-block-may-list-recent-changes-to-the-residents-records
		 */
		async markAllSeen() {
			this.marking = true
			const seen = new Set()
			for (const entry of this.entries.filter((row) => row.unread)) {
				const result = await this.api?.markMessageRead?.(entry.message)
				if (result?.ok) {
					seen.add(entry.message)
				}
			}
			this.messages = (this.messages || []).map((message) =>
				seen.has(message) ? { ...message, read: true } : message,
			)
			this.marking = false
		},

		async retry() {
			this.failed = false
			this.messages = null
			await this.load()
		},

		/**
		 * Open a row: its record when a page shows it, else the inbox.
		 *
		 * @param {object} entry The row.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		open(entry) {
			if (entry.link) {
				keepRecordToOpen(sessionStore(), entry.link)
			}
			this.$emit('navigate', entry.route)
		},

		/**
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		openAll(event) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', INBOX_ROUTE)
		},
	},
}
</script>

<style scoped>
.pq-inbox-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-inbox-block__list {
	margin: 0;
	padding: 0;
}

.pq-inbox-block__all {
	margin-block-start: var(--utrecht-space-block-sm, 0.5rem);
}

/* The plain list (zuiddrecht-resident-pages-match-the-boards): hairlines
   between the rows, a round mark, the title as a link, the day at the end. */
.pq-inbox-block__head {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: baseline;
	gap: 0.5rem;
}

.pq-inbox-block__head > * {
	margin: 0;
}

/* The head link takes the shared head-link tokens, like WidgetHeading. The
   head class lifts it above `.utrecht-link:any-link`, which ties otherwise. */
.pq-inbox-block__head .pq-inbox-block__all-link {
	font-size: var(--nldesign-website-head-link-font-size, inherit);
	font-weight: var(--nldesign-website-head-link-font-weight, 600);
	text-decoration-line: var(
		--nldesign-website-head-link-text-decoration,
		var(
			--_utrecht-link-state-text-decoration,
			var(--utrecht-link-text-decoration, underline)
		)
	);
}

.pq-inbox-block__head .pq-inbox-block__all-link:is(:hover, :focus-visible) {
	text-decoration-line: underline;
}

/* Recent changes: the change and its line stacked, the button plain. A zero
   basis keeps a long first line inside the column, so the mark and the day stay
   on the row (board MyOverview "Recent") instead of the row wrapping. */
.pq-inbox-block__recent-words {
	display: flex;
	flex: 1 1 0;
	flex-direction: column;
	gap: 0.125rem;
	min-inline-size: 0;
}

.pq-inbox-block__recent-line {
	color: var(--nldesign-color-text-muted, var(--utrecht-color-grey-30, inherit));
}

.pq-inbox-block__seen {
	font-weight: 600;
}

.pq-inbox-block__plain {
	margin: 0;
	padding: 0;
	list-style: none;
	border-block-start: 1px solid var(--nldesign-color-border, currentcolor);
}

.pq-inbox-block__plain-row {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-start;
	justify-content: space-between;
	gap: 0.5rem 0.875rem;
	padding-block: 1rem;
	border-block-end: 1px solid var(--nldesign-color-border, currentcolor);
}

.pq-inbox-block__plain-mark {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: 36px;
	block-size: 36px;
	border-radius: 50%;
	background: var(--nldesign-color-primary-light, transparent);
	color: var(
		--nldesign-color-primary-light-text,
		var(--nldesign-color-primary, currentcolor)
	);
}

.pq-inbox-block__plain-mark svg {
	inline-size: 20px;
	block-size: 20px;
	fill: currentcolor;
}

.pq-inbox-block__plain-title {
	flex: 1 1 auto;
	font-size: 1.125rem;
	font-weight: 600;
}

.pq-inbox-block__plain-day {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.9375rem;
}
/* The lined plain list (board rijkshuisstijl/PtOverview): a small square
   while unread, the title over the sender and the day, no mark. */
.pq-inbox-block__plain--lined .pq-inbox-block__plain-row {
	flex-wrap: nowrap;
	justify-content: flex-start;
	gap: 0.875rem;
	padding-block: 0.875rem;
}

.pq-inbox-block__plain--lined .pq-inbox-block__plain-title {
	font-size: 1rem;
	color: inherit;
	/* A theme may draw the row's title without its line, the line on hover
	   and focus (board rijkshuisstijl/PtOverview); default underlined. */
	text-decoration-line: var(
		--nldesign-website-account-row-title-text-decoration-line,
		underline
	);
}

.pq-inbox-block__plain--lined .pq-inbox-block__plain-title:hover,
.pq-inbox-block__plain--lined .pq-inbox-block__plain-title:focus-visible {
	text-decoration-line: underline;
}

.pq-inbox-block__plain--lined .pq-inbox-block__recent-line {
	font-size: 0.875rem;
}

.pq-inbox-block__dot {
	flex: none;
	inline-size: 0.625rem;
	block-size: 0.625rem;
	margin-block-start: 0.375rem;
}

.pq-inbox-block__dot--unread {
	background-color: var(--nldesign-color-primary, currentcolor);
}
/* Messages by sender (board conduction/PtHome "Berichten"): a hairline
   between the rows, the mark, then sender and day over the subject and the
   first line. A portal sizes and shapes the mark through its tokens; without
   them it is a round mark in the primary colour, pale once read. */
.pq-inbox-block__senders {
	margin: 0;
	padding: 0;
	list-style: none;
	border-block-start: var(
		--nldesign-website-inbox-sender-border,
		1px solid var(--nldesign-color-border, currentcolor)
	);
}

.pq-inbox-block__sender-row + .pq-inbox-block__sender-row {
	border-block-start: var(
		--nldesign-website-inbox-sender-border,
		1px solid var(--nldesign-color-border, currentcolor)
	);
}

.pq-inbox-block__sender-link {
	display: grid;
	grid-template-columns: auto minmax(0, 1fr);
	align-items: var(--nldesign-website-inbox-sender-align, start);
	gap: var(--nldesign-website-inbox-sender-gap, 0.75rem);
	padding-block: var(--nldesign-website-inbox-sender-padding-block, 0.875rem);
	padding-inline: var(--nldesign-website-inbox-sender-padding-inline, 0);
	color: inherit;
	text-decoration: none;
}

.pq-inbox-block__sender-link:hover {
	background-color: var(
		--nldesign-website-inbox-sender-hover-background,
		transparent
	);
}

.pq-inbox-block__sender-mark {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-inbox-sender-mark-size, 2.25rem);
	block-size: var(
		--nldesign-website-inbox-sender-mark-block-size,
		var(--nldesign-website-inbox-sender-mark-size, 2.25rem)
	);
	border-radius: var(--nldesign-website-inbox-sender-mark-radius, 50%);
	clip-path: var(--nldesign-website-inbox-sender-mark-clip-path, none);
	background-color: var(
		--nldesign-website-inbox-sender-mark-read-background,
		var(--nldesign-color-primary-light, Canvas)
	);
	color: var(
		--nldesign-website-inbox-sender-mark-read-color,
		var(--nldesign-color-primary, CanvasText)
	);
	font-size: var(--nldesign-website-inbox-sender-mark-font-size, 0.75rem);
	font-weight: 700;
}

.pq-inbox-block__sender-link--unread .pq-inbox-block__sender-mark {
	background-color: var(
		--nldesign-website-inbox-sender-mark-background,
		var(--nldesign-color-primary, CanvasText)
	);
	color: var(
		--nldesign-website-inbox-sender-mark-color,
		var(--nldesign-color-primary-contrast, Canvas)
	);
}

.pq-inbox-block__sender-words {
	display: flex;
	flex-direction: column;
	gap: 0.1875rem;
	min-inline-size: 0;
}

.pq-inbox-block__sender-top {
	display: flex;
	justify-content: space-between;
	gap: 0.5rem;
}

.pq-inbox-block__sender-name,
.pq-inbox-block__sender-subject {
	font-size: var(--nldesign-website-inbox-sender-font-size, 0.875rem);
	font-weight: var(--nldesign-website-inbox-sender-read-font-weight, 500);
}

.pq-inbox-block__sender-link--unread
	:is(.pq-inbox-block__sender-name, .pq-inbox-block__sender-subject) {
	font-weight: 700;
}

.pq-inbox-block__sender-day {
	flex: none;
	font-family: var(--nldesign-website-inbox-sender-day-font-family, inherit);
	font-size: var(--nldesign-website-inbox-sender-day-font-size, 0.75rem);
	color: var(--nldesign-color-text-muted, var(--utrecht-color-grey-30, inherit));
}

/* "vandaag" may read "Vandaag" at the head of the day column. */
.pq-inbox-block__sender-day::first-letter {
	text-transform: var(--nldesign-website-inbox-sender-day-first-letter, none);
}

.pq-inbox-block__sender-preview {
	overflow: hidden;
	font-size: var(--nldesign-website-inbox-sender-preview-font-size, 0.8125rem);
	color: var(--nldesign-color-text-muted, var(--utrecht-color-grey-30, inherit));
	white-space: nowrap;
	text-overflow: ellipsis;
}
</style>
