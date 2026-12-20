<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The ways in this portal offers (design D1 row 55), as a row of buttons or
	as a card that invites the visitor to their own area (site-school-blocks).

	THE WAYS IN ARE THE PORTAL'S, NOT THE PLACEMENT'S. A page cannot invent a
	sign-in route: the shell hands down what the portal declares (DigiD,
	eHerkenning, the broker), and this widget renders those and nothing else.
	A placement that could name its own address would be a phishing surface on
	a government page. The card only words itself: heading, intro, the points
	it lists and a note.
-->
<template>
	<div
		v-if="display === 'card'"
		class="nl-signin-card"
		:class="`nl-signin-card--${['light', 'outline'].includes(tone) ? tone : 'inverse'}`"
		data-testid="nl-sign-in">
		<!-- A small label over the card's heading, such as the platform's
		     address (board commonground/PtSignIn: platform.commonground.nu). -->
		<p
			v-if="eyebrow"
			class="nl-signin-card__eyebrow"
			data-testid="nl-sign-in-eyebrow">
			{{ eyebrow }}
		</p>
		<h2 v-if="heading" class="utrecht-heading-3 nl-signin-card__heading">
			{{ heading }}
		</h2>
		<p v-if="introText" class="utrecht-paragraph nl-signin-card__intro">
			{{ introText }}
		</p>
		<ul v-if="pointList.length > 0" class="nl-signin-card__points">
			<li
				v-for="(point, index) in pointList"
				:key="index"
				class="nl-signin-card__point">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path d="M5 12.5l4.5 4.5L19 7" />
				</svg>
				<span>{{ point }}</span>
			</li>
		</ul>
		<!-- The card lists the portal's own ways in, when the placement names
		     which (board zuidwaard/PtStart): the e-mail link's form, "of",
		     the one-click demo card. Signed in, the one button again. -->
		<div
			v-if="listed.length > 0"
			class="nl-signin-card__ways"
			data-testid="nl-sign-in-ways">
			<template v-for="(way, index) in listed" :key="way.id">
				<div
					v-if="index > 0"
					class="nl-signin-card__or"
					data-testid="nl-sign-in-or">
					<span>{{ say('or') }}</span>
				</div>
				<EmailLinkForm
					v-if="way.form === 'email-link'"
					:authBase="way.authBase"
					:portal="way.portal"
					:label="way.label"
					:fieldLabel="emailLabel"
					:secondary="false" />
				<a
					v-else
					class="nl-signin-card__way"
					:href="way.href"
					:data-testid="`nl-sign-in-${way.id}`">
					<span
						v-if="way.demo"
						class="nl-signin-card__mark"
						aria-hidden="true"
						>{{ say('demoMark') }}</span
					>
					<span class="nl-signin-card__way-text">
						<span>{{ way.label }}</span>
						<span v-if="way.text" class="nl-signin-card__way-hint">{{
							way.text
						}}</span>
					</span>
				</a>
			</template>
		</div>
		<a
			v-else
			class="utrecht-button nl-signin-card__button"
			:class="{
				'utrecht-button--primary-action': ['light', 'outline'].includes(
					tone,
				),
			}"
			:href="button.href"
			:data-testid="`nl-sign-in-${button.id}`"
			@click="open">
			{{ button.label }}
		</a>
		<p v-if="note" class="nl-signin-card__note">
			{{ note
			}}<template v-if="noteAnchor">
				<a
					class="utrecht-link nl-signin-card__note-link"
					:href="noteAnchor.href"
					data-testid="nl-sign-in-note-link"
					@click="openNote"
					>{{ noteAnchor.label }}</a
				></template
			>
		</p>
	</div>

	<!-- ONE BUTTON ON A BAND (board rijkshuisstijl/PtStart, inside the hero):
	     the first way the placement lists, with its DEMO mark, or the one
	     button the card would draw; a small line under it. -->
	<div
		v-else-if="display === 'button'"
		class="nl-signin-band"
		data-testid="nl-sign-in">
		<a
			class="nl-signin-band__button"
			:href="bandButton.href"
			:data-testid="`nl-sign-in-${bandButton.id}`"
			@click="openBand">
			<span
				v-if="bandButton.demo"
				class="nl-signin-card__mark"
				aria-hidden="true"
				>{{ say('demoMark') }}</span
			>
			<span>{{ bandButton.label }}</span>
		</a>
		<p v-if="note" class="nl-signin-band__note">{{ note }}</p>
	</div>

	<div v-else class="nl-signin" data-testid="nl-sign-in">
		<h2 v-if="heading" class="utrecht-heading-3">{{ heading }}</h2>
		<ul class="nl-signin__list">
			<li v-for="way in waysIn" :key="way.id" class="nl-signin__item">
				<a
					class="utrecht-button utrecht-button--primary-action"
					:class="{ 'utrecht-digid-button': way.id === 'digid' }"
					:href="way.href"
					:data-testid="`nl-sign-in-${way.id}`">
					{{ way.label }}
				</a>
			</li>
		</ul>
		<p
			v-if="waysIn.length === 0"
			class="utrecht-paragraph"
			data-testid="nl-sign-in-none">
			{{ noneLabel || say('none') }}
		</p>
	</div>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { authoredLink, staysInSite } from '../../components/mijn/links.js'
