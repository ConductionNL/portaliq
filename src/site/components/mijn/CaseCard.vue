<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	One case as a Den Haag case card, the default (folder) appearance: the
	card body is Den Haag's own `__background`, a finished case takes its
	`--archived` colours. On top the status in words and the reference, then
	the title and the case type; when the collection supplies them, the step
	position as text ("Stap 2 van 4") with a decorative bar, the answer date
	and whose turn it is. Colour never carries the status alone.

	Two more displays draw the Mijn Zuiddrecht boards
	(zuiddrecht-resident-pages-match-the-boards), chosen by `display`:
	`compact` is a white card with the number left and a tag right, the title
	as a link, a bar and one line under it ("Stap 1 van 5 · klaar uiterlijk 1
	november"); `row` is one line per case with its number and title, the tag
	and the day it is due by, or, with a `line` from the portal, the title over
	that line and the tag over the step line (rijkshuisstijl/PtOverview). The
	tag reads the turn's words in the warning tone when the resident must act,
	else the status in the info tone.

	The title is the card's ONE control, so the control's name is the case
	title. It stretches over the whole card (as Den Haag's own action link
	does), so the card is one target. With a route it is a link with a real
	address; with `button` it opens the case on this page; otherwise it is
	text.
-->
<template>
	<li
		class="pq-case-card-item"
		:class="{ [`pq-case-card-item--${display}`]: display !== '' }"
		data-testid="mijn-case-card">
		<!-- The board folder: the overview card and the cases page card. -->
		<div
			v-if="display === 'compact' || display === 'folder'"
			class="pq-case-card pq-case-card--folder"
			:class="{
				'pq-case-card--compact': display === 'compact',
				'pq-case-card--closed': card.closed,
			}"
			:data-display="display">
			<span class="pq-case-card__tab" aria-hidden="true" />
			<span class="pq-case-card__paper" aria-hidden="true" />
			<span v-if="card.number" class="pq-case-card__number"
				>{{ card.numberLabel }}
				<span translate="no">{{ card.number }}</span></span
			>
			<span class="pq-case-card__main">
				<p class="pq-case-card__title pq-case-card__title--board">
					<a
						v-if="tag === 'a'"
						class="pq-case-card__link"
						:href="href"
						@click="onClick"
						>{{ card.title }}</a
					><button
						v-else-if="tag === 'button'"
						class="pq-case-card__link"
						type="button"
						@click="onClick">
						{{ card.title }}</button
					><span v-else>{{ card.title }}</span>
				</p>
				<span v-if="via" class="pq-case-card__via">{{ via }}</span>
			</span>
			<span
				v-if="display === 'compact' && (stepLine || card.position)"
				class="pq-case-card__steps">
				<span v-if="stepLine" class="pq-case-card__line">{{
					stepLine
				}}</span>
				<span
					v-if="card.position"
					class="pq-case-card__bar pq-case-card__bar--board"
					aria-hidden="true"
					><span :style="{ inlineSize: barWidth }"
				/></span>
			</span>
			<span class="pq-case-card__foot">
				<DataBadge
					v-if="boardTag"
					:text="boardTag.text"
					:state="boardTag.state" />
				<span
					v-if="display === 'folder' && card.dueDay"
					class="pq-case-card__due"
					data-testid="mijn-case-card-due">
					<span class="pq-case-card__due-label">{{ dueLabel }}</span>
					<strong>{{ card.dueDay }}</strong>
				</span>
			</span>
		</div>

		<!-- The board row. With a line: the title over the line, the tag over the step line (rijkshuisstijl/PtOverview). -->
		<div
			v-else-if="display === 'row'"
			class="pq-case-card pq-case-card--board pq-case-card--row"
			:class="{
				'pq-case-card--closed': card.closed,
				'pq-case-card--lined': line !== '',
			}"
			:data-display="display">
			<span class="pq-case-card__ident">
				<span
					v-if="card.number && line === ''"
					class="pq-case-card__number"
					translate="no"
					>{{ card.number }}</span
				>
				<p class="pq-case-card__title pq-case-card__title--board">
					<a
						v-if="tag === 'a'"
						class="pq-case-card__link"
						:href="href"
						@click="onClick"
						>{{ card.title }}</a
					><button
						v-else-if="tag === 'button'"
						class="pq-case-card__link"
						type="button"
						@click="onClick">
						{{ card.title }}</button
					><span v-else>{{ card.title }}</span>
				</p>
				<span
					v-if="line !== ''"
					class="pq-case-card__row-line"
					data-testid="mijn-case-card-line"
					>{{ line }}</span
				>
			</span>
			<span class="pq-case-card__tag">
				<DataBadge
					v-if="boardTag"
					:text="boardTag.text"
					:state="boardTag.state" />
				<span
					v-if="line !== '' && stepLine"
					class="pq-case-card__row-line"
					data-testid="mijn-case-card-step-line"
					>{{ stepLine }}</span
				>
			</span>
			<span
				v-if="card.dueDay && line === ''"
				class="pq-case-card__due"
				data-testid="mijn-case-card-due">
				<span class="pq-case-card__due-label">{{ dueLabel }}</span>
				<strong>{{ card.dueDay }}</strong>
			</span>
			<span
				v-if="mandate"
				class="pq-case-card__mandate"
				data-testid="mijn-case-card-mandate"
				>{{ mandate }}</span
			>
		</div>

		<div
			v-else
			class="denhaag-case-card pq-case-card"
			:class="{ 'denhaag-case-card--archived': card.closed }">
			<div class="denhaag-case-card__wrapper">
				<span class="denhaag-case-card__background" aria-hidden="true" />
				<div class="denhaag-case-card__context pq-case-card__top">
					<DataBadge
						v-if="card.status"
						:text="card.status"
						:state="card.closed ? 'neutral' : 'success'" />
					<span
						v-if="card.reference"
						class="pq-case-card__reference"
						translate="no"
						>{{ card.reference }}</span
					>
				</div>
				<div>
					<p class="denhaag-case-card__title pq-case-card__title">
						<a
							v-if="tag === 'a'"
							class="pq-case-card__link"
							:href="href"
							@click="onClick"
							>{{ card.title }}</a
						><button
							v-else-if="tag === 'button'"
							class="pq-case-card__link"
							type="button"
							@click="onClick">
							{{ card.title }}</button
						><span v-else>{{ card.title }}</span>
					</p>
					<p
						v-if="card.typeName"
						class="denhaag-case-card__subtitle pq-case-card__type">
						{{ card.typeName }}
					</p>
				</div>
				<div v-if="card.position || card.due" class="pq-case-card__progress">
					<span class="pq-case-card__progress-text">
						<span v-if="card.position">{{ card.position.text }}</span>
						<span v-if="card.due">{{ card.due }}</span>
					</span>
					<span
						v-if="card.position"
						class="pq-case-card__bar"
						aria-hidden="true"
						><span :style="{ inlineSize: barWidth }"
					/></span>
				</div>
				<p v-if="card.turn" class="pq-case-card__turn">{{ card.turn }}</p>
				<div
					v-if="mandate || meta"
					class="denhaag-case-card__footer pq-case-card__meta">
					<span
						v-if="mandate"
						class="pq-case-card__mandate"
						data-testid="mijn-case-card-mandate"
						>{{ mandate }}</span
					>
					<span v-if="meta">{{ meta }}</span>
				</div>
			</div>
		</div>
	</li>
