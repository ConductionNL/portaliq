<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The overview's opening (site-school-blocks, `greeting` block): today's
	date, "Goedemorgen, Fatima" by the hour, and at most one call to action
	on the right. On /mijn it is the page's heading, with the id and test id
	the account heading always had, so a test that waits for that heading
	finds it either way. The first name comes from the session, never from
	the page.
-->
<template>
	<div
		class="pq-greeting"
		:class="{ 'pq-greeting--band': block.display === 'band' }"
		data-testid="mijn-greeting">
		<!-- The band's pattern at its end edge (board conduction/PtHome: the
		     hexagon raster, Conduction only, chosen by the portal's
		     `motif`). Decoration, so hidden from assistive technology. -->
		<svg
			v-if="hexMesh"
			class="pq-greeting__motif"
			aria-hidden="true"
			focusable="false"
			viewBox="0 0 640 220"
			preserveAspectRatio="xMaxYMid slice"
			data-testid="mijn-greeting-motif">
			<defs>
				<pattern
					:id="motifId"
					x="0"
					y="-10"
					width="55.43"
					height="96"
					patternUnits="userSpaceOnUse">
					<g class="pq-greeting__motif-lines">
						<polygon
							points="0,-32 27.71,-16 27.71,16 0,32 -27.71,16 -27.71,-16" />
						<polygon
							points="55.43,-32 83.14,-16 83.14,16 55.43,32 27.71,16 27.71,-16" />
						<polygon
							points="27.71,16 55.43,32 55.43,64 27.71,80 0,64 0,32" />
						<polygon
							points="0,64 27.71,80 27.71,112 0,128 -27.71,112 -27.71,80" />
						<polygon
							points="55.43,64 83.14,80 83.14,112 55.43,128 27.71,112 27.71,80" />
					</g>
				</pattern>
			</defs>
			<rect width="640" height="220" :fill="`url(#${motifId})`" />
			<polygon
				class="pq-greeting__motif-cell"
				points="500,54 555.43,86 555.43,150 500,182 444.57,150 444.57,86" />
			<polygon
				class="pq-greeting__motif-cell"
				points="583.14,102 610.86,118 610.86,150 583.14,166 555.43,150 555.43,118" />
		</svg>
		<div class="pq-greeting__text">
			<p
				v-if="today"
				class="pq-greeting__date"
				:class="{
					'pq-greeting__date--last-login': lastLogin !== '',
					'pq-greeting__date--eyebrow': lastLogin === '' && eyebrow !== '',
				}"
				data-testid="mijn-greeting-date">
				{{ today }}
			</p>
			<h1
				v-if="pageHeading"
				id="site-account-title"
				class="utrecht-heading-1 pq-greeting__title"
				data-testid="site-account-title">
				<template v-if="marked"
					>{{ marked.before }}<NoTranslate :value="marked.value" />{{
						marked.after
					}}</template
				>
				<template v-else>{{ words }}</template>
			</h1>
			<h2 v-else class="utrecht-heading-2 pq-greeting__title">
				<template v-if="marked"
					>{{ marked.before }}<NoTranslate :value="marked.value" />{{
						marked.after
					}}</template
				>
				<template v-else>{{ words }}</template>
			</h2>
			<!-- The portal's own line under the greeting (greeting-line-names-the-account). -->
			<p
				v-if="shownLine"
				class="pq-greeting__line"
				data-testid="mijn-greeting-line">
				<template v-for="(part, index) in lineParts"
					><strong
						v-if="part.strong"
						:key="index"
						class="pq-greeting__strong"
						translate="no"
						>{{ part.text }}</strong
					><template v-else>{{ part.text }}</template></template
				>
			</p>
			<!-- The organisation the account acts for, as a button that opens its
			     page (greeting-intro-and-organisation-chooser, board kvk/PtHome). -->
			<button
				v-if="organisation"
				type="button"
				class="pq-greeting__organisation"
				data-testid="mijn-greeting-organisation"
				@click="go($event, organisation.route)">
				<svg
					class="pq-greeting__organisation-icon"
					viewBox="0 0 24 24"
					aria-hidden="true"
					focusable="false">
					<path
						d="M12,18H6V14H12M21,14V12L20,7H4L3,12V14H4V20H14V14H18V20H20V14M20,4H4V6H20V4Z" />
				</svg>
				<span translate="no">{{ organisation.label }}</span>
				<svg
					class="pq-greeting__organisation-chevron"
					viewBox="0 0 24 24"
					aria-hidden="true"
					focusable="false">
					<path
						d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
				</svg>
			</button>
		</div>
		<!-- An action opens where the page opens actions: the host fills this. -->
		<div v-if="$slots.action" class="pq-greeting__action">
			<slot name="action" />
		</div>
		<a
			v-else-if="cta"
			class="utrecht-button utrecht-button--primary-action pq-greeting__action"
			:href="cta.href"
			data-testid="mijn-greeting-action"
			@click="open">
			{{ block.label }}
		</a>
		<!-- Without an action of its own, the buttons the portal places here
		     (greeting-actions-from-the-portal): the first the main one. -->
		<div
			v-else-if="portalActions.length > 0"
			class="pq-greeting__action pq-greeting__actions"
			data-testid="mijn-greeting-actions">
			<a
				v-for="action in portalActions"
				:key="action.route"
				class="utrecht-button"
				:class="[
					action.primary
						? 'utrecht-button--primary-action'
						: 'utrecht-button--secondary-action',
				]"
				:href="action.href"
				data-testid="mijn-greeting-portal-action"
				@click="go($event, action.route)">
				<!-- The button's icon (greetingActions `icon`, board
				     conduction/PtHome): decorative, the words carry the meaning. -->
				<svg
					v-if="iconPathOf(action)"
					class="pq-greeting__action-icon"
					viewBox="0 0 24 24"
					aria-hidden="true"
					focusable="false">
					<path :d="iconPathOf(action)" />
				</svg>
				{{ action.label }}
			</a>
		</div>
	</div>
