<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Terms and what they mean, as "In het kort" reads them (design D1 row 24),
	or side by side as board rijkshuisstijl/PtStart's contact block draws them
	(`display: columns`): the term bold, the description, a smaller note under
	it, and a link inside the description where it says `{link}`. As fact
	boxes (`display: facts`, board frankendesk/PtService) each row is a small
	tinted box, the term small and muted above the value, up to four a row.
-->
<template>
	<dl
		class="utrecht-data-list"
		:class="`nl-description-list--${safeDisplay}`"
		data-testid="nl-description-list">
		<div
			v-for="(item, index) in safeItems"
			:key="`${index}-${item.term}`"
			class="utrecht-data-list__item">
			<dt class="utrecht-data-list__item-key">{{ item.term }}</dt>
			<dd class="utrecht-data-list__item-value">
				{{ item.parts.before
				}}<a
					v-if="item.parts.link"
					class="utrecht-link nl-description-list__link"
					:href="item.parts.link.href"
					@click="open($event, item.parts.link)"
					>{{ item.parts.link.label }}</a
				>{{ item.parts.after }}
				<span
					v-if="item.note"
					class="nl-description-list__note"
					data-testid="nl-description-note"
					>{{ item.note }}</span
				>
			</dd>
		</div>
	</dl>
</template>

<script>
import { staysInSite } from '../../components/mijn/links.js'
import { descriptionDisplay, descriptionRows } from './rows.js'

import '@utrecht/data-list-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'

export default {
	name: 'NlDescriptionList',

	props: {
		/** The rows: `{term, description, note, link: {label, href}}`. */
		items: { type: Array, default: () => [] },
		/** `list` (stacked), `columns` (side by side) or `facts` (tinted boxes). */
		display: { type: String, default: 'list' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {Array<object>} The rows that have a term.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
		 */
		safeItems() {
			return descriptionRows(this.items)
		},

		/**
		 * @return {string} `list`, `columns` or `facts`.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
		 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-as-fact-boxes
		 */
		safeDisplay() {
			return descriptionDisplay(this.display)
		},
	},

	methods: {
		/**
		 * A plain click on a page of this site stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} link The link.
		 * @return {void}
		 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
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
/* Tokens only (tests/widget-tokens.spec.mjs). */
.nl-description-list--columns {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
	gap: 1.5rem;
	margin: 0;
}

.nl-description-list--columns .utrecht-data-list__item {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
	margin: 0;
	padding: 0;
	border: 0;
}

.nl-description-list--columns .utrecht-data-list__item-key {
	font-weight: 700;
}

.nl-description-list--columns .utrecht-data-list__item-value {
	margin: 0;
}

/* Fact boxes (board frankendesk/PtService): up to four a row, one box per
   row on a phone; the term small and muted, the value set heavier. */
.nl-description-list--facts {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr));
	gap: 0.75rem;
	margin: 0;
}

.nl-description-list--facts .utrecht-data-list__item {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
	margin: 0;
	padding: 0.875rem 1rem;
	border: 0;
	border-radius: var(--nldesign-website-tile-border-radius, 0);
	background: var(
		--nldesign-color-primary-light,
		var(--nldesign-color-background-darker, Canvas)
	);
}

.nl-description-list--facts .utrecht-data-list__item-key {
	font-size: 0.75rem;
	font-weight: 400;
	color: var(--nldesign-color-text-muted, inherit);
}

.nl-description-list--facts .utrecht-data-list__item-value {
	margin: 0;
	font-size: 0.9375rem;
	font-weight: 600;
}

/* The link stays in its sentence, where a bare `.utrecht-link` rule from the
   shared app sheet makes it a flex box on a line of its own. */
.utrecht-data-list__item-value .nl-description-list__link {
	display: inline;
}

.nl-description-list__note {
	display: block;
	margin-block-start: 0.375rem;
	font-size: 0.875em;
	color: var(--nldesign-color-text-muted, inherit);
}
</style>