</template>

<script>
import DataBadge from './DataBadge.vue'
import { siteHref } from './rows.js'

/** The displays besides the Den Haag folder card. */
const DISPLAYS = ['', 'compact', 'folder', 'row']

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export default {
	name: 'CaseCard',

	components: { DataBadge },

	props: {
		/** What caseCard() in cases.js answers for the row. */
		card: { type: Object, required: true },
		/** For whom the case is read, when under a mandate; or ''. */
		mandate: { type: String, default: '' },
		/** One more line: the app and the date; or ''. */
		meta: { type: String, default: '' },
		/** The in-site route the card opens, or ''. */
		route: { type: String, default: '' },
		/** Whether the card opens the case on this page (a button). */
		button: { type: Boolean, default: false },
		/** '' (the Den Haag folder card), `compact` (the board's overview folder), `folder` (the board's cases page folder) or `row` (the board row). */
		display: {
			type: String,
			default: '',
			validator: (value) => DISPLAYS.includes(value),
		},

		/** The line under a row's title, filled from the case by the portal's blockLayout ("MVZ-2026-1187 · ingediend 4 november 2026"); or ''. With it the row draws the tag over the step line. */
		line: { type: String, default: '' },
		/** The words before the due day on a row or folder ("Uiterlijk klaar op"). */
		dueLabel: { type: String, default: '' },
	},

	emits: ['open'],

	computed: {
		/**
		 * @return {string} a, button or span.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
		 */
		tag() {
			if (this.route) {
				return 'a'
			}
			return this.button ? 'button' : 'span'
		},

		/**
		 * @return {string} The link's real address.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
		 */
		href() {
			return siteHref(this.route)
		},

		/**
		 * @return {string} The bar's width, from the step position.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
		 */
		barWidth() {
			const position = this.card.position
			return position && position.total > 0
				? `${Math.round((position.current / position.total) * 100)}%`
				: '0%'
		},

		/**
		 * The tag on a board card: the turn's words in the warning tone when
		 * the resident must act, else the status in the info tone (a closed
		 * case: neutral); null without either.
		 *
		 * @return {{text: string, state: string}|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		boardTag() {
			if (this.card.yourTurn && this.card.turn) {
				return { text: this.card.turn, state: 'warning' }
			}
			if (this.card.status) {
				return {
					text: this.card.status,
					state: this.card.closed ? 'neutral' : 'info',
				}
			}
			return null
		},

		/**
		 * The line under a folder's title: for whom the case is read under a
		 * mandate; on the cases page folder, else the case type.
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		via() {
			if (this.mandate) {
				return this.mandate
			}
			return this.display === 'folder' ? this.card.typeName || '' : ''
		},

		/**
		 * The one line under a compact card's bar: the step position and the
		 * day the case is due by, joined by a middle dot; for a closed case
		 * how it ended ("Verleend op 21 november").
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		stepLine() {
			// A closed case has no step left: how it ended stands there.
			if (this.card.closed && this.card.outcome) {
				return this.card.outcome
			}
			return [this.card.position?.text, this.card.readyBy]
				.filter(Boolean)
				.join(' · ')
		},
	},

	methods: {
		/**
		 * A plain click stays in the site; a click for a new tab is the browser's.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
		 */
		onClick(event) {
			if (this.tag === 'span') {
				return
			}
			if (
				this.tag === 'a'
				&& (event?.ctrlKey || event?.metaKey || event?.shiftKey)
			) {
				return
			}
			event?.preventDefault?.()
			this.$emit('open', this.route)
		},
	},
}
</script>

