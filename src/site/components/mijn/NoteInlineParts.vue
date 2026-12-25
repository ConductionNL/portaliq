<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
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
</template>

<script>
import { takePlainClick } from '../../lib/plainClick.js'
import { siteHref } from './siteHref.js'

/**
 * One line of a note in pieces: a link that stays in the site, a button
 * that opens a call to action the page offers, or plain words.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
 */
export default {
	name: 'NoteInlineParts',

	props: {
		/** The pieces: `{text, route?, action?}`. */
		parts: { type: Array, required: true },
		/** The calls to action the page can open now. */
		actions: { type: Array, default: () => [] },
	},

	emits: ['navigate', 'action'],

	methods: {
		/**
		 * The href of a site route.
		 *
		 * @param {string} route The route.
		 * @return {string}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * Whether the page can open this call to action now.
		 *
		 * @param {string} action The action.
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
		 */
		offers(action) {
			return this.actions.includes(action)
		},

		/**
		 * A plain click on a link stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The route.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
		 */
		goTo(event, route) {
			if (takePlainClick(event)) {
				this.$emit('navigate', route)
			}
		},
	},
}
</script>

<style scoped>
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
</style>
