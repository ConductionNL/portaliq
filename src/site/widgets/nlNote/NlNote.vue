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
-->
<template>
	<aside
		v-if="blockTone"
		class="nl-note-block"
		:class="`nl-note-block--${blockTone}`"
		data-testid="nl-note">
		<h2 v-if="heading" class="utrecht-heading-3 nl-note-block__heading">
			{{ heading }}
		</h2>
		<p v-if="text" class="utrecht-paragraph nl-note-block__text">
			{{ text }}
		</p>
		<div v-if="links.length > 0" class="nl-note-block__buttons">
			<a
				v-for="(link, index) in links"
				:key="index"
				class="nl-note-block__button"
				:href="link.href"
				data-testid="nl-note-button"
				@click="open($event, link)">
				{{ link.label }}
			</a>
		</div>
	</aside>
	<aside v-else class="utrecht-note" data-testid="nl-note">
		<p v-if="heading" class="utrecht-heading-3">{{ heading }}</p>
		<p class="utrecht-paragraph">{{ text }}</p>
	</aside>
</template>

<script>
import { authoredLink, staysInSite } from '../../components/mijn/links.js'

import '@utrecht/note-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/** The grounds a note may stand on. */
const TONES = ['subtle', 'inverse']

/** The most buttons one note carries. */
const MAX_BUTTONS = 3

export default {
	name: 'NlNote',

	props: {
		/** The heading above the text. */
		heading: { type: String, default: '' },
		/** The text the visitor reads. */
		text: { type: String, default: '' },
		/** `subtle` or `inverse` for a block on a ground; empty for the plain note. */
		tone: { type: String, default: '' },
		/** Buttons under the text on a toned note: `{label, href}`. */
		buttons: { type: Array, default: () => [] },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} The ground, or '' for the plain note.
		 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-a-note-may-stand-on-a-ground-with-buttons
		 */
		blockTone() {
			return TONES.includes(this.tone) ? this.tone : ''
		},

		/**
		 * @return {Array<object>} The buttons with a label and a usable address.
		 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-a-note-may-stand-on-a-ground-with-buttons
		 */
		links() {
			return (Array.isArray(this.buttons) ? this.buttons : [])
				.map((button) => {
					const link = authoredLink(button?.href)
					const label = String(button?.label ?? '').trim()
					return link && label ? { ...link, label } : null
				})
				.filter(Boolean)
				.slice(0, MAX_BUTTONS)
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
	background: var(--nldesign-color-background-darker, var(--nldesign-color-primary-light, Canvas));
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
	border: 1px solid var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
	background: var(--utrecht-document-background-color, Canvas);
	color: var(--nldesign-color-action, var(--nldesign-color-primary, currentcolor));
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