<style>
/* The case card's look: the package's own CSS, nothing else of it. */
@import '@gemeente-denhaag/card/index.css';
</style>

<style scoped>
.pq-case-card-item {
	list-style: none;
}

/* The card grows with its content: Den Haag's fixed height (the
   --denhaag-case-card-height token, 240px) is kept as the least height. */
.pq-case-card {
	block-size: auto;
	min-block-size: var(--denhaag-case-card-height, 15rem);
}

.pq-case-card .denhaag-case-card__wrapper {
	gap: var(--utrecht-space-block-sm, 0.5rem);
}

.pq-case-card__top,
.pq-case-card__progress-text {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 0.5rem;
}

.pq-case-card__title,
.pq-case-card__type,
.pq-case-card__turn {
	margin: 0;
}

.pq-case-card__title {
	color: var(--denhaag-case-card-title-color, inherit);
	font-family: var(--denhaag-case-card-title-font-family, inherit);
	font-size: var(--denhaag-case-card-title-font-size, 1.25rem);
	font-weight: var(--denhaag-case-card-title-font-weight, bold);
	line-height: var(--denhaag-case-card-title-line-height, 1.4);
}

.pq-case-card__type {
	color: var(--denhaag-case-card-subtitle-color, inherit);
}

/* The title's control stretches over the card, as Den Haag's action link. */
.pq-case-card__link {
	margin: 0;
	padding: 0;
	border: 0;
	background: none;
	color: inherit;
	font: inherit;
	text-align: start;
	text-decoration: underline;
	cursor: pointer;
}

.pq-case-card__link::after {
	content: '';
	position: absolute;
	inset: 0;
}

.pq-case-card__link:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}

.pq-case-card__progress {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
	font-size: 0.875em;
}

