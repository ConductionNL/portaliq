<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A kanttekening beside the content (design D1 row 60).

	An `aside`, and deliberately NOT announced: a note is context an author
	added, not news that arrived, so it is read where it sits like any other
	text.

	With a `tone` the note is a block on a ground of its own, its heading a
	real heading and its buttons under the text (board kvk/PtStart: "Nog geen
	account?" on the subtle ground, "Hulp nodig?" on the primary colour).
	Without one it is the plain Utrecht note it always was.

	On the `card` ground (board frankendesk/PtService) it is a white card with
	a rule: a list under the text (`items`, numbered with `ordered`, links
	when a line has an `href`), and with `display: action` the buttons first
	and the text beside them, where a signed-in visitor reads `textSignedIn`
	("U bent ingelogd als {name}."). On the `tint` ground it is the same card
	on the set's primary-light tint, without a rule.
-->
<template>
	<aside
		v-if="blockTone"
		class="nl-note-block"
		:class="[`nl-note-block--${blockTone}`, { 'nl-note-block--action': action }]"
		data-testid="nl-note">
		<span
			v-if="logo"
			class="nl-note-block__logo"
			aria-hidden="true"
			data-testid="nl-note-logo" />
		<component
			:is="headingTag"
			v-if="heading"
			class="utrecht-heading-3 nl-note-block__heading">
			{{ heading }}
		</component>
		<p v-if="shownText && !action" class="utrecht-paragraph nl-note-block__text">
			{{ shownText }}
		</p>
		<component
			:is="ordered ? 'ol' : 'ul'"
			v-if="lines.length > 0"
			class="nl-note-block__list"
			:class="{
				'nl-note-block__list--links': linksOnly,
				'nl-note-block__list--emblem': listMark === 'emblem',
			}"
			data-testid="nl-note-list">
			<li v-for="(line, index) in lines" :key="index">
				<a
					v-if="line.link"
					class="utrecht-link nl-note-block__link"
					:href="line.link.href"
					@click="open($event, line.link)"
					>{{ line.label }}</a
				>
				<template v-else>
					{{ line.label }}
				</template>
			</li>
		</component>
		<div
			v-if="links.length > 0 || (action && shownText)"
			class="nl-note-block__buttons">
			<a
				v-for="(link, index) in links"
				:key="index"
				class="nl-note-block__button"
				:href="link.href"
				data-testid="nl-note-button"
				@click="open($event, link)">
				{{ link.label }}
			</a>
			<p
				v-if="action && shownText"
				class="utrecht-paragraph nl-note-block__beside"
				data-testid="nl-note-beside">
				{{ shownText }}
			</p>
		</div>
		<p v-if="badge" class="nl-note-block__badge" data-testid="nl-note-badge">
			{{ badge }}
		</p>
	</aside>
	<aside v-else class="utrecht-note" data-testid="nl-note">
		<p v-if="heading" class="utrecht-heading-3">{{ heading }}</p>
		<p class="utrecht-paragraph">{{ shownText }}</p>
	</aside>
</template>

<script>
import { staysInSite } from '../../components/mijn/links.js'
import {
	noteButtonsFor,
	noteDisplay,
	noteHeadingTag,
	noteItemMark,
	noteItems,
	noteText,
	noteTone,
} from './noteParts.js'

import '@utrecht/note-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'