</template>

<script>
import NoTranslate from '../NoTranslate.vue'
import { formatTag } from '../../../shared/readingLanguage.js'
import { markAround } from '../../lib/markAround.js'
import { headIconPath } from '../../lib/pageHead.js'
import { figureCollectionOf } from './figures.js'
import {
	dateLineOf,
	firstNameOf,
	greetingActionsFor,
	greetingFor,
	greetingLineFor,
	greetingLinePartsFor,
	lastLoginLineOf,
	portalTextIn,
	salutationOf,
} from './greeting.js'
import { lineFactsIn, lineFactValues, lineWithRowFacts } from './lineFacts.js'
import { siteHref } from './siteHref.js'
import {
	headingStateIn,
	headingStateOf,
	statusLineIn,
	statusLineOf,
	statusLineSources,
} from './statusLine.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
 */
export default {
	name: 'GreetingBlock',

	components: { NoTranslate },

	props: {
		/** The greeting block. */
		block: { type: Object, required: true },
		/** The session, for the first name. */
		session: { type: Object, default: null },
		/** The route of the page the block names, resolved by the host. */
		route: { type: String, default: '' },
		/** Whether this greeting is the page's own heading (/mijn). */
		pageHeading: { type: Boolean, default: false },
		/** The line under the greeting, already filled; '' draws none. */
		line: { type: String, default: '' },
		/** Now, for a test. */
		now: { type: Date, default: null },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** The portal's `greetingActions`, drawn when the block has no action of its own. */
		actions: { type: Array, default: () => [] },
		/** The portal's `greetingComma`: false says "Goedemorgen Fenna". */
		comma: { type: Boolean, default: true },
		/** The portal's `greetingDateCapitalised`: false writes the date as the language does. */
		dateCapitalised: { type: Boolean, default: true },
		/** The placeholder names whose values the line sets in bold (`greetingLineStrong`). */
		lineStrong: { type: Array, default: () => [] },
		/** The portal's `greetingLineFacts`: placeholders of the line filled from the client's rows. */
		lineFacts: { type: Object, default: null },
		/** The organisation button under the line, `{label, route}`, already filled; null draws none. */
		organisation: { type: Object, default: null },
		/** The portal's `greetingSalutation`: greet by the session's salutation ("Welkom, mevrouw Van Dam") when it has one. */
		salutation: { type: Boolean, default: false },
		/** The portal's `greetingDateLine`: `lastLogin` names the previous sign-in over the greeting instead of today's date. */
		dateLine: { type: String, default: 'today' },
		/** The contributions aggregate, for the collections the block's `statusLine` reads. */
		contributions: { type: Array, default: () => [] },
		/** The site api, to read those collections; without one the status line says nothing. */
		api: { type: Object, default: null },
	},

	emits: ['navigate'],

	data() {
		return {
			/** The rows per `app:collection` the status line reads; 'failed' on a failed read. */
			statusRows: {},
		}
	},

	computed: {
		/**
		 * Whether the band draws the hexagon raster: a band whose portal
		 * chose `motif: hex-mesh` (Conduction only, board conduction/PtHome).
		 *
		 * @return {boolean}
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		hexMesh() {
			return this.block?.display === 'band' && this.block?.motif === 'hex-mesh'
		},

		/**
		 * The pattern's id, one per mounted band so two never collide.
		 *
		 * @return {string}
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		motifId() {
			return `pq-greeting-mesh-${this.$.uid}`
		},

		/**
		 * @return {Function} The translator.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} "Goedemorgen, Fatima".
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		words() {
			const state = headingStateOf(this.headingState, {
				rowsBySource: this.statusRows,
				now: this.now || new Date(),
			})
			return state === '' ? this.greeting : `${this.greeting}, ${state}`
		},

		/**
		 * @return {string} "Goedemorgen, Fatima", without a heading state.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		greeting() {
			return greetingFor(this.session, this.now || new Date(), this.tr, {
				comma: this.comma,
				salutation: this.salutation,
				locale: this.locale,
			})
		},

		/**
		 * The block's state after the greeting, in the page language (board
		 * commonground/PtStart: "Goedemorgen Sanne, alles werkt").
		 *
		 * @return {object|null} The clause, or null without one.
		 * @spec openspec/changes/greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
		 */
		headingState() {
			return headingStateIn(this.block?.headingState, this.locale)
		},

		/**
		 * @return {{before: string, value: string, after: string}|null} The greeting split around the first name, so the name can be left untranslated.
		 * @spec openspec/changes/personal-data-left-untranslated/specs/site-chrome/spec.md#requirement-browser-translation-leaves-names-and-personal-data-alone-req-pdu-001
		 */
		marked() {
			const salutation = this.salutation
				? salutationOf(this.session, this.locale)
				: ''
			return markAround(this.words, salutation || firstNameOf(this.session))
		},

		/**
		 * @return {string} "Laatst ingelogd op 28 november 2026 om 19:12" for a portal that names the previous sign-in, or ''.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		lastLogin() {
			return this.dateLine === 'lastLogin'
				? lastLoginLineOf(this.session, formatTag(this.locale), this.tr)
				: ''
		},

		/**
		 * The block's line over the greeting (`eyebrow`, per language in
		 * `eyebrows`), filled from the session: "Gemeente Zuiddrecht · klant
		 * sinds 2024" on board conduction/PtHome. '' without one or with a
		 * value missing, and the date stands.
		 *
		 * @return {string} The line, or ''.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		eyebrow() {
			return greetingLineFor(
				portalTextIn(this.block.eyebrow, this.block.eyebrows, this.locale),
				this.session,
			)
		},

		/**
		 * @return {string} "Maandag 5 oktober 2026", "Laatst ingelogd op 28 november 2026 om 19:12" for a portal that names the previous sign-in, the block's own line over the greeting, or '' for a block without its date.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		today() {
			// The previous sign-in is the portal's own line: it shows over an
			// app's greeting that leaves today's date out (dossiq's overview);
			// then the block's own line over the greeting.
			const lead = this.lastLogin || this.eyebrow
			if (lead !== '') {
				return lead
			}
			if (this.block.showDate === false) {
				return ''
			}
			const text = new Intl.DateTimeFormat(formatTag(this.locale), {
				weekday: 'long',
				day: 'numeric',
				month: 'long',
				year: 'numeric',
			}).format(this.now || new Date())
			return dateLineOf(text, this.dateCapitalised)
		},

		/**
		 * @return {Array<{text: string, strong: boolean}>} The line, with the portal's bold values apart.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-set-values-in-the-greeting-line-in-bold
		 */
		lineParts() {
			return greetingLinePartsFor(
				this.shownLine,
				this.session,
				this.lineStrong,
			)
		},

		/**
		 * The block's status line in the page language (board conduction/PtHome).
		 *
		 * @return {Array<Array<object>>} Its sentences.
		 * @spec openspec/changes/greeting-status-line/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
		 */
		statusSentences() {
			return statusLineIn(this.block?.statusLine, this.locale)
		},

		/**
		 * The line under the greeting: the portal's own line, then the status
		 * line said from the client's rows ("Je omgeving draait. Eén ticket
		 * wacht op je antwoord ..."); either alone when the other is empty.
		 *
		 * @return {string} The line, or ''.
		 * @spec openspec/changes/greeting-status-line/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
		 */
		shownLine() {
			const status = statusLineOf(this.statusSentences, {
				rowsBySource: this.statusRows,
				locale: this.locale,
				now: this.now || new Date(),
			})
			return [this.lineWithFacts, status]
				.filter((part) => part !== '')
				.join(' ')
		},

		/**
		 * The portal's facts from the client's rows, well formed.
		 *
		 * @return {object} The facts per placeholder name.
		 * @spec openspec/changes/greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
		 */
		rowFacts() {
			return lineFactsIn(this.lineFacts)
		},

		/**
		 * The portal's line with its row facts filled in ("· pakket Gemeente ·");
		 * a part whose fact has no value yet is left out.
		 *
		 * @return {string} The line, or ''.
		 * @spec openspec/changes/greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
		 */
		lineWithFacts() {
			if (Object.keys(this.rowFacts).length === 0) {
				return this.line
			}
			return lineWithRowFacts(
				this.line,
				lineFactValues(this.rowFacts, {
					rowsBySource: this.statusRows,
					locale: this.locale,
				}),
			)
		},

		/**
		 * What the block reads from the client's rows: the status line's
		 * clauses, the heading state and the line's row facts.
		 *
		 * @return {Array<Array<object>>} Everything with a source, per sentence.
		 * @spec openspec/changes/greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
		 * @spec openspec/changes/greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
		 */
		statusReads() {
			const reads = [...this.statusSentences]
			if (this.headingState) {
				reads.push([this.headingState])
			}
			const facts = Object.values(this.rowFacts)
			if (facts.length > 0) {
				reads.push(facts)
			}
			return reads
		},

		/**
		 * @return {object|null} The call to action, with its address.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		cta() {
			if (!this.block.label) {
				return null
			}
			const route = this.block.route || this.route
			return route ? { route, href: siteHref(route) } : null
		},

		/**
		 * @return {Array<object>} The portal's buttons, in the page language, with their addresses.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
		 */
		portalActions() {
			return greetingActionsFor(this.actions, this.locale).map((action) => ({
				...action,
				href: siteHref(action.route),
			}))
		},
	},

	watch: {
		statusReads: { handler: 'loadStatus', immediate: true },
	},

	methods: {
		/**
		 * Read each collection the status line names once; a collection the
		 * api cannot read, or that no app contributes, stays unsaid.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/greeting-status-line/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
		 */
		async loadStatus() {
			if (typeof this.api?.fetchCollection !== 'function') {
				return
			}
			await Promise.all(
				statusLineSources(this.statusReads).map((source) =>
					this.loadStatusSource(source),
				),
			)
		},

		/**
		 * Read one collection the status line, the heading state or the
		 * line's facts name; a
		 * collection no app contributes stays unsaid.
		 *
		 * @param {{app: string, collection: string}} source The source.
		 * @return {Promise<void>}
		 * @spec openspec/changes/greeting-status-line/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
		 */
		async loadStatusSource(source) {
			const collection = figureCollectionOf(source, this.contributions)
			if (!collection) {
				return
			}
			// Await before spreading: the collections load in parallel, and a
			// spread taken before the await would drop the rows of another.
			const rows = await this.statusRowsOf(collection)
			this.statusRows = {
				...this.statusRows,
				[`${source.app}:${source.collection}`]: rows,
			}
		},

		/**
		 * @param {object} collection The collection to read.
		 * @return {Promise<Array<object>|string>} Its rows, or 'failed' when the api cannot read it.
		 * @spec openspec/changes/greeting-status-line/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
		 */
		async statusRowsOf(collection) {
			let answer
			try {
				answer = await this.api.fetchCollection(collection, { orNull: true })
			} catch {
				answer = null
			}
			return Array.isArray(answer) ? answer : 'failed'
		},

		/**
		 * The path of a greeting button's icon, or '' for none.
		 *
		 * @param {{icon?: string}} action The button.
		 * @return {string} The path data (24 by 24 viewBox).
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
		 */
		iconPathOf(action) {
			return headIconPath(action)
		},

		/**
		 * A plain click on the call to action stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		open(event) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', this.cta.route)
		},

		/**
		 * A plain click on one of the portal's buttons stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The button's route.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
		 */
		go(event, route) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', route)
		},
	},
}
</script>