.pq-case-card__bar {
	display: block;
	block-size: 0.375rem;
	border-radius: 0.25rem;
	background-color: var(--denhaag-case-card-paper-color, #fff);
	overflow: hidden;
}

.pq-case-card__bar > span {
	display: block;
	block-size: 100%;
	background-color: var(
		--utrecht-button-primary-action-background-color,
		currentcolor
	);
}

.pq-case-card__meta {
	flex-wrap: wrap;
	justify-content: flex-start;
	gap: 0.5rem 1rem;
	font-size: 0.875em;
	color: var(--denhaag-case-card-context-color, inherit);
}

/*
 * THE BOARD ROW (zuiddrecht-resident-pages-match-the-boards): white on a
 * hairline, the website's card corners, the title in the link colour. Every
 * colour and corner is a token of the set; the fallbacks are the folder
 * card's own.
 */
.pq-case-card--board {
	position: relative;
	display: flex;
	flex-direction: column;
	gap: 0.625rem;
	box-sizing: border-box;
	min-block-size: 0;
	padding: 1.375rem 1.5rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, var(--denhaag-case-card-border-color, #ccc))
		);
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--denhaag-case-card-border-radius, 0.375rem)
	);
	background-color: var(
		--nldesign-color-background,
		var(--denhaag-case-card-background-color, Canvas)
	);
	color: var(--nldesign-color-text, inherit);
}

