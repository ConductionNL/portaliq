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
	<div class="pq-block-note" data-testid="mijn-block-note">
		<p v-if="note.title" class="pq-block-note__title">
			{{ note.title }}
		</p>
		<p class="pq-block-note__text">
			{{ note.text }}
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
import { siteHref } from './rows.js'

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
export default {
	name: 'BlockNote',

	props: {
		/** The note in the page language: `{title, text, label, route}`. */
		note: { type: Object, required: true },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} The link's address.
		 */
		href() {
			return siteHref(this.note.route)
		},
	},

	methods: {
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
	margin-block: calc(-1 * var(--utrecht-space-block-sm, 0.75rem)) var(--utrecht-space-block-lg, 1.5rem);
	padding-block-start: 0.625rem;
	border-block-start: 1px solid
		var(--thematiq-website-border-subtle, var(--nldesign-color-border-subtle, color-mix(in srgb, currentColor 12%, transparent)));
}

.pq-block-note p {
	margin: 0;
}

.pq-block-note__title {
	font-weight: 700;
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
</style>