export default {
	name: 'NlNote',

	props: {
		/** The heading above the text. */
		heading: { type: String, default: '' },
		/** The text the visitor reads. */
		text: { type: String, default: '' },
		/** The text a signed-in visitor reads instead; `{name}` is their name. */
		textSignedIn: { type: String, default: '' },
		/** `subtle`, `inverse`, `card` or `tint` for a block on a ground; empty for the plain note. */
		tone: { type: String, default: '' },
		/** `action`: the buttons first, the text beside them. */
		display: { type: String, default: '' },
		/** Buttons under the text on a toned note: `{label, href}`. */
		buttons: { type: Array, default: () => [] },
		/** The buttons a signed-in visitor gets instead. */
		buttonsSignedIn: { type: Array, default: () => [] },
		/** Lines under the text on a toned note: a string, or `{label, href}` for a link. */
		items: { type: Array, default: () => [] },
		/** Whether the lines are numbered. */
		ordered: { type: Boolean, default: false },
		/** 1 when a toned note carries the page heading (an h1); anything else keeps an h2. */
		headingLevel: { type: [Number, String], default: 2 },
		/** Whether a toned note shows the set's logo above its heading (the light logo on the inverse ground). */
		logo: { type: Boolean, default: false },
		/** `emblem` to mark each list line with the set's emblem in place of a bullet; empty for the bullet. */
		itemMark: { type: String, default: '' },
		/** A short mark under a toned note, such as "powered by Conduction". */
		badge: { type: String, default: '' },
		/** Whether a portal session is there; handed by the host after the authored props. */
		signedIn: { type: Boolean, default: false },
		/** The signed-in visitor's name; handed by the host after the authored props. */
		signedInName: { type: String, default: '' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} The heading element of a toned note.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-toned-note-may-carry-the-page-heading-and-a-badge
		 */
		headingTag() {
			return noteHeadingTag(this.headingLevel)
		},

		/**
		 * @return {string} The ground, or '' for the plain note.
		 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-a-note-may-stand-on-a-ground-with-buttons
		 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
		 */
		blockTone() {
			return noteTone(this.tone)
		},

		/**
		 * @return {boolean} Whether the buttons come first, the text beside them.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
		 */
		action() {
			return noteDisplay(this.display) === 'action'
		},

		/**
		 * @return {string} The text for this visitor.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
		 */
		shownText() {
			return noteText({
				text: this.text,
				textSignedIn: this.textSignedIn,
				signedIn: this.signedIn,
				name: this.signedInName,
			})
		},

		/**
		 * @return {Array<object>} The buttons with a label and a usable address.
		 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-a-note-may-stand-on-a-ground-with-buttons
		 */
		links() {
			return noteButtonsFor({
				buttons: this.buttons,
				buttonsSignedIn: this.buttonsSignedIn,
				signedIn: this.signedIn,
			})
		},

		/**
		 * @return {Array<object>} The list lines.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
		 */
		lines() {
			return noteItems(this.items)
		},

		/**
		 * @return {string} `emblem`, or '' for the plain bullet.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-toned-note-may-carry-the-sets-logo-and-mark-its-lines-with-the-emblem
		 */
		listMark() {
			return noteItemMark(this.itemMark)
		},

		/**
		 * @return {boolean} Whether every line is a link (drawn without bullets).
		 */
		linksOnly() {
			return (
				this.lines.length > 0
				&& this.lines.every((line) => line.link !== null)
			)
		},
	},

	methods: {
		/**
		 * A plain click on a route stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} link The link.
		 * @return {void}
		 */
		open(event, link) {
			if (staysInSite(event, link)) {
				event.preventDefault()
				this.$emit('navigate', link.route)
			}
		},
	},
}
</script>

<style scoped>
.nl-note-block {
	box-sizing: border-box;
	block-size: 100%;
	padding: var(--nldesign-website-block-padding, 28px);
	border-radius: var(--nldesign-website-tile-border-radius, 0);
}

.nl-note-block--subtle {
	background: var(
		--nldesign-color-background-darker,
		var(--nldesign-color-primary-light, Canvas)
	);
	color: var(--utrecht-document-color, CanvasText);
}

.nl-note-block--inverse {
	background: var(--nldesign-color-primary, CanvasText);
	color: var(--nldesign-color-primary-text, Canvas);
}

.nl-note-block__heading {
	margin: 0;
	font-size: 22px;
	line-height: 28px;
}

.nl-note-block--inverse .nl-note-block__heading {
	color: inherit;
}

/* The set's logo above the heading (board commonground/PtSignIn): the light
   logo on the inverse ground, the logo on any other. Drawn from the address
   site.php names, so a set without one draws an empty line of no height. */
.nl-note-block__logo {
	display: block;
	inline-size: 120px;
	block-size: 48px;
	margin-block-end: 20px;
	background-image: var(--nldesign-logo-url, none);
	background-repeat: no-repeat;
	background-position: left center;
	background-size: contain;
}

.nl-note-block--inverse .nl-note-block__logo {
	background-image: var(
		--nldesign-logo-inverse-url,
		var(--nldesign-logo-url, none)
	);
}

/* Each line marked with the set's emblem in place of a bullet. */
ul.nl-note-block__list--emblem {
	gap: 12px;
	padding: 0;
	list-style: none;
}

.nl-note-block__list--emblem > li {
	position: relative;
	padding-inline-start: 32px;
}

.nl-note-block__list--emblem > li::before {
	position: absolute;
	inset-block-start: 2px;
	inset-inline-start: 0;
	inline-size: 22px;
	block-size: 20px;
	background-image: var(--nldesign-emblem-url, none);
	background-repeat: no-repeat;
	background-size: contain;
	content: '';
}

