<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `tasks` block: what the resident still has to do, from one collection
	of the contribution, soonest deadline first. Each row is an action row
	with its deadline as a badge ("Voor 12 oktober", "Nog 3 dagen") and links
	to the page that shows that row. While the rows load it shows a skeleton,
	with none an empty state.
-->
<template>
	<section
		v-if="shows"
		class="pq-tasks-block"
		:aria-labelledby="label ? headingId : undefined"
		:data-collection="block.collection"
		data-testid="mijn-tasks-block">
		<component
			:is="`h${level}`"
			v-if="label"
			:id="headingId"
			class="utrecht-heading-3">
			{{ label }}
		</component>
		<Skeleton v-if="loading && entries.length === 0" :label="tr('Loading')" />
		<LoadError
			v-else-if="failed"
			:text="tr('What you still have to do could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="$emit('retry')" />
		<!-- With `emptyNotice` nothing to do reads as a notice in the ok
		     tone (zuiddrecht-resident-pages-match-the-boards). -->
		<div
			v-else-if="entries.length === 0 && block.emptyNotice === true"
			class="utrecht-alert utrecht-alert--ok pq-tasks-block__ok"
			role="status"
			data-testid="mijn-tasks-ok">
			<svg
				class="pq-tasks-block__ok-icon"
				viewBox="0 0 24 24"
				aria-hidden="true"
				focusable="false">
				<path
					d="M5 12.5l4.5 4.5L19 7"
					fill="none"
					stroke="currentColor"
					stroke-width="2.4"
					stroke-linecap="round"
					stroke-linejoin="round" />
			</svg>
			<p class="utrecht-paragraph pq-tasks-block__ok-text">
				{{ tr('You have nothing to do right now.') }}
			</p>
		</div>
		<EmptyState
			v-else-if="entries.length === 0"
			:text="tr('You have nothing to do right now.')" />
		<!-- The "do this first" card (site-school-blocks, display: highlight):
		     an accent-light ground and a small label, never a coloured edge. -->
		<ul
			v-else-if="block.display === 'highlight'"
			class="pq-tasks-block__highlights">
			<li
				v-for="entry in entries"
				:key="entry.id || entry.title"
				class="pq-tasks-block__highlight"
				:class="{ [`pq-tasks-block__highlight--${block.tone}`]: block.tone }"
				data-testid="mijn-task-highlight">
				<div class="pq-tasks-block__highlight-text">
					<p v-if="block.eyebrow" class="pq-tasks-block__eyebrow">
						{{ block.eyebrow }}
					</p>
					<p class="pq-tasks-block__highlight-title">{{ entry.title }}</p>
					<p v-if="lineOf(entry)" class="pq-tasks-block__highlight-line">
						{{ lineOf(entry) }}
					</p>
				</div>
				<a
					v-if="entry.route"
					class="utrecht-button pq-tasks-block__highlight-button"
					:class="
						block.button === 'secondary'
							? 'utrecht-button--secondary-action'
							: 'utrecht-button--primary-action'
					"
					:href="hrefOf(entry.route)"
					@click.prevent="open(entry)">
					{{ buttonOf(entry) }}
				</a>
			</li>
		</ul>
		<!-- Dated rows (tasks-as-dated-rows, display: rows): a date tile, the
		     title with its badge, the row's text, a meta line and the row's
		     button; the first row's button is the primary one. -->
		<ul
			v-else-if="block.display === 'rows'"
			class="pq-tasks-block__rows"
			data-testid="mijn-task-rows">
			<li
				v-for="(entry, index) in entries"
				:key="entry.id || entry.title"
				class="pq-tasks-block__row"
				data-testid="mijn-task-row">
				<div
					class="pq-tasks-block__date"
					:class="{ 'pq-tasks-block__date--none': !entry.dated.dated }">
					<span class="pq-tasks-block__date-day">{{
						entry.dated.day
					}}</span>
					<span class="pq-tasks-block__date-month">{{
						entry.dated.month
					}}</span>
				</div>
				<div class="pq-tasks-block__row-text">
					<p class="pq-tasks-block__row-title">
						<span>{{ entry.title }}</span>
						<span
							v-if="entry.dated.badge"
							class="pq-tasks-block__badge"
							:class="`pq-tasks-block__badge--${entry.dated.badge.tone}`">
							{{ entry.dated.badge.label }}
						</span>
					</p>
					<p v-if="entry.dated.text" class="pq-tasks-block__row-body">
						{{ entry.dated.text }}
					</p>
					<p v-if="entry.dated.meta" class="pq-tasks-block__row-meta">
						{{ entry.dated.meta }}
					</p>
				</div>
				<a
					v-if="entry.route"
					class="utrecht-button pq-tasks-block__row-button"
					:class="
						index === 0
							? 'utrecht-button--primary-action'
							: 'utrecht-button--secondary-action'
					"
					:href="hrefOf(entry.route)"
					@click.prevent="open(entry)">
					{{ buttonOf(entry) }}
				</a>
			</li>
		</ul>
		<!-- A checklist (tasks-checklist-display, display: checklist, board
		     kvk/PtStatus 'Dit kun je nu doen'): a square box per row, ticked
		     and struck through when the row is done (`doneWhen`), its line
		     under the title and its link at the end of the line. -->
		<ul
			v-else-if="block.display === 'checklist'"
			class="pq-tasks-block__checklist"
			data-testid="mijn-task-checklist">
			<li
				v-for="entry in entries"
				:key="entry.id || entry.title"
				class="pq-tasks-block__check"
				:class="{ 'pq-tasks-block__check--done': entry.done }"
				data-testid="mijn-task-check">
				<span
					class="pq-tasks-block__box"
					:class="{ 'pq-tasks-block__box--done': entry.done }"
					aria-hidden="true">
					<svg
						v-if="entry.done"
						class="pq-tasks-block__tick"
						viewBox="0 0 24 24"
						focusable="false">
						<path
							d="M5 12l5 5 9-10"
							fill="none"
							stroke="currentColor"
							stroke-width="2.4" />
					</svg>
				</span>
				<div class="pq-tasks-block__check-text">
					<p class="pq-tasks-block__check-title">
						<span v-if="entry.done" class="sr-only"
							>{{ tr('Done') }}: </span
						>{{ entry.title }}
					</p>
					<p
						v-if="lineOf(entry) || entry.route"
						class="pq-tasks-block__check-line">
						<template v-if="lineOf(entry)">{{ lineOf(entry) }} </template
						><a
							v-if="entry.route"
							class="utrecht-link"
							:href="hrefOf(entry.route)"
							@click.prevent="open(entry)"
							>{{ buttonOf(entry) }}</a
						>
					</p>
				</div>
			</li>
		</ul>
		<ul v-else class="pq-tasks-block__list">
			<ActionRow
				v-for="entry in entries"
				:key="entry.id || entry.title"
				:title="entry.title"
				:meta="entry.meta || ''"
				:route="entry.route"
				:badges="entry.badge ? [entry.badge] : []"
				@open="open(entry)" />
		</ul>
	</section>