import { interpolate } from '../../pages/inbox/translate.js'
import { cardButton, cardIntro, listedWays, safeWays } from './signIn.js'
import strings from './strings.js'

import '@utrecht/digid-button-css/dist/index.css'
import '@utrecht/button-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

export default {
	name: 'NlSignIn',

	components: {
		EmailLinkForm: defineAsyncComponent(
			() => import('../../components/EmailLinkForm.vue'),
		),
	},

	props: {
		/** The heading above the buttons or on the card. */
		heading: { type: String, default: '' },
		/** A small label over the card's heading; empty shows none. */
		eyebrow: { type: String, default: '' },
		/** The ways in the portal declares: `{id, label, href}`, from the host. */
		ways: { type: Array, default: () => [] },
		/** What is said when the portal declares none. */
		noneLabel: { type: String, default: '' },
		/** `buttons`, `card`, or `button` (one button on a band). */
		display: { type: String, default: 'buttons' },
		/** The card's text under the heading. */
		intro: { type: String, default: '' },
		/** The card's text for a visitor who is signed in; none when empty. */
		signedInIntro: { type: String, default: '' },
		/** The card's check list. */
		points: { type: Array, default: () => [] },
		/** The card button's words. */
		buttonLabel: { type: String, default: '' },
		/** The sign-in page, when the portal offers several ways in. */
		signInHref: { type: String, default: '/mijn' },
		/** A small line under the button. */
		note: { type: String, default: '' },
		/** A link after the card's note: `{label, href}` (board kvk/PtStart, "Lees hoe dat werkt"). */
		noteLink: { type: Object, default: null },
		/** `inverse` (a dark card) or `light`. */
		tone: { type: String, default: 'inverse' },
		/**
		 * The kinds of way in the card lists itself, in order (`email-link`,
		 * `example-resident`, ...); empty keeps the one button.
		 */
		listWays: { type: Array, default: () => [] },
		/**
		 * The label of the e-mail field when the card lists the e-mail link
		 * (board zuidwaard/PtStart "E-mailadres"); empty keeps the sign-in page's words.
		 */
		emailLabel: { type: String, default: '' },
		/** Whether the visitor is signed in, from the host. */
		signedIn: { type: Boolean, default: false },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * The one button on a band: the first listed way (its words may be
		 * the placement's), else the card's button.
		 *
		 * @return {object} `{id, label, href, route, demo}`.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-hero-may-stand-centred-with-a-notice-and-the-sign-in
		 */
		/**
		 * The link after the note, when it has a label and a usable address.
		 *
		 * @return {object|null}
		 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-the-sign-in-cards-note-may-end-in-a-link
		 */
		noteAnchor() {
			const label = String(this.noteLink?.label ?? '').trim()
			const link = label ? authoredLink(this.noteLink?.href) : null
			return link ? { ...link, label } : null
		},

		bandButton() {
			const way = this.listed.find((listed) => listed.form === '')
			if (way) {
				return {
					id: way.id,
					label: this.buttonLabel.trim() || way.label,
					href: way.href,
					route: '',
					demo: way.demo,
				}
			}
			return { ...this.button, demo: false }
		},

		/**
		 * @return {Array<object>} The ways in that name a route inside this site.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		waysIn() {
			return safeWays(this.ways)
		},

		/**
		 * @return {Array<object>} The ways the card lists; none once signed in.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-sign-in-card-may-list-the-portals-own-ways-in
		 */
		listed() {
			return this.signedIn ? [] : listedWays(this.ways, this.listWays)
		},

		/**
		 * @return {string} The card's text: the invitation, or once signed in what the page wrote for that.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-does-not-invite-a-signed-in-visitor-to-sign-in
		 */
		introText() {
			return cardIntro({
				intro: this.intro,
				signedInIntro: this.signedInIntro,
				signedIn: this.signedIn,
			})
		},

		/**
		 * @return {Array<string>} The card's points, empty ones left out.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-offers-the-portals-own-ways-in
		 */
		pointList() {
			return (Array.isArray(this.points) ? this.points : [])
				.map((point) => String(point ?? '').trim())
				.filter(Boolean)
		},

		/**
		 * @return {object} The card's one button, with a real address.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-offers-the-portals-own-ways-in
		 */
		button() {
			const button = cardButton({
				ways: this.waysIn,
				signedIn: this.signedIn,
				heading: this.heading,
				buttonLabel: this.buttonLabel.trim(),
				signInHref: this.signInHref,
				say: this.say,
			})
			return button.route
				? { ...button, href: authoredLink(button.route).href }
				: button
		},
	},

	methods: {
		/**
		 * A plain click on the band's button: a route in the site stays in
		 * the site, a way in is a real navigation.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/site-look/spec.md#requirement-a-hero-may-stand-centred-with-a-notice-and-the-sign-in
		 */
		/**
		 * A plain click on the note's route stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 */
		openNote(event) {
			if (staysInSite(event, this.noteAnchor)) {
				event.preventDefault()
				this.$emit('navigate', this.noteAnchor.route)
			}
		},

		openBand(event) {
			if (staysInSite(event, this.bandButton)) {
				event.preventDefault()
				this.$emit('navigate', this.bandButton.route)
			}
		},

		/**
		 * @param {string} key A string key.
		 * @param {object} [vars] Placeholders.
		 * @return {string} The words in the page language.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-offers-the-portals-own-ways-in
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-language-a-site-module-does-not-carry-reads-english-req-sfg-001
		 */
		say(key, vars) {
			const page =
				typeof document !== 'undefined' ? document.documentElement?.lang : ''
			const lang = textLanguage(page, Object.keys(strings))
			return interpolate(strings[lang][key], vars)
		},

		/**
		 * A plain click to a route in the site stays in the site; a way in is a
		 * real navigation to the sign-in edge.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-offers-the-portals-own-ways-in
		 */
		open(event) {
			if (staysInSite(event, this.button)) {
				event.preventDefault()
				this.$emit('navigate', this.button.route)
			}
		},
	},
}
</script>

<style scoped>
/* ONE BUTTON ON A BAND (board rijkshuisstijl/PtStart): the page's own ground
   and the primary colour as ink, so it reads on the hero; the note in the
   band's ink. Tokens only. */
.nl-signin-band {
	display: flex;
	flex-direction: column;
	align-items: inherit;
	gap: 0.75rem;
}

.nl-signin-band__button {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 0.75rem;
	min-block-size: 3.25rem;
	padding-block: 0.5rem;
	padding-inline: 1.75rem;
	border-radius: var(--nldesign-website-border-radius, 0);
	background: var(--utrecht-document-background-color, Canvas);
	color: var(--nldesign-color-primary, CanvasText);
	font-size: 1.125rem;
	font-weight: 700;
	text-decoration: none;
}

.nl-signin-band__button:hover {
	text-decoration: underline;
}

.nl-signin-band__button:focus-visible {
	outline: 3px solid currentcolor;
	outline-offset: 3px;
}

.nl-signin-band__button .nl-signin-card__mark {
	background: var(--utrecht-document-color, CanvasText);
	color: var(--utrecht-document-background-color, Canvas);
}

.nl-signin-band__note {
	margin: 0;
	max-inline-size: 36rem;
	font-size: 0.875rem;
}

/* Layout only for the row; the buttons bring their own colours. The card
   takes its ground from the theme's deep main colour and its marks from the
   accent, both tokens. */
.nl-signin__list {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-signin-card {
	display: flex;
	flex-direction: column;
	gap: 0.875rem;
	padding: 2rem;
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
}

.nl-signin-card--inverse {
	background: var(
		--nldesign-color-primary-hover,
		var(--nldesign-color-primary, CanvasText)
	);
	color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-heading-3-color: var(--nldesign-color-primary-text, Canvas);
	--utrecht-paragraph-color: var(--nldesign-color-primary-text, Canvas);
}

.nl-signin-card--light {
	background: var(--nldesign-color-primary-light, transparent);
	--utrecht-heading-3-color: var(
		--nldesign-color-primary-hover,
		var(--utrecht-document-color, CanvasText)
	);
}

/* A white card with a thin line round it (board Publicatie, "Bewaren of
   volgen"): the page's own ink, a primary button. The page's own ground,
   not transparent, so the card stays white on a band of the theme
   (rows-on-a-band; board zuidwaard/PtStart). */
.nl-signin-card--outline {
	padding: 1.5rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(
				--nldesign-color-border-dark,
				var(--utrecht-color-grey-80, currentcolor)
			)
		);
	background: var(--utrecht-document-background-color, Canvas);
}

.nl-signin-card__heading,
.nl-signin-card__intro {
	margin: 0;
}

.nl-signin-card__points {
	display: grid;
	gap: 0.625rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-signin-card__point {
	display: flex;
	gap: 0.625rem;
}

.nl-signin-card__point svg {
	flex: none;
	inline-size: 1.25rem;
	block-size: 1.25rem;
	margin-block-start: 0.1875rem;
	fill: none;
	stroke: var(--nldesign-color-accent, currentcolor);
	stroke-width: 2.8;
	stroke-linecap: round;
	stroke-linejoin: round;
}

/* The inverse button is a plain `utrecht-button` with its colours set on
   the properties themselves. As a secondary action it vanished into the
   card's ground on the first live run (5 Oct 2026): the app's own
   nlds-app.css makes every resting secondary button transparent with
   !important. */
.nl-signin-card .utrecht-button.nl-signin-card__button {
	justify-content: center;
	inline-size: 100%;
	max-inline-size: none;
	min-block-size: 3.25rem;
	margin-block-start: 0.375rem;
	font-weight: 700;
	font-size: 1.125rem;
	text-decoration: none;
}

.nl-signin-card--inverse .utrecht-button.nl-signin-card__button {
	border-color: var(--nldesign-color-primary-text, Canvas);
	background-color: var(--nldesign-color-primary-text, Canvas);
	color: var(--nldesign-color-primary-hover, CanvasText);
}

/* The listed ways (board zuidwaard/PtStart): a form, a thin "of" line,
   a white card per further way with a small mark. Tokens only. */
.nl-signin-card__ways {
	display: flex;
	flex-direction: column;
	gap: 0.875rem;
}

.nl-signin-card__or {
	display: flex;
	align-items: center;
	gap: 0.75rem;
	font-size: 0.875rem;
	color: var(
		--nldesign-color-text-muted,
		var(--utrecht-document-color, CanvasText)
	);
}

.nl-signin-card__or::before,
.nl-signin-card__or::after {
	content: '';
	flex: 1;
	block-size: 1px;
	background: var(
		--nldesign-color-border,
		var(--utrecht-color-grey-90, currentcolor)
	);
}

.nl-signin-card__way {
	display: flex;
	align-items: center;
	gap: 0.875rem;
	padding: 0.75rem 1rem;
	border: 1px solid
		var(--nldesign-color-border-dark, var(--utrecht-color-grey-80, currentcolor));
	border-radius: var(--utrecht-border-radius-md, 0.375rem);
	background: var(--utrecht-document-background-color, Canvas);
	color: var(--utrecht-document-color, CanvasText);
	font-weight: 600;
	text-decoration: none;
}

.nl-signin-card__way:hover,
.nl-signin-card__way:focus-visible {
	border-color: var(--nldesign-color-primary, currentcolor);
}

.nl-signin-card__mark {
	flex: none;
	padding: 0.25rem 0.5rem;
	border-radius: var(--utrecht-border-radius-sm, 0.25rem);
	background: var(--nldesign-color-primary, CanvasText);
	color: var(--nldesign-color-primary-text, Canvas);
	font-size: 0.75rem;
	font-weight: 700;
	letter-spacing: 0.04em;
}

.nl-signin-card__way-text {
	display: flex;
	flex-direction: column;
	gap: 0.125rem;
}

.nl-signin-card__way-hint {
	font-size: 0.8125rem;
	font-weight: 400;
	color: var(--nldesign-color-text-muted, inherit);
}

.nl-signin-card__note {
	margin: 0;
	font-size: 0.9375rem;
}

/* The link runs on in the note's line (board kvk/PtStart); the shared link
   style lays a link out as a flex box, which broke it onto a line of its own. */
.nl-signin-card .nl-signin-card__note-link {
	display: inline;
}

/* A space between the note and its link, which the template cannot carry. */
.nl-signin-card__note-link::before {
	content: ' ';
	display: inline-block;
	white-space: pre;
}

/*
 * THE CARD'S MEASURES AS SET TOKENS (board kvk/PtStart): a set may name the
 * card's padding, the gap between its parts and a rule above the note; a set
 * that names none keeps the card as it was.
 */
.nl-signin-card--outline {
	padding: var(--nldesign-website-signin-card-padding, 1.5rem);
	gap: var(--nldesign-website-signin-card-gap, 0.875rem);
}

/* A set may space the title, intro and note apart from the card's one gap and
   give the title its own line (board kvk/PtStart: 10px under a 28px title line,
   20px above the note); a set that names none keeps the card's gap. */
.nl-signin-card__eyebrow {
	margin: 0 0 4px;
	color: var(--nldesign-color-accent, var(--nldesign-color-primary));
	font-size: 0.75rem;
	font-weight: 800;
	letter-spacing: 0.12em;
	text-transform: uppercase;
}

.nl-signin-card--inverse .nl-signin-card__eyebrow {
	color: inherit;
}

.nl-signin-card--outline .nl-signin-card__heading {
	line-height: var(
		--nldesign-website-signin-heading-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

.nl-signin-card--outline .nl-signin-card__intro {
	margin-block-start: calc(
		var(
				--nldesign-website-signin-intro-gap,
				var(--nldesign-website-signin-card-gap, 0.875rem)
			) -
			var(--nldesign-website-signin-card-gap, 0.875rem)
	);
}

.nl-signin-card--outline .nl-signin-card__note {
	margin-block-start: calc(
		var(
				--nldesign-website-signin-note-gap,
				var(--nldesign-website-signin-card-gap, 0.875rem)
			) -
			var(--nldesign-website-signin-card-gap, 0.875rem)
	);
}

.nl-signin-card--outline .nl-signin-card__intro {
	font-size: var(
		--nldesign-website-signin-intro-font-size,
		var(--utrecht-paragraph-font-size, inherit)
	);
	font-weight: var(
		--nldesign-website-signin-intro-font-weight,
		var(--utrecht-paragraph-font-weight, inherit)
	);
}

.nl-signin-card--outline .utrecht-button.nl-signin-card__button {
	border-radius: var(
		--nldesign-website-signin-button-radius,
		var(--utrecht-button-border-radius, 0)
	);
}

.nl-signin-card .nl-signin-card__note {
	padding-block-start: var(--nldesign-website-signin-note-padding, 0);
	border-block-start-width: var(--nldesign-website-signin-note-rule-width, 0);
	border-block-start-style: solid;
	border-block-start-color: var(--nldesign-color-border, currentcolor);
	font-size: var(--nldesign-website-signin-note-font-size, 0.9375rem);
	font-weight: var(--nldesign-website-signin-note-font-weight, inherit);
	line-height: 1.5;
}
</style>
