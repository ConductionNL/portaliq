<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A collection's rows as dated cards (site-school-blocks, `display: rows`):
	a date tile, a title ("Sami · Ziek"), a sub line, a quote, and on the
	right a status pill with a line under it ("Gezien door de leerkracht",
	"Juf Esra, vandaag 8.12 uur"), with `amountField` an amount above the
	pill ("€ 185,00", an invoice). The pill says the status in words; its
	tone only adds weight. A row without a date shows no tile; with
	`avatarField` it shows the initials of the person it is about there.
	With `listField` the entries of a list field stand under the text, each
	with a check ("wat je kunt voorbereiden"). With `calloutField` a row's
	text in that field stands as a callout under the rows ("De subsidie wordt
	op jouw rekening gestort ...").
-->
<template>
	<section
		class="pq-date-rows"
		:aria-labelledby="label ? headingId : undefined"
		data-testid="mijn-date-rows">
		<!-- With `headLink` a link to another page stands beside the heading
		     ("Facturen" above a project's money). -->
		<div v-if="label && headLink" class="pq-date-rows__head">
			<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
				{{ label }}
			</component>
			<a
				class="utrecht-link pq-date-rows__head-link"
				:href="headLink.href"
				data-testid="mijn-date-rows-head-link"
				@click="openHeadLink"
				>{{ headLink.label }}</a
			>
		</div>
		<component
			:is="`h${level}`"
			v-else-if="label"
			:id="headingId"
			class="utrecht-heading-3">
			{{ label }}
		</component>
		<Skeleton v-if="loading && entries.length === 0" :label="tr('Loading')" />
		<EmptyState
			v-else-if="entries.length === 0"
			:text="tr('Nothing here yet.')" />
		<ul v-else class="pq-date-rows__list">
			<li
				v-for="entry in entries"
				:key="entry.key"
				class="pq-date-rows__row"
				data-testid="mijn-date-row">
				<DateTile v-if="entry.date" :date="entry.date" :locale="locale" />
				<!-- Without a date, the person the row is about (`avatarField`). -->
				<span
					v-else-if="entry.avatar"
					class="pq-date-rows__avatar"
					aria-hidden="true"
					data-testid="mijn-date-row-avatar"
					>{{ entry.avatar }}</span
				>
				<div class="pq-date-rows__text">
					<p
						v-if="lineAbove(entry)"
						class="pq-date-rows__overline"
						data-testid="mijn-date-row-overline">
						{{ lineAbove(entry) }}
					</p>
					<p v-if="entry.title" class="pq-date-rows__title">
						<!-- On a record page's list the title opens its record. -->
						<button
							v-if="selectable"
							type="button"
							class="pq-date-rows__open"
							data-testid="mijn-date-row-open"
							@click="$emit('select', entry.row)">
							{{ entry.title }}
						</button>
						<template v-else>
							{{ entry.title }}
						</template>
					</p>
					<p v-if="entry.subtitle" class="pq-date-rows__line">
						{{ entry.subtitle }}
					</p>
					<p v-if="entry.quote" class="pq-date-rows__line">
						“{{ entry.quote }}”
					</p>
					<!-- The entries of the row's list (`listField`), each with a check. -->
					<ul
						v-if="entry.items.length > 0"
						class="pq-date-rows__items"
						data-testid="mijn-date-row-items">
						<li
							v-for="(item, i) in entry.items"
							:key="i"
							class="pq-date-rows__item">
							{{ item }}
						</li>
					</ul>
					<!-- The block's row actions on this row ("Inschrijven voor
					     dinsdag 6 oktober"), and why one is not offered. -->
					<p
						v-if="
							!switchOf(entry.row) && actionsFor(entry.row).length > 0
						"
						class="pq-date-rows__actions">
						<button
							v-for="action in actionsFor(entry.row)"
							:key="action.id"
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							:disabled="isBusy(entry.row)"
							data-testid="mijn-date-row-action"
							@click="$emit('rowAction', action, entry.row)">
							{{ labelOf(action, entry.row) }}
						</button>
					</p>
					<p
						v-for="reason in reasonsFor(entry.row)"
						:key="reason.id"
						class="pq-date-rows__line"
						data-testid="mijn-date-row-reason">
						{{ reason.text }}
					</p>
				</div>
				<!-- A two-state status as a switch (`switchValues`): it runs the
				     one row action this row offers, so the server still decides. -->
				<div
					v-if="switchOf(entry.row)"
					class="pq-date-rows__status pq-date-rows__switch-wrap">
					<button
						type="button"
						role="switch"
						class="pq-date-rows__switch"
						:aria-checked="
							switchOf(entry.row) === 'on' ? 'true' : 'false'
						"
						:aria-label="entry.title"
						:disabled="
							isBusy(entry.row) || actionsFor(entry.row).length === 0
						"
						data-testid="mijn-date-row-switch"
						@click="
							$emit('rowAction', actionsFor(entry.row)[0], entry.row)
						">
						<span class="pq-date-rows__switch-knob" aria-hidden="true" />
					</button>
					<span class="pq-date-rows__switch-text" aria-hidden="true">{{
						entry.status
					}}</span>
				</div>
				<div
					v-else-if="entry.status || entry.amount || noteOf(entry)"
					class="pq-date-rows__status">
					<p
						v-if="entry.amount"
						class="pq-date-rows__amount"
						data-testid="mijn-date-row-amount">
						{{ entry.amount }}
					</p>
					<DataBadge
						v-if="entry.status"
						:text="entry.status"
						:state="entry.tone" />
					<p v-if="noteOf(entry)" class="pq-date-rows__note">
						{{ noteOf(entry) }}
					</p>
				</div>
			</li>
		</ul>
		<!-- The rows' callouts (`calloutField`), each a note with an info mark. -->
		<p
			v-for="entry in callouts"
			:key="`callout-${entry.key}`"
			class="pq-date-rows__callout"
			role="note"
			data-testid="mijn-date-rows-callout">
			<svg
				class="pq-date-rows__callout-icon"
				width="20"
				height="20"
				viewBox="0 0 24 24"
				aria-hidden="true">
				<path
					fill="currentColor"
					d="M11,15H13V17H11V15M11,7H13V13H11V7M12,2C6.47,2 2,6.5 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M12,20A8,8 0 0,1 4,12A8,8 0 0,1 12,4A8,8 0 0,1 20,12A8,8 0 0,1 12,20Z" />
			</svg>
			<span>{{ entry.callout }}</span>
		</p>
	</section>
</template>

<script>
import DataBadge from './DataBadge.vue'
import DateTile from './DateTile.vue'
import EmptyState from './EmptyState.vue'
import Skeleton from './Skeleton.vue'
import { unavailableReason } from '../../../shared/rowAction.js'
import { rowIdOf } from '../collections/cells.js'
import { dateRows, overlineOf, rowActionLabel, switchOf } from './displays.js'
import { statusNoteInWords } from './rows.js'
import { mijnTranslator } from './translator.js'

let counter = 0

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 */
export default {
	name: 'DateRows',

	components: { DataBadge, DateTile, EmptyState, Skeleton },

	props: {
		/** The rows, already windowed and sorted by the page. */
		rows: { type: Array, required: true },
		/** The block, with its display keys. */
		block: { type: Object, required: true },
		/** The collection, for its value labels. */
		collection: { type: Object, default: null },
		/** The heading. */
		label: { type: String, default: '' },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** Whether the rows are still loading. */
		loading: { type: Boolean, default: false },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Today; a test pins it. */
		now: { type: Date, default: () => new Date() },
		/** The block's row actions (endpoint actions and updates). */
		rowActions: { type: Array, default: () => [] },
		/** `(action, row) => boolean`: whether a row offers an action. */
		offers: { type: Function, default: null },
		/** The id of the row whose action is running. */
		busyRow: { type: [String, Number], default: null },
		/** Whether a row's title opens its record (a record page's list). */
		selectable: { type: Boolean, default: false },
		/** A link beside the heading: `{label, route, href}`, or null. */
		headLink: { type: Object, default: null },
	},

	emits: ['navigate', 'rowAction', 'select'],

	data() {
		counter += 1
		return { headingId: `pq-date-rows-${counter}` }
	},

	computed: {
		/**
		 * @return {Function} The translator.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {Array<object>} The rows to draw.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		entries() {
			return dateRows(
				this.rows,
				this.block,
				this.collection,
				this.locale,
				this.now,
			)
		},

		/**
		 * @return {Array<object>} The rows that hand a callout to the foot of the block.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-hand-a-callout-to-the-foot-of-its-block
		 */
		callouts() {
			return this.loading ? [] : this.entries.filter((entry) => entry.callout)
		},
	},

	methods: {
		/**
		 * Open the heading's link in the site; a click with a modifier key
		 * keeps the browser's own way (a new tab).
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-link-to-another-page-beside-its-heading
		 */
		openHeadLink(event) {
			if (
				event.metaKey
				|| event.ctrlKey
				|| event.shiftKey
				|| event.altKey
				|| event.button > 0
			) {
				return
			}
			event.preventDefault()
			this.$emit('navigate', this.headLink.route)
		},

		/**
		 * The line above a row's title: its day and fields ("Vandaag ·
		 * Nederlands"), or ''.
		 *
		 * @param {object} entry The row as drawn.
		 * @return {string} The line.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-carry-a-line-above-its-title
		 */
		lineAbove(entry) {
			return overlineOf(entry.row, this.block, this.collection, {
				now: this.now,
				tr: this.tr,
				locale: this.locale,
			})
		},

		/**
		 * The line under a row's status: who set it and when.
		 *
		 * @param {object} entry The row as drawn.
		 * @return {string} The line, or ''.
		 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
		 */
		/**
		 * The row actions this row offers.
		 *
		 * @param {object} row The row.
		 * @return {Array<object>} The actions.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
		 */
		actionsFor(row) {
			return (Array.isArray(this.rowActions) ? this.rowActions : []).filter(
				(action) => !this.offers || this.offers(action, row),
			)
		},

		/**
		 * Why an action is not offered on this row, where the action names it.
		 *
		 * @param {object} row The row.
		 * @return {Array<{id: string, text: string}>} The reasons.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
		 */
		reasonsFor(row) {
			const out = []
			for (const action of Array.isArray(this.rowActions)
				? this.rowActions
				: []) {
				if (this.offers && !this.offers(action, row)) {
					const text = unavailableReason(action, row)
					if (text !== '') {
						out.push({ id: action.id, text })
					}
				}
			}
			return out
		},

		/**
		 * @param {object} action A row action.
		 * @param {object} row The row.
		 * @return {string} Its button's words on this row.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
		 */
		labelOf(action, row) {
			return rowActionLabel(action, row, this.locale, this.now)
		},

		/**
		 * @param {object} row The row.
		 * @return {boolean} Whether this row's action is running.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
		 */
		/**
		 * @param {object} row The row.
		 * @return {''|'on'|'off'} Its switch's position, or '' for no switch.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
		 */
		switchOf(row) {
			return switchOf(row, this.block)
		},

		isBusy(row) {
			return (
				this.busyRow !== null
				&& this.busyRow !== undefined
				&& this.busyRow === rowIdOf(row)
			)
		},

		noteOf(entry) {
			return statusNoteInWords(
				{
					who: entry.statusNote,
					at: entry.statusNoteAt,
					template: entry.statusNoteTemplate,
				},
				{ today: this.now, tr: this.tr, locale: this.locale },
			)
		},
	},
}
</script>

<style scoped>
/* A two-state status as a switch: a track with a knob, its words beside it. */
.pq-date-rows__status.pq-date-rows__switch-wrap {
	display: flex;
	flex-direction: row;
	align-items: center;
	gap: 0.5rem;
}

.pq-date-rows__switch {
	position: relative;
	flex: none;
	inline-size: 2.75rem;
	block-size: 1.5rem;
	padding: 0;
	border: 2px solid var(--nldesign-color-primary, currentColor);
	border-radius: 999px;
	background: var(--utrecht-document-background-color, Canvas);
	cursor: pointer;
}

.pq-date-rows__switch[aria-checked='true'] {
	background: var(--nldesign-color-primary, currentColor);
}

.pq-date-rows__switch:focus-visible {
	outline: 2px solid var(--utrecht-focus-outline-color, Highlight);
	outline-offset: 2px;
}

.pq-date-rows__switch:disabled {
	cursor: not-allowed;
	opacity: 0.6;
}

.pq-date-rows__switch-knob {
	position: absolute;
	inset-block-start: 2px;
	inset-inline-start: 2px;
	inline-size: 1rem;
	block-size: 1rem;
	border-radius: 50%;
	background: var(--nldesign-color-primary, currentColor);
	transition: inset-inline-start 0.15s ease;
}

.pq-date-rows__switch[aria-checked='true'] .pq-date-rows__switch-knob {
	inset-inline-start: calc(100% - 1rem - 2px);
	background: var(--utrecht-document-background-color, Canvas);
}

@media (prefers-reduced-motion: reduce) {
	.pq-date-rows__switch-knob {
		transition: none;
	}
}

.pq-date-rows {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

/* A row's callout under the rows: an info mark and the text on a light tint. */
.pq-date-rows__callout {
	display: flex;
	align-items: flex-start;
	gap: 0.875rem;
	margin: 0.75rem 0 0;
	padding: 0.875rem 1rem;
	border-radius: var(
		--nldesign-website-border-radius,
		var(--utrecht-border-radius-md, 0.375rem)
	);
	background: var(
		--nldesign-color-primary-light,
		color-mix(in srgb, currentColor 8%, transparent)
	);
	color: var(--utrecht-document-color, CanvasText);
	font-size: 0.875rem;
	line-height: 1.5;
}

.pq-date-rows__callout-icon {
	flex: none;
	margin-block-start: 0.125rem;
	color: var(--nldesign-color-primary-hover, currentColor);
}

/* The heading with a link to another page beside it. */
.pq-date-rows__head {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: baseline;
	gap: 0.75rem;
	margin-block-end: var(--utrecht-space-block-sm, 0.5rem);
}

.pq-date-rows__head > * {
	margin: 0;
}

.pq-date-rows__head-link {
	font-size: var(--nldesign-website-head-link-font-size, inherit);
	font-weight: var(--nldesign-website-head-link-font-weight, inherit);
	text-decoration-line: var(
		--nldesign-website-head-link-text-decoration,
		var(
			--_utrecht-link-state-text-decoration,
			var(--utrecht-link-text-decoration, underline)
		)
	);
}

.pq-date-rows__head-link:is(:hover, :focus-visible) {
	text-decoration-line: underline;
}

.pq-date-rows__list {
	display: grid;
	gap: 0.75rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-date-rows__avatar {
	display: flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: 3rem;
	block-size: 3rem;
	border-radius: 50%;
	background: var(
		--nldesign-color-primary-light,
		var(--utrecht-color-grey-90, transparent)
	);
	color: var(
		--nldesign-color-primary-hover,
		var(--utrecht-document-color, CanvasText)
	);
	font-weight: 700;
}

.pq-date-rows__row {
	display: flex;
	align-items: center;
	gap: 1.5rem;
	padding: 1.5rem;
	border: 1px solid
		var(--nldesign-color-border-dark, var(--utrecht-color-grey-80, currentcolor));
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(--utrecht-document-background-color, Canvas);
}

.pq-date-rows__amount {
	margin: 0 0 0.25rem;
	font-weight: 700;
	font-variant-numeric: tabular-nums;
	text-align: end;
}

.pq-date-rows__text {
	flex: 1;
	min-inline-size: 0;
}

.pq-date-rows__overline {
	margin: 0 0 0.125rem;
	font-size: 0.9375rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.pq-date-rows__title {
	margin: 0 0 0.25rem;
	font-weight: 700;
}

.pq-date-rows__line {
	margin: 0;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.pq-date-rows__items {
	display: grid;
	gap: 0.5rem;
	margin: 0.75rem 0 0;
	padding: 0;
	list-style: none;
}

.pq-date-rows__item {
	position: relative;
	padding-inline-start: 1.75rem;
}

/* A check before each entry, in the house colour; decorative only. */
.pq-date-rows__item::before {
	position: absolute;
	inset-block-start: 0.3em;
	inset-inline-start: 0.25rem;
	inline-size: 0.4rem;
	block-size: 0.75rem;
	border: solid var(--nldesign-color-primary, var(--utrecht-link-color, LinkText));
	border-width: 0 0.15rem 0.15rem 0;
	transform: rotate(45deg);
	content: '';
}

.pq-date-rows__open {
	padding: 0;
	border: 0;
	background: none;
	font: inherit;
	color: var(--utrecht-link-color, LinkText);
	text-align: start;
	text-decoration: underline;
	cursor: pointer;
}

.pq-date-rows__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
	margin: 0.75rem 0 0;
}

.pq-date-rows__status {
	flex: 0 1 16rem;
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 0.375rem;
}

.pq-date-rows__note {
	margin: 0;
	font-size: 0.9375rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

@media (max-width: 600px) {
	.pq-date-rows__row {
		flex-wrap: wrap;
		gap: 1rem;
		padding: 1rem;
	}

	.pq-date-rows__status {
		flex-basis: 100%;
	}
}
</style>