</template>

<script>
import ActionRow from './ActionRow.vue'
import EmptyState from './EmptyState.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'
import { rowIsDone } from '../../lib/blockLayout.js'
import { belongingRecordRoute } from '../../pages/inbox/contributedTasks.js'
import {
	keepRecordToOpen,
	recordRoute,
	sessionStore,
} from '../../pages/inbox/inbox.js'
import { dayInWords } from './cases.js'
import { datedTaskParts } from './datedTaskRows.js'
import { joined } from './displays.js'
import { draftRows } from './draftRows.js'
import { deadlineBadge, taskRows } from './rows.js'
import { siteHref } from './siteHref.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export default {
	name: 'TasksBlock',

	components: { ActionRow, EmptyState, LoadError, Skeleton },

	props: {
		/** The normalised block: `collection`, `dueField?`, `titleFields?`, `limit?`, `label?`. */
		block: { type: Object, required: true },
		/** The collection it reads. */
		collection: { type: Object, default: null },
		/** The collection's rows, scoped to the resident. */
		rows: { type: Array, default: () => [] },
		/** Whether the rows are still loading. */
		loading: { type: Boolean, default: false },
		/** Whether the rows could not be read: an alert, never "nothing to do". */
		failed: { type: Boolean, default: false },
		/** The app of the contribution the block belongs to. */
		app: { type: String, default: '' },
		/** Every navigation entry, to find the page that shows a row. */
		nav: { type: Array, default: () => [] },
		/** The heading level of the block's label. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Today; a test passes a fixed day. */
		today: { type: Date, default: null },
		/** The portal api; with the block's `drafts`, `listDrafts()` adds the unfinished forms. */
		api: { type: Object, default: null },
		/** Drafts handed in by a test; null reads them when the block asks. */
		initialDrafts: { type: Array, default: null },
	},

	emits: ['navigate', 'retry'],

	data() {
		return { drafts: this.initialDrafts || [] }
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
		 * Whether the block shows at all. A block without a label continues
		 * the block above it under that block's heading ("Wat u nog moet
		 * doen" over the conversations and the permission slips), so with
		 * nothing to do it shows nothing: no second empty state, no heading.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-tasks-block-without-a-label-continues-the-block-above-it
		 */
		shows() {
			return (
				this.label !== ''
				|| this.loading
				|| this.failed
				|| this.entries.length > 0
			)
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		headingId() {
			return `pq-tasks-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * The rows with their badge and the route of the page that shows them.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		entries() {
			return [...this.taskEntries, ...this.draftEntries]
		},

		/**
		 * The resident's unfinished forms, when the portal's layout asks for
		 * them on this block (`drafts: true`, board frankendesk/PtOverview).
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-unfinished-form-says-how-far-it-got-req-fsr-006
		 */
		draftEntries() {
			if (this.block?.drafts !== true) {
				return []
			}
			return draftRows(this.drafts, this.tr, this.locale).map((row) => ({
				...row,
				link: null,
			}))
		},

		/**
		 * The collection's rows with their badge and route.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		taskEntries() {
			return taskRows(
				this.rows,
				this.block,
				this.collection,
				this.today || new Date(),
			).map((entry) => {
				const own = {
					app: this.app,
					collection: this.block.collection,
					id: entry.id,
				}
				const ownRoute = entry.id ? recordRoute(this.nav, own) || '' : ''
				// Without a page of its own, the row opens the record it
				// belongs to (dossiq's request opens its case page).
				const record = ownRoute
					? null
					: belongingRecordRoute(this.nav, {
							app: this.app,
							collection: this.block.collection,
							row: entry.row,
						})
				return {
					...entry,
					subtitle: joined(
						entry.row,
						this.block.subtitleFields,
						' · ',
						this.collection,
					),
					link: record ? record.link : own,
					route: record ? record.route : ownRoute,
					badge: deadlineBadge(
						entry.due,
						this.today || new Date(),
						this.tr,
						this.locale,
					),
					done:
						this.block.display === 'checklist'
						&& rowIsDone(entry.row, this.block.doneWhen),
					dated:
						this.block.display === 'rows'
							? datedTaskParts(
									entry,
									this.block,
									this.today || new Date(),
									this.tr,
									this.locale,
								)
							: null,
				}
			})
		},
	},

	async mounted() {
		if (
			this.block?.drafts !== true
			|| this.initialDrafts !== null
			|| typeof this.api?.listDrafts !== 'function'
		) {
			return
		}
		this.drafts = await this.api.listDrafts()
	},

	methods: {
		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its real address.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * The line under a highlight's title: its sub line, and with
		 * `dueInLine` the day it is due by ("Voor uw aanvraag, uiterlijk 18
		 * oktober").
		 *
		 * @param {object} entry The row.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		lineOf(entry) {
			if (entry.meta) {
				return entry.meta
			}
			const parts = [entry.subtitle]
			if (this.block?.dueInLine === true && entry.due) {
				const day = dayInWords(
					entry.due,
					this.today || new Date(),
					this.locale,
				)
				if (day) {
					parts.push(this.tr('no later than {date}', { date: day }))
				}
			}
			return parts.filter(Boolean).join(', ')
		},

		/**
		 * The words on a highlight's button: the row's own (`buttonLabelField`,
		 * a fee reads "Betalen"), else the block's `buttonLabel`, else "Open".
		 *
		 * @param {object} entry The row.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		buttonOf(entry) {
			if (entry.buttonLabel) {
				return entry.buttonLabel
			}
			const field = this.block?.buttonLabelField
			const own = field ? entry.row?.[field] : null
			if (typeof own === 'string' && own.trim() !== '') {
				return own.trim()
			}
			return this.block?.buttonLabel || this.tr('Open')
		},

		/**
		 * Keep the row to open, so the page that shows it selects it, then go.
		 *
		 * @param {object} entry The row.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		open(entry) {
			if (!entry.route) {
				return
			}
			if (entry.link) {
				keepRecordToOpen(sessionStore(), entry.link)
			}
			this.$emit('navigate', entry.route)
		},
	},
}
</script>

<style scoped>
.pq-tasks-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-tasks-block__highlights {
	display: grid;
	gap: 0.75rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-tasks-block__highlight {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 1rem;
	padding: var(--nldesign-website-account-highlight-padding, 1.25rem 1.5rem);
	/* A theme may draw the card as an alert with a bar on its start edge
	   (board rijkshuisstijl/PtOverview: a warm wash, no frame, a 4px amber
	   bar). Without these tokens the card keeps its accent frame. */
	border: var(--nldesign-website-account-highlight-border-width, 1px) solid
		var(
			--nldesign-website-account-highlight-border-color,
			var(--nldesign-color-accent, var(--nldesign-color-border, currentcolor))
		);
	border-inline-start-width: var(
		--nldesign-website-account-highlight-border-start-width,
		var(--nldesign-website-account-highlight-border-width, 1px)
	);
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(
		--nldesign-website-account-highlight-background,
		var(
			--nldesign-color-accent-light,
			var(--nldesign-color-primary-light, transparent)
		)
	);
}

/* The board's tones (zuiddrecht-resident-pages-match-the-boards): a
   warning wash for something the resident must send, an info wash for
   something to read; the title a step larger. */
.pq-tasks-block__highlight--warning {
	border-color: var(
		--nldesign-website-account-highlight-warning-border-color,
		color-mix(
			in srgb,
			var(--nldesign-color-warning, #e17000) 40%,
			var(--nldesign-color-background, #fff)
		)
	);
	background: var(
		--nldesign-website-account-highlight-warning-background,
		var(
			--nldesign-component-status-badge-warning-background-color,
			rgba(var(--nldesign-color-warning-rgb, 225, 112, 0), 0.12)
		)
	);
}

.pq-tasks-block__highlight--info {
	border-color: color-mix(
		in srgb,
		var(--nldesign-color-primary, #1b1b23) 40%,
		var(--nldesign-color-background, #fff)
	);
	background: var(
		--nldesign-component-status-badge-info-background-color,
		var(--nldesign-color-primary-light, transparent)
	);
}

.pq-tasks-block__highlight--warning .pq-tasks-block__highlight-title,
.pq-tasks-block__highlight--info .pq-tasks-block__highlight-title {
	font-size: 1.1875rem;
}

.pq-tasks-block__eyebrow {
	margin: 0 0 0.25rem;
	color: var(
		--nldesign-color-accent-text,
		var(--utrecht-document-color, CanvasText)
	);
	font-size: 0.8125rem;
	font-weight: 700;
	letter-spacing: 0.06em;
	text-transform: uppercase;
}

.pq-tasks-block__highlight-title {
	margin: 0;
	font-weight: 700;
}

.pq-tasks-block__highlight-line {
	margin: 0.25rem 0 0;
}

.pq-tasks-block__list {
	margin: 0;
	padding: 0;
}

/* Dated rows (tasks-as-dated-rows): one panel, the rows split by a hairline. */
.pq-tasks-block__rows {
	margin: 0;
	/* task-rows-measures: a theme may give the panel its own block padding
	   (0 by default, the rows carry it). */
	padding: var(--nldesign-website-account-task-panel-padding-block, 0)
		var(--nldesign-website-account-panel-padding, 1.5rem);
	border: var(--nldesign-website-account-panel-border-width, 1px) solid
		var(
			--nldesign-website-account-panel-border-color,
			var(--utrecht-color-grey-90, #e6e6e6)
		);
	border-radius: var(--nldesign-website-account-panel-radius, 0);
	background: var(
		--nldesign-website-account-panel-background,
		var(--utrecht-document-background-color, Canvas)
	);
	list-style: none;
}

.pq-tasks-block__row {
	display: flex;
	align-items: center;
	gap: var(--nldesign-website-account-task-row-gap, 1.5rem);
	padding-block: var(
		--nldesign-website-account-task-row-padding-block,
		var(--nldesign-website-account-panel-padding, 1.5rem)
	);
}

.pq-tasks-block__row:first-child {
	padding-block-start: var(
		--nldesign-website-account-task-first-row-padding-start,
		var(
			--nldesign-website-account-task-row-padding-block,
			var(--nldesign-website-account-panel-padding, 1.5rem)
		)
	);
}

.pq-tasks-block__row + .pq-tasks-block__row {
	border-block-start: 1px solid
		var(
			--nldesign-website-account-task-divider-color,
			var(
				--nldesign-website-account-panel-border-color,
				var(--utrecht-color-grey-90, #e6e6e6)
			)
		);
}

.pq-tasks-block__date {
	display: flex;
	flex: none;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-account-task-date-size, 5.5rem);
	block-size: var(--nldesign-website-account-task-date-height, 4rem);
	border: 1px solid
		var(
			--nldesign-website-account-panel-border-color,
			var(--utrecht-color-grey-90, #e6e6e6)
		);
	border-radius: var(--nldesign-website-account-panel-radius, 0);
}

.pq-tasks-block__date--none {
	border-style: dashed;
}

.pq-tasks-block__date-day {
	color: var(--nldesign-color-primary, currentcolor);
	font-family: var(--nldesign-website-account-task-date-day-font-family, inherit);
	font-size: var(--nldesign-website-account-task-date-day-font-size, 1.25rem);
	font-weight: 700;
	line-height: var(--nldesign-website-account-task-date-day-line-height, 1.2);
}

.pq-tasks-block__date-month {
	margin-block-start: var(--nldesign-website-account-task-date-month-gap, 0);
	color: var(--nldesign-website-account-task-date-month-color, inherit);
	font-size: 0.75rem;
	letter-spacing: 0.04em;
	text-transform: uppercase;
	opacity: var(--nldesign-website-account-task-date-month-opacity, 0.75);
}

.pq-tasks-block__row-text {
	flex: 1;
	min-inline-size: 0;
}

.pq-tasks-block__row-title {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.625rem;
	margin: 0;
	font-size: var(--nldesign-website-account-task-title-font-size, inherit);
	font-weight: var(--nldesign-website-account-task-title-font-weight, 700);
}

/* task-rows-measures: every badge measure is a token whose fallback is the
   value it had before. */
.pq-tasks-block__badge {
	padding: var(--nldesign-website-account-task-badge-padding, 0.125rem 0.5rem);
	color: var(--nldesign-website-account-task-badge-color, inherit);
	font-size: var(--nldesign-website-account-task-badge-font-size, 0.8125rem);
	font-weight: var(--nldesign-website-account-task-badge-font-weight, 700);
	line-height: var(--nldesign-website-account-task-badge-line-height, inherit);
	background: var(--nldesign-color-primary-light, transparent);
}

.pq-tasks-block__badge--warning {
	color: var(
		--nldesign-website-account-task-badge-warning-color,
		var(--nldesign-website-account-task-badge-color, inherit)
	);
	background: var(
		--nldesign-website-account-task-badge-warning-background,
		var(
			--nldesign-component-status-badge-warning-background-color,
			rgba(var(--nldesign-color-warning-rgb, 225, 112, 0), 0.12)
		)
	);
}

.pq-tasks-block__badge--info {
	color: var(
		--nldesign-website-account-task-badge-info-color,
		var(--nldesign-website-account-task-badge-color, inherit)
	);
	background: var(
		--nldesign-website-account-task-badge-info-background,
		var(
			--nldesign-component-status-badge-info-background-color,
			var(--nldesign-color-primary-light, transparent)
		)
	);
}

.pq-tasks-block__row-body {
	margin: var(--nldesign-website-account-task-text-gap, 0.375rem) 0 0;
	font-size: var(--nldesign-website-account-task-body-font-size, inherit);
	font-weight: var(--nldesign-website-account-task-body-font-weight, inherit);
	line-height: var(--nldesign-website-account-task-body-line-height, inherit);
}

.pq-tasks-block__row-meta {
	margin: var(--nldesign-website-account-task-text-gap, 0.375rem) 0 0;
	color: var(--nldesign-website-account-task-meta-color, inherit);
	font-size: 0.875rem;
	font-weight: var(--nldesign-website-account-task-meta-font-weight, inherit);
	opacity: var(--nldesign-website-account-task-meta-opacity, 0.7);
}

.pq-tasks-block__row-button {
	flex: none;
}

@media (max-width: 40rem) {
	.pq-tasks-block__row {
		flex-wrap: wrap;
	}
}

/* A checklist (tasks-checklist-display): rows split by a hairline, a square
   box before each; every measure is a token, its fallback the board's. */
.pq-tasks-block__checklist {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-tasks-block__check {
	display: flex;
	align-items: flex-start;
	gap: var(--nldesign-website-account-checklist-gap, 1rem);
	padding-block: var(--nldesign-website-account-checklist-row-padding-block, 1rem);
	line-height: var(--nldesign-website-account-checklist-line-height, inherit);
}

.pq-tasks-block__check:first-child {
	padding-block-start: 0;
}

.pq-tasks-block__check:last-child {
	padding-block-end: 0;
}

.pq-tasks-block__check + .pq-tasks-block__check {
	border-block-start: 1px solid
		var(
			--nldesign-website-account-task-divider-color,
			var(
				--nldesign-website-account-panel-border-color,
				var(--utrecht-color-grey-90, #e6e6e6)
			)
		);
}

.pq-tasks-block__box {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-account-checklist-box-size, 1.375rem);
	block-size: var(--nldesign-website-account-checklist-box-size, 1.375rem);
	box-sizing: border-box;
	border: var(--nldesign-website-account-checklist-box-border-width, 2px) solid
		var(--nldesign-website-account-checklist-box-border-color, currentcolor);
	border-radius: var(--nldesign-website-account-checklist-box-radius, 0);
	margin-block-start: var(--nldesign-website-account-checklist-box-offset, 0);
}

.pq-tasks-block__box--done {
	border-color: var(
		--nldesign-website-account-checklist-done-background,
		var(--nldesign-color-success, currentcolor)
	);
	color: var(--nldesign-website-account-checklist-done-color, Canvas);
	background: var(
		--nldesign-website-account-checklist-done-background,
		var(--nldesign-color-success, currentcolor)
	);
}

.pq-tasks-block__tick {
	inline-size: 80%;
	block-size: 80%;
}

.pq-tasks-block__check-text {
	flex: 1;
	min-inline-size: 0;
}

.pq-tasks-block__check-title {
	margin: 0;
	font-size: var(--nldesign-website-account-checklist-title-font-size, inherit);
	font-weight: var(--nldesign-website-account-checklist-title-font-weight, 700);
}

.pq-tasks-block__check--done .pq-tasks-block__check-title {
	color: var(--nldesign-website-account-checklist-done-title-color, inherit);
	text-decoration: line-through;
}

.pq-tasks-block__check-line {
	margin: var(
			--nldesign-website-account-checklist-text-gap,
			var(--nldesign-website-account-task-text-gap, 0.375rem)
		)
		0 0;
	font-size: var(--nldesign-website-account-checklist-line-font-size, inherit);
	font-weight: var(--nldesign-website-account-checklist-line-font-weight, inherit);
}

.pq-tasks-block__check-line a {
	font-weight: var(--nldesign-website-account-checklist-link-font-weight, inherit);
}

/* Nothing to do, as a notice in the ok tone: a tick and one sentence. */
.pq-tasks-block__ok {
	display: flex;
	align-items: center;
	gap: 0.75rem;
	padding: 1rem 1.25rem;
	border: 1px solid
		var(
			--utrecht-alert-ok-border-color,
			var(--nldesign-color-success, currentcolor)
		);
	border-radius: var(--utrecht-alert-border-radius, 0.25rem);
	background-color: var(
		--utrecht-alert-ok-background-color,
		var(
			--nldesign-component-status-badge-success-background-color,
			rgba(var(--nldesign-color-success-rgb, 57, 135, 12), 0.12)
		)
	);
	color: var(--utrecht-alert-ok-color, inherit);
}

.pq-tasks-block__ok-icon {
	flex: none;
	inline-size: 1.375rem;
	block-size: 1.375rem;
	color: var(
		--utrecht-alert-icon-ok-color,
		var(--nldesign-color-success, currentcolor)
	);
}

.pq-tasks-block__ok-text {
	margin: 0;
	font-size: 1.125rem;
}
</style>
