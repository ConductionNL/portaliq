<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The next planned maintenance of one of the visitor's own environments,
	in one line (board commonground/PtTickets "Storingen en onderhoud":
	"Gepland: za 20 dec 02.00 uur, update naar 33.0.2, 10 minuten."). The
	rows are the visitor's own `clientMaintenance` (stackiq), so another
	organisation's environment never shows (REQ-CES-001). A failed read says
	"Not available right now." (REQ-CES-011). Signed out the widget shows a
	sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div
		class="nl-own-maintenance"
		:class="{
			'nl-own-maintenance--card pq-own-surface': card,
			'nl-own-maintenance--marked': card && hexMark,
		}"
		data-testid="nl-own-maintenance">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-maintenance-failed">
			{{ tr('Not available right now.') }}
		</p>
		<!-- Board commonground/PtStart "Volgende update": the heading as an
		     eyebrow, the update and its moment as the title, what it means, and
		     the authored links as buttons. -->
		<template v-else-if="!loading && card">
			<!-- Board conduction/PtHome "Volgende stap": a dark hexagon with a
			     checked calendar over the card's top-left corner. -->
			<span
				v-if="hexMark"
				class="pq-maintenance__mark"
				aria-hidden="true"
				data-testid="nl-own-maintenance-mark">
				<svg
					width="24"
					height="24"
					viewBox="0 0 24 24"
					fill="currentColor"
					focusable="false">
					<path
						d="M19,19H5V5H15V3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V11H19M7.91,10.08L6.5,11.5L11,16L21,6L19.59,4.58L11,13.17L7.91,10.08Z" />
				</svg>
			</span>
			<h2 v-if="label" class="pq-maintenance__eyebrow">
				{{ tr(label) }}
			</h2>
			<template v-if="cardBody">
				<p
					class="pq-maintenance__title"
					data-testid="nl-own-maintenance-title">
					{{ cardBody.title }}
				</p>
				<p
					v-if="cardBody.text"
					class="pq-maintenance__text"
					data-testid="nl-own-maintenance-text">
					{{ cardBody.text }}
				</p>
				<div
					v-if="links.length > 0 && textLinks"
					class="pq-maintenance__actions">
					<a
						v-for="link in links"
						:key="link.key"
						class="pq-maintenance__action pq-maintenance__action--link"
						:href="link.href"
						data-testid="nl-own-maintenance-action"
						>{{ link.label }}</a
					>
				</div>
				<div v-else-if="links.length > 0" class="pq-maintenance__actions">
					<a
						v-for="(link, i) in links"
						:key="link.key"
						class="utrecht-button-link utrecht-button-link--html-a pq-maintenance__action"
						:class="
							i === 0
								? 'utrecht-button-link--primary-action pq-maintenance__action--primary'
								: 'utrecht-button-link--secondary-action pq-maintenance__action--secondary'
						"
						:href="link.href"
						data-testid="nl-own-maintenance-action"
						>{{ link.label }}</a
					>
				</div>
			</template>
			<p
				v-else
				class="pq-maintenance__text"
				data-testid="nl-own-maintenance-line">
				{{ line }}
			</p>
		</template>
		<template v-else-if="!loading">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<p class="utrecht-paragraph" data-testid="nl-own-maintenance-line">
				{{ line }}
			</p>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import {
	cardActions,
	maintenanceCard,
	nextWindow,
	plannedLine,
	windowSpanCard,
	withFieldHrefs,
} from './maintenance.js'

import '@utrecht/button-link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/archive/2026-12-26-aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
 */
