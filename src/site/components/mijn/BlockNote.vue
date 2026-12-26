<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The portal's own note under a block an app contributes ("Onderhoudscontract"
	under "Je installaties"): a heading, a text and at most one link to a page
	of the site. A plain click stays in the site; a modified click opens the
	link as the browser would.
-->
<template>
	<div
		class="pq-block-note"
		:class="{
			'pq-block-note--aside': aside,
			'pq-block-note--person': Boolean(note.person),
			'pq-block-note--bar': note.figure && note.figureDisplay === 'bar',
			'pq-block-note--tint': note.tone === 'tint',
			'pq-block-note--inverse': note.tone === 'inverse',
			'pq-block-note--widget': note.display === 'widget',
		}"
		data-testid="mijn-block-note">
		<!-- In the side column the note is a section of its own, so its
		     title is a heading there (a-portal-lays-out-contributed-blocks). -->
		<!-- The title, and beside it a chip read from the visitor's own row
		     when the note names one; without a chip the row adds no box. -->
		<div
			class="pq-block-note__head"
			:class="{ 'pq-block-note__head--chip': Boolean(note.chip) }">
			<component
				:is="aside ? `h${level}` : 'p'"
				v-if="note.title"
				class="pq-block-note__title"
				:class="{
					'utrecht-heading-3': aside,
					'pq-block-note__title--icon': iconPath !== '',
				}">
				<!-- An optional icon before the title, by its Material Design
			     Icons name; decorative, the title carries the meaning. -->
				<svg
					v-if="iconPath"
					class="pq-block-note__icon"
					viewBox="0 0 24 24"
					aria-hidden="true"
					focusable="false"
					data-testid="mijn-block-note-icon">
					<path :d="iconPath" />
				</svg>
				{{ note.title }}
			</component>
			<NoteChip v-if="note.chip" :chip="note.chip" :mijn="mijn" />
		</div>
		<!-- A figure filled from the open record ("Dag 28 van 42"), large,
		     with its own short line under it ("uiterlijk 30 december"). -->
		<p
			v-if="note.figure"
			class="pq-block-note__figure"
			:class="{ 'pq-block-note__figure--bar': note.figureDisplay === 'bar' }"
			data-testid="mijn-block-note-figure">
			<strong>{{ note.figure }}</strong>
			<span v-if="note.figureNote">{{ note.figureNote }}</span>
		</p>
		<!-- With `figureDisplay: bar` the figure is a line and a bar under it
		     shows how far the term has run (board kvk/PtStatus Termijn); the
		     line says it in words, so the bar is decorative. -->
		<span
			v-if="
				note.figure
				&& note.figureDisplay === 'bar'
				&& typeof note.progress === 'number'
			"
			class="pq-block-note__bar"
			aria-hidden="true"
			data-testid="mijn-block-note-bar">
			<span :style="{ inlineSize: `${Math.round(note.progress * 100)}%` }" />
		</span>
		<!-- What the page draws inside the note, such as the live widget a
		     note names (`widget`, board commonground/PtTickets "Storingen en
		     onderhoud"): under the title, above the text. -->
		<slot />
		<!-- A person (display `person`, board kvk/PtStatus "Behandeld door"):
		     a square tile with their initials, the name and the line under it. -->
		<div
			v-if="note.person"
			class="pq-block-note__person"
			data-testid="mijn-block-note-person">
			<span class="pq-block-note__initials" aria-hidden="true">{{
				note.person.initials
			}}</span>
			<span class="pq-block-note__person-words">
				<strong>{{ note.person.name }}</strong>
				<span v-if="note.person.sub">{{ note.person.sub }}</span>
			</span>
		</div>
		<!-- Terms, each small over its value ("Naam", "Esther van Dam"),
		     then the note's own sentence. -->
		<dl
			v-if="note.terms && note.terms.length"
			class="pq-block-note__terms"
			data-testid="mijn-block-note-terms">
			<div v-for="(row, i) in note.terms" :key="i" class="pq-block-note__term">
				<dt>{{ row.term }}</dt>
				<dd>{{ row.value }}</dd>
			</div>
		</dl>
		<!-- Rows of a head and a line under it ("Esther van Dam", "verzoeker (u)"). -->
		<ul
			v-if="!note.terms && note.rows && note.rows.length"
			class="pq-block-note__rows"
			data-testid="mijn-block-note-rows">
			<li v-for="(row, i) in note.rows" :key="i">
				<strong>{{ row.head }}</strong>
				<span v-if="row.sub">{{ row.sub }}</span>
				<!-- The share done in time as a bar (board conduction/PtTickets
				     "Je afspraken"); only a meter that reads as a percentage. -->
				<span
					v-if="meterOf(row) !== null"
					class="pq-block-note__row-meter"
					role="img"
					:aria-label="row.meter"
					data-testid="mijn-block-note-row-meter"
					><span :style="{ width: `${meterOf(row)}%` }"
				/></span>
				<small
					v-if="row.note"
					class="pq-block-note__row-note"
					data-testid="mijn-block-note-row-note"
					>{{ row.note }}</small
				>
			</li>
		</ul>
		<!-- A line may hold links of its own ("op elk moment [intrekken]
		     (action:withdraw)", board rijkshuisstijl/PtCase "Uw rechten"):
		     an in-site route, or a call to action of the page when the page
		     offers it; otherwise the words read plain. -->
		<ul
			v-else-if="note.lines && note.lines.length > 1"
			class="pq-block-note__lines">
			<li v-for="(parts, i) in lineRows" :key="i">
				<template v-for="(part, p) in parts" :key="p">
					<a
						v-if="part.route"
						class="utrecht-link"
						:href="hrefOf(part.route)"
						data-testid="mijn-block-note-inline-link"
						@click="goTo($event, part.route)"
						>{{ part.text }}</a
					>
					<button
						v-else-if="part.action && offers(part.action)"
						type="button"
						class="pq-block-note__inline-action"
						data-testid="mijn-block-note-inline-action"
						@click="$emit('action', part.action)">
						{{ part.text }}
					</button>
					<template v-else>{{ part.text }}</template>
				</template>
			</li>
		</ul>
		<p
			v-else-if="note.text"
			class="pq-block-note__text"
			:class="{
				'pq-block-note__text--after-terms': note.terms && note.terms.length,
			}">
			<!-- A sentence with a bold value ("U handelt ook namens
			     <strong>J. van Dam</strong>"), else the plain text. -->
			<template v-if="note.parts && note.parts.length">
				<template v-for="(part, i) in note.parts" :key="i">
					<strong
						v-if="part.strong"
						data-testid="mijn-block-note-strong"
						>{{ part.text }}</strong
					>
					<template v-else>{{ part.text }}</template>
				</template>
			</template>
			<template v-else-if="textParts">
				<template v-for="(part, p) in textParts" :key="p">
					<a
						v-if="part.route"
						class="utrecht-link"
						:href="hrefOf(part.route)"
						data-testid="mijn-block-note-inline-link"
						@click="goTo($event, part.route)"
						>{{ part.text }}</a
					>
					<button
						v-else-if="part.action && offers(part.action)"
						type="button"
						class="pq-block-note__inline-action"
						data-testid="mijn-block-note-inline-action"
						@click="$emit('action', part.action)">
						{{ part.text }}
					</button>
					<template v-else>{{ part.text }}</template>
				</template>
			</template>
			<template v-else>{{ note.text }}</template>
		</p>
		<!-- A button that opens a call to action of the page ("Vraag
		     stellen"), outlined, when the note names one instead of a route;
		     filled in the accent on an inverse note ("Meld een storing"). -->
		<p
			v-if="!note.route && note.action && note.label"
			class="pq-block-note__action">
			<button
				type="button"
				class="utrecht-button"
				:class="
					note.tone === 'inverse'
						? 'utrecht-button--primary-action'
						: 'utrecht-button--secondary-action'
				"
				data-testid="mijn-block-note-action"
				@click="$emit('action', note.action, note.preset || null)">
				{{ note.label }}
			</button>
		</p>
		<p v-if="note.route" class="pq-block-note__link">
			<a
				class="utrecht-link"
				:href="href"
				data-testid="mijn-block-note-link"
				@click="go">
				{{ note.label }}
			</a>
		</p>
	</div>
</template>

<script>
import NoteChip from './NoteChip.vue'
import icons from '../../lib/menuIcons.js'
import { lineParts, meterPercent } from './blockNotes.js'
import { siteHref } from './siteHref.js'

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
export default {
	name: 'BlockNote',

	components: { NoteChip },

	props: {
		/** The note in the page language: `{title, text, label, route, action, icon, person, tone}`. */
		note: { type: Object, required: true },
		/** In the page's side column: a section with a heading, not a line under a block. */
		aside: { type: Boolean, default: false },
		/** The heading level of the title in the side column. */
		level: { type: Number, default: 2 },
		/** The calls to action the page can open now: a line's `action:` link to another reads as its words. */
		actions: { type: Array, default: () => [] },
		/** The shell's signed-in data, for a chip read from the visitor's own row. */
		mijn: { type: Object, default: null },
	},

	emits: ['navigate', 'action'],

	computed: {
		/**
		 * @return {string} The link's address.
		 */
		href() {
			return siteHref(this.note.route)
		},

		/**
		 * @return {Array<Array<{text: string, route?: string, action?: string}>>} Each line as parts.
		 */
		lineRows() {
			return (this.note.lines || []).map(
				(line) => lineParts(line) || [{ text: line }],
			)
		},

		/**
		 * @return {Array<{text: string, route?: string, action?: string}>|null} The one-line text as parts, or null without links.
		 */
		textParts() {
			return lineParts(this.note.text)
		},

		/**
		 * @return {string} The path data of the note's icon, or '' for none or an unknown name.
		 */
		iconPath() {
			const name = String(this.note?.icon || '')
			return Object.hasOwn(icons, name) ? icons[name] : ''
		},
	},

	methods: {
		/**
		 * A row's meter as a percentage, or null: no bar.
		 *
		 * @param {{meter?: string}} row The row.
		 * @return {number|null} The percentage.
		 * @spec openspec/changes/aside-note-within-share/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
		 */
		meterOf(row) {
			return meterPercent(row.meter)
		},

		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its address.
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * Whether the page can open this call to action now.
		 *
		 * @param {string} action The action.
		 * @return {boolean}
		 */
		offers(action) {
			return this.actions.includes(action)
		},

		/**
		 * A plain click on a line's link stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The route.
		 * @return {void}
		 */
		goTo(event, route) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', route)
		},

		/**
		 * A plain click on the link stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 */
		go(event) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', this.note.route)
		},
	},
}
</script>

<style scoped>
.pq-block-note {
	display: grid;
	gap: 0.375rem;
	margin-block: calc(-1 * var(--utrecht-space-block-sm, 0.75rem))
		var(--utrecht-space-block-lg, 1.5rem);
	padding-block-start: 0.625rem;
	border-block-start: 1px solid
		var(
			--thematiq-website-border-subtle,
			var(
				--nldesign-color-border-subtle,
				color-mix(in srgb, currentColor 12%, transparent)
			)
		);
}

.pq-block-note p {
	margin: 0;
}

.pq-block-note__title {
	font-weight: 700;
}

/* Without a chip the head row is no box of its own, so the note lays out as
   before; with one the title and the chip share a line (aside-note-chip). */
.pq-block-note__head {
	display: contents;
}

.pq-block-note__head--chip {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 0.5rem;
}

.pq-block-note__chip {
	flex: none;
	padding-block: 0.125rem;
	padding-inline: 0.5rem;
	border-radius: var(--nldesign-website-note-chip-radius, 999px);
	background: var(
		--nldesign-website-note-chip-background,
		var(
			--nldesign-color-primary-light,
			color-mix(in srgb, currentColor 10%, transparent)
		)
	);
	color: var(--nldesign-website-note-chip-color, inherit);
	font-size: 0.8125rem;
	font-weight: 600;
	line-height: 1.4;
	white-space: nowrap;
}

/* A title with an icon: the icon in the title's colour, before it. Size and
   gap are tokens (aside-note-icon). */
.pq-block-note__title--icon {
	display: flex;
	align-items: center;
	gap: var(--nldesign-website-account-aside-icon-gap, 0.625rem);
}

.pq-block-note__icon {
	flex: none;
	inline-size: var(--nldesign-website-account-aside-icon-size, 1.375rem);
	block-size: var(--nldesign-website-account-aside-icon-size, 1.375rem);
	fill: var(--nldesign-website-account-aside-icon-color, currentColor);
}

.pq-block-note__text {
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.pq-block-note__link {
	font-weight: 600;
}

/* Terms stand in one column unless a set names more (board
   conduction/PtTickets "Deze maand": two by two, each figure behind a rule
   in the primary colour, its label small mono capitals). Every look is a
   token (account-aside-terms-*); unset, the plain list as before. */
.pq-block-note__terms {
	display: grid;
	grid-template-columns: repeat(
		var(--nldesign-website-account-aside-terms-columns, 1),
		minmax(0, 1fr)
	);
	gap: var(--nldesign-website-account-aside-terms-gap, 0.75rem);
	margin: 0;
}

.pq-block-note__term {
	padding-inline-start: var(--nldesign-website-account-aside-terms-rule-gap, 0);
	border-inline-start: var(--nldesign-website-account-aside-terms-rule-width, 0)
		solid
		var(
			--nldesign-website-account-aside-terms-rule-color,
			var(--nldesign-color-primary, currentColor)
		);
}

.pq-block-note__term dt {
	font-family: var(
		--nldesign-website-account-aside-terms-label-font-family,
		inherit
	);
	font-size: var(--nldesign-website-account-aside-terms-label-font-size, 0.875rem);
	letter-spacing: var(
		--nldesign-website-account-aside-terms-label-letter-spacing,
		normal
	);
	text-transform: var(
		--nldesign-website-account-aside-terms-label-text-transform,
		none
	);
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.pq-block-note__term dd {
	margin: 0;
	font-size: var(--nldesign-website-account-aside-terms-value-font-size, inherit);
	font-weight: 600;
}

.pq-block-note__text--after-terms {
	padding-block-start: 0.625rem;
	border-block-start: 1px solid
		var(
			--thematiq-website-border-subtle,
			var(
				--nldesign-color-border-subtle,
				color-mix(in srgb, currentColor 12%, transparent)
			)
		);
}

.pq-block-note__inline-action {
	padding: 0;
	margin: 0;
	border: 0;
	background: none;
	font: inherit;
	color: var(--utrecht-link-color, LinkText);
	text-decoration: var(--utrecht-link-text-decoration, underline);
	cursor: pointer;
}

.pq-block-note__inline-action:hover {
	color: var(--utrecht-link-hover-color, var(--utrecht-link-color, LinkText));
}

.pq-block-note__inline-action:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentColor);
	outline-offset: 2px;
}

.pq-block-note__lines {
	margin: 0;
	list-style: disc;
	padding-inline-start: 1.25rem;
	display: grid;
	gap: 0.5rem;
	line-height: 1.5;
}

.pq-block-note__figure {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	gap: 0.25rem 0.75rem;
}

.pq-block-note__figure strong {
	font-size: 1.75rem;
	font-weight: 700;
	line-height: 1.2;
}

.pq-block-note__figure span,
.pq-block-note__rows span {
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.pq-block-note__rows {
	margin: 0;
	padding: 0;
	list-style: none;
	display: grid;
	gap: 0.75rem;
}

.pq-block-note__rows li {
	display: grid;
	grid-template-columns: var(--nldesign-website-note-row-columns, 1fr);
	align-items: baseline;
	gap: 0.125rem 0.5rem;
}

/* With two columns (board conduction/PtTickets "Je afspraken") the head and
   its term share a line, the term at the end; the bar and the line under
   them span the row. */
.pq-block-note__rows li > span:not(.pq-block-note__row-meter) {
	justify-self: var(--nldesign-website-note-row-sub-justify, start);
	font-family: var(--nldesign-website-note-row-sub-font-family, inherit);
}

.pq-block-note__rows li > .pq-block-note__row-meter,
.pq-block-note__rows li > .pq-block-note__row-note {
	grid-column: 1 / -1;
}

/* A row's meter: a thin track with the share done in time (board
   conduction/PtTickets "Je afspraken", 6px, cobalt on cobalt-100). */
.pq-block-note__row-meter {
	display: flex;
	height: var(--nldesign-website-note-row-meter-height, 6px);
	margin-block: 0.25rem 0.125rem;
	background: var(
		--nldesign-website-note-row-meter-track,
		var(--nldesign-color-border-subtle, #dce3f0)
	);
}

.pq-block-note__row-meter > span {
	background: var(
		--nldesign-website-note-row-meter-fill,
		var(--nldesign-color-primary, currentColor)
	);
}

/* A row's line under its head ("Gemiddeld 1u 40 deze maand"), small and
   muted (board conduction/PtTickets "Je afspraken"). */
.pq-block-note__row-note {
	font-size: var(--nldesign-website-note-row-note-font-size, 0.8125rem);
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

/* The figure as a line (`figureDisplay: bar`): its words at the start, its
   note at the end, and a bar of the term under it. Sizes and colours are
   tokens (note-figure-line-*, note-bar-*). */
.pq-block-note__figure--bar {
	justify-content: space-between;
	font-size: var(--nldesign-website-note-figure-line-font-size, 0.9375rem);
}

.pq-block-note__figure--bar strong {
	font-size: inherit;
	font-weight: var(--nldesign-website-note-figure-line-weight, 500);
	line-height: var(--nldesign-website-note-figure-line-height, normal);
	color: var(
		--nldesign-website-note-figure-line-color,
		var(--utrecht-document-color, inherit)
	);
}

.pq-block-note__figure--bar span {
	font-size: var(--nldesign-website-note-figure-line-note-font-size, 0.875rem);
	font-weight: var(--nldesign-website-note-figure-line-note-weight, 300);
}

.pq-block-note__bar {
	display: block;
	block-size: var(--nldesign-website-note-bar-height, 0.5rem);
	border-radius: var(--nldesign-website-note-bar-radius, 0);
	background: var(
		--nldesign-website-note-bar-track,
		color-mix(in srgb, currentColor 8%, transparent)
	);
	overflow: hidden;
}

.pq-block-note__bar span {
	display: block;
	block-size: 100%;
	background: var(
		--nldesign-website-note-bar-fill,
		var(--nldesign-website-account-checklist-done-background, currentColor)
	);
}

/* A person: a square tile with initials beside the name and its line.
   Tile size, colours, radius and the name's weight are tokens
   (note-person-*), the defaults follow the heading colour. */
.pq-block-note__person {
	display: flex;
	align-items: center;
	gap: var(--nldesign-website-note-person-gap, 0.75rem);
}

.pq-block-note__initials {
	flex: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-note-person-tile-size, 2.5rem);
	block-size: var(--nldesign-website-note-person-tile-size, 2.5rem);
	border-radius: var(--nldesign-website-note-person-tile-radius, 0);
	background: var(
		--nldesign-website-note-person-tile-background,
		var(--utrecht-heading-color, CanvasText)
	);
	color: var(--nldesign-website-note-person-tile-color, Canvas);
	font-size: var(--nldesign-website-note-person-tile-font-size, 0.875rem);
	font-weight: 700;
}

.pq-block-note__person-words {
	display: flex;
	flex-direction: column;
	gap: 0.125rem;
	font-size: var(--nldesign-website-note-person-font-size, 0.9375rem);
}

.pq-block-note__person-words strong {
	font-weight: var(--nldesign-website-note-person-name-weight, 500);
	color: var(
		--nldesign-website-note-person-name-color,
		var(--utrecht-document-color, inherit)
	);
}

.pq-block-note__person-words span {
	font-size: var(--nldesign-website-note-person-line-font-size, 0.875rem);
	font-weight: var(--nldesign-website-note-person-line-weight, 300);
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

/* The account's buttons take the account button height on a more specific
   selector, so the note hands its own height down through that token. */
.pq-block-note__action {
	--nldesign-website-account-button-min-height: var(
		--nldesign-website-note-action-min-height,
		2.5rem
	);
}

.pq-block-note__action .utrecht-button {
	min-block-size: var(--nldesign-website-note-action-min-height, 2.5rem);
}

/* In the side column: a section on the subtle ground, as the boards draw "Uw rechten".
   A theme may draw it as a framed panel instead (board rijkshuisstijl/PtOverview:
   white, a 1px hairline): --nldesign-website-note-aside-background and
   --nldesign-website-note-aside-border-width, the edge in the panel colour. */
.pq-block-note--aside {
	margin: 0;
	/* A set may close the card up (board commonground/PtTickets: the three
	   cards under the ticket box). */
	gap: var(--nldesign-website-note-aside-gap, 0.75rem);
	padding: var(--nldesign-website-note-aside-padding, 1.5rem);
	border: var(--nldesign-website-note-aside-border-width, 0) solid
		var(
			--nldesign-website-account-panel-border-color,
			var(--utrecht-color-grey-90, #e6e6e6)
		);
	border-radius: var(--nldesign-website-note-aside-border-radius, 0);
	background: var(
		--nldesign-website-note-aside-background,
		var(
			--nldesign-color-background-subtle,
			color-mix(in srgb, currentColor 5%, transparent)
		)
	);
}

/* The side note's title at the card's own size (boards conduction/PtTickets,
   PtEnvironment and commonground/PtInvoices: 16/19.2), where the aside draws
   a page heading-3. Unset, it reads what the utrecht class reads. */
.pq-block-note--aside .pq-block-note__title.utrecht-heading-3 {
	font-size: var(
		--nldesign-website-note-aside-title-font-size,
		var(--utrecht-heading-3-font-size, revert)
	);
	line-height: var(
		--nldesign-website-note-aside-title-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

.pq-block-note--aside .pq-block-note__text {
	font-size: var(--nldesign-website-note-aside-text-font-size, inherit);
	color: inherit;
}

/* `display: widget` (board conduction/PtEnvironment "Onderhoudsvenster"):
   the note's live widget is the card, so the note draws no ground, edge or
   padding of its own around it (block-note-widget-display). */
.pq-block-note--aside.pq-block-note--widget {
	padding: 0;
	border: 0;
	background: none;
}

/* `tone: tint` in the side column of any page (board commonground/PtInvoices
   "Factuuradres": a pale yellow card): the set's tint as ground and edge,
   --nldesign-website-note-tint-background, else the aside tint a record page
   uses, else the subtle ground. On a record page site-theme.css keeps its own
   rule (note-tint-tone). */
.pq-block-note--aside.pq-block-note--tint {
	border-color: var(
		--nldesign-website-note-tint-background,
		var(--nldesign-website-account-aside-tint, transparent)
	);
	background: var(
		--nldesign-website-note-tint-background,
		var(
			--nldesign-website-account-aside-tint,
			var(
				--nldesign-color-background-subtle,
				color-mix(in srgb, currentColor 5%, transparent)
			)
		)
	);
}

/* `tone: inverse` (board conduction/PtTickets "Storing? Bel direct."): a card
   on the set's primary colour, radius 10, the title 18px in the primary text colour,
   the sentence a 14px line in the light primary, and the button filled in the
   set's accent at 44px / 15px / 600. Each is a token (note-inverse-*). */
.pq-block-note--aside.pq-block-note--inverse {
	border-width: 0;
	border-radius: var(--nldesign-website-note-inverse-border-radius, 10px);
	background: var(
		--nldesign-website-note-inverse-background,
		var(--nldesign-color-primary, CanvasText)
	);
	color: var(
		--nldesign-website-note-inverse-color,
		var(--nldesign-color-primary-text, Canvas)
	);
}

.pq-block-note--aside.pq-block-note--inverse .pq-block-note__title {
	color: inherit;
	font-size: var(--nldesign-website-note-inverse-title-font-size, 1.125rem);
	line-height: var(--nldesign-website-note-inverse-title-line-height, 1.15);
	letter-spacing: var(
		--nldesign-website-note-inverse-title-letter-spacing,
		-0.02em
	);
}

.pq-block-note--aside.pq-block-note--inverse .pq-block-note__text {
	font-size: var(--nldesign-website-note-inverse-text-font-size, 0.875rem);
	line-height: 1.5;
	color: var(
		--nldesign-website-note-inverse-text-color,
		var(--nldesign-color-primary-light-hover, inherit)
	);
}

.pq-block-note--aside.pq-block-note--inverse .pq-block-note__action .utrecht-button {
	min-block-size: var(--nldesign-website-note-inverse-action-min-height, 44px);
	padding-block: 0;
	padding-inline: var(--nldesign-website-note-inverse-action-padding-inline, 18px);
	border-color: var(
		--nldesign-website-note-inverse-action-background,
		var(--nldesign-color-accent, currentColor)
	);
	background-color: var(
		--nldesign-website-note-inverse-action-background,
		var(--nldesign-color-accent, transparent)
	);
	color: var(
		--nldesign-website-note-inverse-action-color,
		var(--nldesign-color-primary-text, Canvas)
	);
	font-size: var(--nldesign-website-note-inverse-action-font-size, 15px);
	font-weight: var(--nldesign-website-note-inverse-action-font-weight, 600);
}

/* An inverse note's icon is a tile above its title (board conduction/PtTickets:
   a 40 by 46 hexagon in the accent, the alert sign 20px in white over
   "Storing? Bel direct."). Size, ground, ink and shape are tokens
   (note-inverse-icon-*); unset, a 40px square in the accent. */
.pq-block-note--aside.pq-block-note--inverse .pq-block-note__title--icon {
	flex-direction: column;
	align-items: flex-start;
	gap: var(--nldesign-website-note-inverse-icon-gap, 12px);
}

.pq-block-note--aside.pq-block-note--inverse .pq-block-note__icon {
	box-sizing: border-box;
	inline-size: var(--nldesign-website-note-inverse-icon-width, 40px);
	block-size: var(--nldesign-website-note-inverse-icon-height, 40px);
	padding-block: calc(
		(var(--nldesign-website-note-inverse-icon-height, 40px) - 20px) / 2
	);
	padding-inline: calc(
		(var(--nldesign-website-note-inverse-icon-width, 40px) - 20px) / 2
	);
	background: var(
		--nldesign-website-note-inverse-icon-background,
		var(--nldesign-color-accent, currentColor)
	);
	fill: var(
		--nldesign-website-note-inverse-icon-color,
		var(--nldesign-color-primary-text, Canvas)
	);
	clip-path: var(--nldesign-website-note-inverse-icon-shape, none);
}

/* Beside a person or a term bar the sentence is a muted note under it, as
   board kvk/PtStatus draws "Behandeld door" and "Termijn" (note-sentence-*). */
.pq-block-note--aside:is(.pq-block-note--person, .pq-block-note--bar)
	.pq-block-note__text {
	font-size: var(--nldesign-website-note-sentence-font-size, 0.875rem);
	font-weight: var(--nldesign-website-note-sentence-weight, 300);
	color: var(
		--nldesign-website-note-sentence-color,
		var(--thematiq-website-text-muted, var(--nldesign-color-text-muted, inherit))
	);
}
</style>