.pq-case-card--closed {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-case-card__ident {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 0.75rem;
}

.pq-case-card__number,
.pq-case-card__line,
.pq-case-card__via,
.pq-case-card__due-label {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-case-card__number {
	font-size: 0.9375rem;
}

.pq-case-card__title--board {
	font-size: 1.3125rem;
	font-weight: 600;
	line-height: 1.3;
}

.pq-case-card__title--board .pq-case-card__link {
	color: var(--nldesign-color-link, var(--utrecht-link-color, LinkText));
}

.pq-case-card__bar--board {
	block-size: 0.5rem;
	border-radius: 0.25rem;
	background-color: var(--nldesign-color-background-dark, #e6e9ee);
}

.pq-case-card__bar--board > span {
	background-color: var(--nldesign-color-primary, currentcolor);
}

.pq-case-card__line {
	font-size: 1rem;
}

/*
 * THE BOARD FOLDER: a tinted folder with a tab above its left side and a
 * sheet of paper peeking out on the right; a finished case in the neutral
 * tint. The tag sits in a footer under a divider, with the due day beside
 * it on the cases page. On a phone the folder flattens to a plain row.
 */
.pq-case-card-item--compact,
.pq-case-card-item--folder {
	margin-block-start: 1.25rem;
}

/* The set's light primary first: thematiq's bridge sets the Den Haag card
   background to the page background for every other set. */
.pq-case-card--folder {
	--pq-folder-tint: var(
		--nldesign-color-primary-light,
		var(--denhaag-case-card-background-color, #e4ecf6)
	);
	--pq-folder-line: var(--nldesign-color-background-darker, #c5d3e6);
	position: relative;
	isolation: isolate;
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
	box-sizing: border-box;
	block-size: 100%;
	min-block-size: var(--denhaag-case-card-height, 15rem);
	padding: 2.5rem 1.25rem 1.25rem;
	border-radius: 0 0.75rem 0.75rem;
	background-color: var(--pq-folder-tint);
	color: var(--nldesign-color-text, inherit);
}

.pq-case-card--folder.pq-case-card--closed {
	--pq-folder-tint: var(--nldesign-color-background-dark, #e9ecef);
}

.pq-case-card__tab {
	position: absolute;
	z-index: -1;
	inset-block-start: -1.25rem;
	inset-inline-start: 0;
	inline-size: 60%;
	block-size: 1.5625rem;
	border-start-start-radius: 0.75rem;
	background-color: var(--pq-folder-tint);
}

.pq-case-card__tab::after {
	content: '';
	position: absolute;
	inset-block-start: 0;
	inset-inline-start: 91.6%;
	inline-size: 16.7%;
	block-size: 1.375rem;
	transform: skewX(30deg);
	background-color: var(--pq-folder-tint);
}

.pq-case-card__paper {
	position: absolute;
	inset-block-start: 0.5rem;
	inset-inline-end: 0.5rem;
	inline-size: 50%;
	block-size: 1.25rem;
	border-start-end-radius: 0.75rem;
	background-color: var(--nldesign-color-background, #fff);
}

.pq-case-card__main {
	display: flex;
	flex: 1 1 auto;
	flex-direction: column;
	gap: 0.375rem;
}

.pq-case-card--folder .pq-case-card__title--board {
	font-size: 1.25rem;
	font-weight: 700;
	line-height: 1.35;
}

.pq-case-card__via {
	font-size: 0.9375rem;
	line-height: 1.45;
}

.pq-case-card__steps {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
}

.pq-case-card--folder .pq-case-card__line {
	font-size: 0.9375rem;
}

.pq-case-card--folder .pq-case-card__bar--board {
	block-size: 0.375rem;
	background-color: var(--nldesign-color-background, #fff);
}

/* The tag in a folder: a white pill on the tint, its words in the dark
   primary when nothing is asked of the resident. */
.pq-case-card--folder .pq-data-badge {
	padding: 0.25rem 0.75rem;
	border-width: 0;
	border-radius: 0.875rem;
	font-size: 0.9375rem;
	line-height: 1.35;
}

.pq-case-card--folder .pq-data-badge.nl-data-badge--info,
.pq-case-card--folder .pq-data-badge.nl-data-badge--neutral {
	background-color: var(--nldesign-color-background, #fff);
	color: var(--nldesign-color-primary-hover, #234a78);
}

/* "Wacht op u" in a folder: the board's amber pill (#FFF4DE in #7A4F00),
   the set's warning status badge colours first, so it stays a chip on an
   install without the set's tokens. */
.pq-case-card--folder .pq-data-badge.nl-data-badge--warning {
	background-color: var(
		--nldesign-component-status-badge-warning-background-color,
		#fff4de
	);
	color: var(--nldesign-component-status-badge-warning-color, #7a4f00);
	font-weight: 600;
}

.pq-case-card--folder.pq-case-card--closed .pq-data-badge.nl-data-badge--neutral {
	color: var(--nldesign-color-text, inherit);
}

.pq-case-card__foot {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: flex-end;
	gap: 0.5rem 0.75rem;
	padding-block-start: 0.875rem;
	border-block-start: 1px solid var(--pq-folder-line);
}

.pq-case-card--compact .pq-case-card__foot {
	justify-content: flex-start;
	align-items: center;
}

.pq-case-card--folder .pq-case-card__due {
	font-size: 0.9375rem;
}

.pq-case-card--folder .pq-case-card__due strong {
	font-size: 1rem;
}

@media (max-width: 480px) {
	.pq-case-card-item--compact,
	.pq-case-card-item--folder {
		margin-block-start: 0;
	}

	.pq-case-card--folder {
		min-block-size: 0;
		padding: 1rem 0;
		border-block-end: 1px solid var(--pq-folder-line);
		border-radius: 0;
		background-color: transparent;
	}

	.pq-case-card__tab,
	.pq-case-card__paper {
		display: none;
	}
}

/* The row: the number over the title, the tag, the due day; three columns
   on a wide screen, stacked on a phone. */
.pq-case-card--row {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(min(100%, 11.25rem), 1fr));
	gap: 0.75rem 1.5rem;
	align-items: center;
	padding: 1.25rem 1.5rem;
}

.pq-case-card--row .pq-case-card__ident {
	flex-direction: column;
	align-items: flex-start;
	gap: 0.25rem;
}

.pq-case-card--row .pq-case-card__title--board {
	font-size: 1.25rem;
}

.pq-case-card__due {
	display: flex;
	flex-direction: column;
	gap: 0.125rem;
	font-size: 1rem;
}
/* The lined row (board rijkshuisstijl/PtOverview's Lopende zaken): no card of
   its own, a hairline above, the title over its line on the left, the tag
   over the step line on the right; stacked on a phone. */
.pq-case-card--lined {
	display: flex;
	flex-direction: row;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: flex-start;
	gap: 0.375rem 1rem;
	padding: 0.875rem 0;
	border: 0;
	border-block-start: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, var(--denhaag-case-card-border-color, #ccc))
		);
	border-radius: 0;
	background-color: transparent;
}

.pq-case-card--lined .pq-case-card__ident {
	flex: 1 1 18rem;
	gap: 0.25rem;
}

.pq-case-card--lined .pq-case-card__title--board {
	font-size: 1rem;
}

.pq-case-card--lined .pq-case-card__title--board .pq-case-card__link {
	color: inherit;
}

.pq-case-card--lined .pq-case-card__tag {
	display: flex;
	flex-direction: column;
	align-items: flex-end;
	gap: 0.375rem;
	text-align: end;
}

.pq-case-card__row-line {
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

@media (max-width: 30rem) {
	.pq-case-card--lined .pq-case-card__tag {
		align-items: flex-start;
		text-align: start;
	}
}
</style>