export default {
	name: 'NlOwnMaintenance',

	components: { SignInPrompt },

	mixins: [ownRows],

	props: {
		/** `card` draws the next window as a card with its title, what it means and the links (board commonground/PtStart "Volgende update"); '' as one line. */
		display: { type: String, default: '' },
		/** The card's links, `{label, labels?, href}` each, a site path or an http(s) address; the first is the main button. */
		actions: { type: Array, default: () => [] },
		/** `hex` puts a hexagon with a checked calendar over the card's top-left corner (board conduction/PtHome "Volgende stap"); '' draws none. Only with `display` card. */
		mark: { type: String, default: '' },
		/** `link` draws the card's links as text links (board conduction/PtHome "Bekijk het plan"); '' as buttons, the first the main one. */
		linkStyle: { type: String, default: '' },
		/** `window` titles the card with the window's time span and names the new versions in its text (board conduction/PtEnvironment "Donderdag 18 december, 20:00 tot 22:00"); '' titles it with the update and its moment. */
		cardTitle: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {boolean} Whether the widget draws as a card.
		 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
		 */
		card() {
			return this.display === 'card'
		},

		/**
		 * @return {boolean} Whether the card carries the hexagon mark.
		 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
		 */
		hexMark() {
			return this.mark === 'hex'
		},

		/**
		 * @return {boolean} Whether the card's links draw as text links.
		 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
		 */
		textLinks() {
			return this.linkStyle === 'link'
		},

		/**
		 * @return {{title: string, text: string}|null} The card's title and text, or null without a planned window.
		 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
		 */
		cardBody() {
			const next = nextWindow(this.rows, this.routeParam)
			const locale = this.mijn?.locale || this.locale
			const span =
				this.cardTitle === 'window'
					? windowSpanCard(next, { tr: this.tr, locale })
					: null
			return span || maintenanceCard(next, this.tr, locale)
		},

		/**
		 * @return {Array<{key: string, label: string, href: string}>} The card's links in the page language.
		 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
		 */
		links() {
			return cardActions(
				withFieldHrefs(this.actions, nextWindow(this.rows, this.routeParam)),
				textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES),
			)
		},

		/**
		 * @return {string} The line about the next planned window.
		 * @spec openspec/changes/archive/2026-12-26-aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
		 */
		line() {
			return plannedLine(
				nextWindow(this.rows, this.routeParam),
				this.tr,
				this.mijn?.locale || this.locale,
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},
}
</script>

<style scoped>
/* Board commonground/PtStart "Volgende update": a dark card. A portal gives
   it its colours through its tokens; the padding and radius are the overview
   card's own, so the surface fills the card. */
.nl-own-maintenance--card {
	display: flex;
	flex-direction: column;
	gap: var(--nldesign-website-own-maintenance-card-gap, 0.75rem);
	padding-block: var(--nldesign-website-overview-card-padding-block, 1rem);
	padding-inline: var(--nldesign-website-overview-card-padding-inline, 1rem);
	border: var(--nldesign-website-own-maintenance-card-border-width, 0) solid
		var(--nldesign-website-own-maintenance-card-border-color, transparent);
	border-radius: var(
		--nldesign-website-own-maintenance-card-border-radius,
		var(--nldesign-website-overview-card-border-radius, 0)
	);
	background: var(--nldesign-website-own-maintenance-card-background, Canvas);
	color: var(--nldesign-website-own-maintenance-card-color, CanvasText);
}

/* Board conduction/PtHome "Volgende stap": room for the hexagon over the
   card's top-left corner. */
.nl-own-maintenance--marked {
	position: relative;
	margin-block-start: var(
		--nldesign-website-own-maintenance-card-marked-margin-block-start,
		1.5rem
	);
	padding-inline-start: var(
		--nldesign-website-own-maintenance-card-marked-padding-inline-start,
		2.5rem
	);
}

.pq-maintenance__mark {
	position: absolute;
	inset-block-start: calc(
		-1 * var(--nldesign-website-own-maintenance-card-mark-offset-block, 1.625rem)
	);
	inset-inline-start: calc(
		-1 *
			var(--nldesign-website-own-maintenance-card-mark-offset-inline, 1.375rem)
	);
	display: inline-flex;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-own-maintenance-card-mark-width, 3.25rem);
	block-size: var(--nldesign-website-own-maintenance-card-mark-height, 3.75rem);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	background-color: var(
		--nldesign-website-own-maintenance-card-mark-background,
		CanvasText
	);
	color: var(--nldesign-website-own-maintenance-card-mark-color, Canvas);
}