/* A badge under the note (board commonground/PtSignIn: "powered by Conduction"). */
.nl-note-block__badge {
	display: inline-block;
	margin: 20px 0 0;
	padding: 4px 10px;
	border: 1px solid currentcolor;
	border-radius: 999px;
	color: inherit;
	font-size: 13px;
	line-height: 18px;
}

.nl-note-block__text {
	margin: 12px 0 0;
	color: inherit;
	font-size: 15px;
	font-weight: 300;
	line-height: 1.5;
}

.nl-note-block__buttons {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	margin-block-start: 20px;
}

.nl-note-block__button {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	box-sizing: border-box;
	block-size: var(--nldesign-website-block-button-height, 44px);
	padding: 0 18px;
	border-radius: var(--nldesign-website-tile-border-radius, 0);
	font-weight: 500;
	text-decoration: none;
	white-space: nowrap;
}

/* On the subtle ground: outlined in the action colour, at a height of its own when the set gives one. */
.nl-note-block--subtle .nl-note-block__button {
	block-size: var(
		--nldesign-website-block-button-outlined-height,
		var(--nldesign-website-block-button-height, 44px)
	);
	padding-inline: 20px;
	border: 1px solid
		var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
	background: var(--utrecht-document-background-color, Canvas);
	color: var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
}

/* A white card with a rule (board frankendesk/PtService). */
.nl-note-block--card {
	padding: var(--nldesign-website-card-padding, 24px);
	border: 1px solid
		var(--nldesign-color-border, var(--utrecht-document-color, CanvasText));
	background: var(--utrecht-document-background-color, Canvas);
	color: var(--utrecht-document-color, CanvasText);
}

/* A set may draw the tint card as its boards do (commonground/PtOrder
   "Liever eerst een offerte?": the set's tint as ground and edge, its card
   radius, a 20px padding, a 16px title). Unset, as before. */
.nl-note-block--tint {
	padding: var(
		--nldesign-website-note-tint-padding,
		var(--nldesign-website-card-padding, 24px)
	);
	border: var(--nldesign-website-note-tint-border-width, 0) solid
		var(--nldesign-website-note-tint-background, transparent);
	border-radius: var(--nldesign-website-note-tint-border-radius, 0);
	background: var(
		--nldesign-website-note-tint-background,
		var(
			--nldesign-color-primary-light,
			var(--nldesign-color-background-darker, Canvas)
		)
	);
	color: var(--utrecht-document-color, CanvasText);
}

.nl-note-block--tint .nl-note-block__heading {
	font-size: var(--nldesign-website-note-tint-title-font-size, 18px);
	line-height: var(--nldesign-website-note-tint-title-line-height, 24px);
}

.nl-note-block--card .nl-note-block__heading {
	font-size: 18px;
	line-height: 24px;
}

.nl-note-block--tint .nl-note-block__text {
	font-size: 14px;
}

.nl-note-block__list {
	display: grid;
	gap: 8px;
	margin: 14px 0 0;
	padding: 0 0 0 20px;
	font-size: 15px;
	line-height: 1.5;
}

ul.nl-note-block__list {
	list-style: disc;
}

ol.nl-note-block__list {
	list-style: decimal;
}

ul.nl-note-block__list--links {
	padding: 0;
	list-style: none;
}

/* The link stays a line of the list, where a bare `.utrecht-link` rule from
   the shared app sheet makes it a flex box. */
.nl-note-block__link {
	display: inline;
}

/* On the card: outlined in the action colour, as on the subtle ground. */
.nl-note-block--card .nl-note-block__button {
	padding-inline: 20px;
	border: 1px solid
		var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
	background: var(--utrecht-document-background-color, Canvas);
	color: var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
}

/* The action card: the first button filled, the text beside the buttons. */
.nl-note-block--action .nl-note-block__buttons {
	align-items: center;
	gap: 12px;
	margin-block-start: 0;
}

.nl-note-block--action .nl-note-block__heading + .nl-note-block__buttons {
	margin-block-start: 14px;
}

.nl-note-block--action .nl-note-block__button:first-child {
	background: var(
		--nldesign-color-action,
		var(--nldesign-color-primary, CanvasText)
	);
	color: var(
		--nldesign-color-action-text,
		var(--nldesign-color-primary-text, Canvas)
	);
}

.nl-note-block__beside {
	margin: 0;
	font-size: 14px;
	color: var(--nldesign-color-text-muted, inherit);
}

/* On the primary colour: a ghost button in the text colour. */
.nl-note-block--inverse .nl-note-block__button {
	border: 2px solid currentcolor;
	color: inherit;
}

.nl-note-block__button:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}
</style>