<style scoped>
.pq-greeting {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	justify-content: space-between;
	gap: 1rem 2rem;
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

/* A theme may cap the text column and set the gap between its lines
   (board kvk/PtHome: 800 wide, gap 8). Without the tokens: today's margins.
   The column gives way to the buttons beside it: capped at 800 its text
   plus the two greeting buttons is wider than the 1164 row, so a column
   that would not shrink sent the buttons to a row of their own (y 404
   against the board's 340). From 20rem down it still wraps, on a phone. */
.pq-greeting__text {
	flex: 1 1 20rem;
	min-inline-size: 0;
	max-inline-size: var(--nldesign-website-account-greeting-text-max-width, none);
}

.pq-greeting__date {
	margin: 0 0 var(--nldesign-website-account-greeting-gap, 0.25rem);
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

/* The block's own line over the greeting (board conduction/PtHome: mono
   11px capitals behind an orange hexagon). Every look is a set token;
   unset, it keeps the date's style and draws no mark. */
.pq-greeting__date--eyebrow {
	display: flex;
	align-items: center;
	gap: var(--nldesign-website-account-greeting-eyebrow-gap, 0);
	font-family: var(
		--nldesign-website-account-greeting-eyebrow-font-family,
		inherit
	);
	font-size: var(--nldesign-website-account-greeting-eyebrow-font-size, inherit);
	font-weight: var(
		--nldesign-website-account-greeting-eyebrow-font-weight,
		inherit
	);
	letter-spacing: var(
		--nldesign-website-account-greeting-eyebrow-letter-spacing,
		normal
	);
	line-height: var(
		--nldesign-website-account-greeting-eyebrow-line-height,
		inherit
	);
	text-transform: var(
		--nldesign-website-account-greeting-eyebrow-text-transform,
		none
	);
	color: var(
		--nldesign-website-account-greeting-eyebrow-color,
		var(
			--thematiq-website-text-muted,
			var(
				--nldesign-color-text-muted,
				var(--utrecht-document-color, CanvasText)
			)
		)
	);
}

.pq-greeting__date--eyebrow::before {
	content: '';
	flex: 0 0 auto;
	inline-size: var(--nldesign-website-account-greeting-eyebrow-mark-width, 0);
	block-size: var(--nldesign-website-account-greeting-eyebrow-mark-height, 0);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	background-color: var(
		--nldesign-website-account-greeting-eyebrow-mark-color,
		currentColor
	);
}

/* The previous sign-in is a meta line on board rijkshuisstijl/PtOverview
   (13px, #334155). Without the tokens it keeps the date's own style. */
.pq-greeting__date--last-login {
	font-size: var(
		--nldesign-website-account-greeting-last-login-font-size,
		inherit
	);
	color: var(
		--nldesign-website-account-greeting-last-login-color,
		var(
			--thematiq-website-text-muted,
			var(
				--nldesign-color-text-muted,
				var(--utrecht-document-color, CanvasText)
			)
		)
	);
}

.pq-greeting__title {
	margin: 0;
}

/* A theme may set the greeting's own size and line box (board kvk/PtHome:
   36/43.2, commonground/PtStart: 32). Without the tokens the heading keeps
   Utrecht's own size and line height. */
h1.pq-greeting__title {
	font-size: var(
		--nldesign-website-account-greeting-font-size,
		var(--utrecht-heading-1-font-size, inherit)
	);
	line-height: var(
		--nldesign-website-account-greeting-line-height,
		var(--utrecht-heading-1-line-height, inherit)
	);
}

.pq-greeting__line {
	margin: var(--nldesign-website-account-greeting-gap, 0.375rem) 0 0;
	font-size: var(--nldesign-website-account-greeting-line-font-size, inherit);
	line-height: var(--nldesign-website-account-greeting-line-line-height, inherit);
	font-weight: 300;
}

.pq-greeting__strong {
	font-weight: var(--nldesign-website-account-greeting-strong-font-weight, 500);
}

/* The organisation button: a quiet outlined box with the shop mark and a
   chevron (board kvk/PtHome: 36 high, 1px #bebebe, 14px, mark 18 / 16). */
.pq-greeting__organisation {
	display: flex;
	inline-size: fit-content;
	align-items: center;
	gap: 0.5rem;
	min-block-size: var(
		--nldesign-website-account-greeting-organisation-height,
		36px
	);
	margin-block-start: var(--nldesign-website-account-greeting-gap, 0.375rem);
	padding: 0 0.75rem;
	border: 1px solid
		var(
			--nldesign-website-account-greeting-organisation-border-color,
			var(--nldesign-color-border, #bebebe)
		);
	border-radius: var(--nldesign-website-account-greeting-organisation-radius, 0);
	background: var(
		--nldesign-website-account-greeting-organisation-background,
		Canvas
	);
	/* A set may name the label's colour (board kvk/PtHome: #343434). */
	color: var(--nldesign-website-account-greeting-organisation-color, currentColor);
	font: inherit;
	font-size: var(
		--nldesign-website-account-greeting-organisation-font-size,
		0.875rem
	);
	cursor: pointer;
}

.pq-greeting__organisation-icon,
.pq-greeting__organisation-chevron {
	flex: none;
	fill: var(
		--nldesign-website-account-greeting-organisation-icon-color,
		var(--nldesign-color-primary, currentColor)
	);
}

.pq-greeting__organisation-icon {
	inline-size: 18px;
	block-size: 18px;
}

.pq-greeting__organisation-chevron {
	inline-size: 16px;
	block-size: 16px;
}

.pq-greeting__action {
	flex: none;
}

/* `display: band` (board conduction/PtHome): the greeting on a full-width
   band in the set's primary colour, from under the header down behind the
   top of the figures row (the band's overlap). The band is the box's own
   shadow, clipped at the sides of the viewport and at the own area's top
   padding, so it bleeds without widening the page. Its ground, ink, quiet
   ink, padding, overlap and the title size are tokens
   (account-greeting-band-*); unset, the primary colour and its text colour.
   The buttons on it follow: the secondary outlined in the band's ink, the
   primary filled in the accent. */
.pq-greeting--band {
	--pq-greeting-band-ground: var(
		--nldesign-website-account-greeting-band-background,
		var(--nldesign-color-primary, CanvasText)
	);
	--pq-greeting-band-ink: var(
		--nldesign-website-account-greeting-band-color,
		var(--nldesign-color-primary-text, Canvas)
	);
	--utrecht-button-secondary-action-color: var(--pq-greeting-band-ink);
	--utrecht-button-secondary-action-border-color: var(--pq-greeting-band-ink);
	--utrecht-button-secondary-action-background-color: transparent;
	/* The site paints an outlined button with the set's own secondary
	   ground (App.vue, !important), white for conduction: on the band the
	   outlined "Vraag een app aan" then drew white on white. On the band
	   it stays outlined in the band's ink (board conduction/PtHome). */
	--nldesign-website-secondary-action-background: transparent;
	--utrecht-button-primary-action-background-color: var(
		--nldesign-website-account-greeting-band-action-background,
		var(--nldesign-color-accent, CanvasText)
	);
	--utrecht-button-primary-action-border-color: var(
		--nldesign-website-account-greeting-band-action-background,
		var(--nldesign-color-accent, CanvasText)
	);
	--utrecht-button-primary-action-color: var(
		--nldesign-website-account-greeting-band-action-color,
		var(--nldesign-color-primary-text, Canvas)
	);
	position: relative;
	margin-block-end: 0;
	padding-block: var(
			--nldesign-website-account-greeting-band-padding-block-start,
			1.5rem
		)
		var(--nldesign-website-account-greeting-band-padding-block-end, 2.5rem);
	background: var(--pq-greeting-band-ground);
	box-shadow: 0 0 0 100vmax var(--pq-greeting-band-ground);
	clip-path: inset(
		calc(-1 * var(--nldesign-website-account-padding-block-start, 0px)) -100vmax
			calc(
				-1 * var(--nldesign-website-account-greeting-band-overlap, 0px)
			) -100vmax
	);
	color: var(--pq-greeting-band-ink);
}

/* The band's pattern (motif hex-mesh): 640 wide at the viewport's end
   edge, from the band's clipped top down into the overlap, behind the
   words. Its lines and cells take the band's deeper tone; a set may name
   it (account-greeting-band-motif-color). */
.pq-greeting--band:has(.pq-greeting__motif) {
	isolation: isolate;
}

.pq-greeting__motif {
	--pq-greeting-motif-color: var(
		--nldesign-website-account-greeting-band-motif-color,
		color-mix(in srgb, var(--pq-greeting-band-ground) 75%, CanvasText)
	);
	position: absolute;
	z-index: -1;
	inset-block-start: calc(
		-1 * var(--nldesign-website-account-padding-block-start, 0px)
	);
	/* At the band's end edge, out into the bleed by as much as a set names
	   (account-greeting-band-motif-bleed); the band's clip keeps it inside
	   the viewport, and no viewport width counts the scrollbar. */
	inset-inline-end: calc(
		-1 * var(--nldesign-website-account-greeting-band-motif-bleed, 0px)
	);
	inline-size: 640px;
	max-inline-size: 100%;
	/* An svg is a replaced element: two block insets do not stretch it. */
	block-size: calc(
		100% + var(--nldesign-website-account-padding-block-start, 0px) +
			var(--nldesign-website-account-greeting-band-overlap, 0px)
	);
	pointer-events: none;
}

.pq-greeting__motif-lines {
	fill: none;
	stroke: var(--pq-greeting-motif-color);
	stroke-width: 1.5;
}

.pq-greeting__motif-cell {
	fill: var(--pq-greeting-motif-color);
}

.pq-greeting--band .pq-greeting__title {
	color: inherit;
}

.pq-greeting--band h1.pq-greeting__title {
	font-size: var(
		--nldesign-website-account-greeting-font-size,
		var(--utrecht-heading-1-font-size, inherit)
	);
	letter-spacing: var(--nldesign-website-account-greeting-letter-spacing, normal);
}

/* The band's buttons are links; they carry no underline (board conduction/PtHome). */
.pq-greeting--band .pq-greeting__actions .utrecht-button {
	text-decoration-line: none;
}

.pq-greeting--band .pq-greeting__date,
.pq-greeting--band .pq-greeting__line {
	color: var(--nldesign-website-account-greeting-band-muted-color, inherit);
}

/* The pair of greeting buttons wraps inside its own row on a phone instead
   of keeping the desktop width (two buttons, 397) and widening the page. */
/* A greeting button's icon before its words (board conduction/PtHome: the
   plus on Nieuw ticket, 18px in the button's own ink). */
.pq-greeting__actions .utrecht-button {
	gap: var(--nldesign-website-head-action-icon-gap, 8px);
}

.pq-greeting__action-icon {
	flex: none;
	inline-size: var(--nldesign-website-head-action-icon-size, 18px);
	block-size: var(--nldesign-website-head-action-icon-size, 18px);
	fill: currentColor;
}

.pq-greeting__actions {
	display: flex;
	flex: 0 1 auto;
	flex-wrap: wrap;
	gap: 0.625rem;
	min-inline-size: 0;
}
</style>