/* On a phone the column has no room left of the card: the hexagon moves
   inside its corner and the words start below it. */
@media (max-width: 480px) {
	.nl-own-maintenance--marked {
		padding-block-start: var(
			--nldesign-website-own-maintenance-card-marked-padding-block-start-narrow,
			2.75rem
		);
		padding-inline-start: var(
			--nldesign-website-overview-card-padding-inline,
			1rem
		);
	}

	.nl-own-maintenance--marked .pq-maintenance__mark {
		inset-inline-start: var(
			--nldesign-website-overview-card-padding-inline,
			1rem
		);
	}
}

.pq-maintenance__eyebrow {
	display: inline-flex;
	align-items: center;
	gap: var(--nldesign-website-account-greeting-eyebrow-gap, 0.5rem);
	margin: 0;
	font-family: var(
		--nldesign-website-account-greeting-eyebrow-font-family,
		inherit
	);
	color: var(--nldesign-website-own-maintenance-card-eyebrow-color, inherit);
	font-size: var(--nldesign-website-account-greeting-eyebrow-font-size, 0.75rem);
	font-weight: var(--nldesign-website-account-greeting-eyebrow-font-weight, 700);
	letter-spacing: var(--nldesign-website-account-greeting-eyebrow-letter-spacing);
	text-transform: var(
		--nldesign-website-account-greeting-eyebrow-text-transform,
		none
	);
}

/* The portal's eyebrow mark, as on the greeting; none without the tokens.
   The board's mark is 5:6 (10 x 12). */
.pq-maintenance__eyebrow::before {
	flex: none;
	aspect-ratio: 5 / 6;
	inline-size: var(--nldesign-website-account-greeting-eyebrow-mark-width, 0);
	background: var(
		--nldesign-website-account-greeting-eyebrow-mark-color,
		currentColor
	);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	content: '';
}

.pq-maintenance__title {
	margin: 0;
	font-size: var(--nldesign-website-own-maintenance-card-title-font-size, 1.25rem);
	font-weight: 700;
	line-height: 1.3;
}

.pq-maintenance__text {
	margin: 0;
	color: var(--nldesign-website-own-maintenance-card-text-color, inherit);
	font-size: 0.875rem;
	line-height: 1.5;
}

.pq-maintenance__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.625rem;
}

.pq-maintenance__action--primary.utrecht-button-link {
	border-color: var(
		--nldesign-website-own-maintenance-card-primary-background,
		var(--utrecht-button-primary-action-border-color, currentcolor)
	);
	background-color: var(
		--nldesign-website-own-maintenance-card-primary-background,
		var(--utrecht-button-primary-action-background-color, ButtonFace)
	);
	color: var(
		--nldesign-website-own-maintenance-card-primary-color,
		var(--utrecht-button-primary-action-color, ButtonText)
	);
}

.pq-maintenance__action--secondary.utrecht-button-link {
	border-color: var(
		--nldesign-website-own-maintenance-card-secondary-border-color,
		var(--utrecht-button-secondary-action-border-color, currentcolor)
	);
	background-color: transparent;
	color: var(
		--nldesign-website-own-maintenance-card-secondary-color,
		var(--utrecht-button-secondary-action-color, inherit)
	);
}

.pq-maintenance__action--link {
	color: var(--nldesign-website-own-maintenance-card-link-color, LinkText);
	font-size: 0.9375rem;
	font-weight: 600;
	text-decoration: none;
}

.pq-maintenance__action--link:hover,
.pq-maintenance__action--link:focus-visible {
	text-decoration: underline;
}
</style>
