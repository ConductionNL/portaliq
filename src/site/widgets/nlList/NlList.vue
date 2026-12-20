<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A bulleted or numbered list (design D1 rows 99 and 63), or numbered steps
	with a title and a line each (site-school-blocks, `display: steps`).

	The steps are still an `ol`: the number a sighted visitor sees large is
	the list's own number to a screen reader, so nothing is said twice.
-->
<template>
	<ol
		v-if="steps"
		class="utrecht-ordered-list nl-list-steps"
		data-testid="nl-list">
		<li
			v-for="(item, index) in safeItems"
			:key="`${index}-${item.title}`"
			class="utrecht-ordered-list__item nl-list-steps__item">
			<span class="nl-list-steps__number" aria-hidden="true">{{
				index + 1
			}}</span>
			<span class="nl-list-steps__text">
				<strong class="nl-list-steps__title">{{ item.title }}</strong>
				<span v-if="item.text" class="nl-list-steps__line">{{
					item.text
				}}</span>
			</span>
		</li>
	</ol>
	<!-- COMPACT NUMBERED STEPS (board Contentpagina of Esdoornveen,
	     site-callouts-steps-and-tables-follow-the-boards): the number in a
	     filled circle in the primary colour, only the lead phrase bold. -->
	<ol
		v-else-if="numbered"
		class="utrecht-ordered-list nl-list-numbered"
		data-testid="nl-list">
		<li
			v-for="(item, index) in safeItems"
			:key="`${index}-${item.title}`"
			class="utrecht-ordered-list__item nl-list-numbered__item">
			<span class="nl-list-numbered__number" aria-hidden="true">{{
				index + 1
			}}</span>
			<span
				><strong>{{ leadOf(item).lead }}</strong
				>{{ restOf(item) }}</span
			>
		</li>
	</ol>
	<!-- LINES WITH A CHECK (board kvk/PtStart): a tick in the primary colour
	     before each line, no bullet, as a start page lists what waits. -->
	<ul
		v-else-if="checks"
		class="utrecht-unordered-list nl-list-checks"
		data-testid="nl-list">
		<li
			v-for="(item, index) in safeItems"
			:key="`${index}-${item.title}`"
			class="utrecht-unordered-list__item nl-list-checks__item">
			<PathGlyph
				class="nl-list-checks__mark"
				d="M21,7L9,19L3.5,13.5L4.91,12.09L9,16.17L19.59,5.59L21,7Z" />
			<span v-if="item.text"
				><strong>{{ item.title }}</strong> {{ item.text }}</span
			>
			<span v-else>{{ item.title }}</span>
		</li>
	</ul>
	<component
		:is="ordered ? 'ol' : 'ul'"
		v-else
		:class="ordered ? 'utrecht-ordered-list' : 'utrecht-unordered-list'"
		data-testid="nl-list">
		<li
			v-for="(item, index) in safeItems"
			:key="`${index}-${item.title}`"
			:class="
				ordered
					? 'utrecht-ordered-list__item'
					: 'utrecht-unordered-list__item'
			">
			<template v-if="item.text">
				<strong>{{ item.title }}</strong> {{ item.text }}
			</template>
			<template v-else>
				{{ item.title }}
			</template>
		</li>
	</component>
</template>

<script>
import PathGlyph from '../../components/PathGlyph.vue'
import { listLines, stepLead } from './lines.js'

import '@utrecht/unordered-list-css/dist/index.css'
import '@utrecht/ordered-list-css/dist/index.css'

export default {
	name: 'NlList',

	components: { PathGlyph },

	props: {
		/** The lines: strings, or `{title, text}`. */
		items: { type: Array, default: () => [] },
		/** Numbered instead of bulleted. */
		ordered: { type: Boolean, default: false },
		/** `list`, `steps` for large numbers with a title and a line, or `numbered` for compact steps in circles. */
		display: { type: String, default: 'list' },
	},

	computed: {
		/**
		 * @return {Array<{title: string, text: string}>} The lines that have text.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		safeItems() {
			return listLines(this.items)
		},

		/**
		 * @return {boolean} Whether the lines are drawn as steps.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-list-may-show-numbered-steps-with-a-title-and-a-line
		 */
		steps() {
			return this.display === 'steps'
		},

		/**
		 * @return {boolean} Whether the lines are drawn as compact numbered steps.
		 * @spec openspec/changes/archive/2026-11-29-site-callouts-steps-and-tables-follow-the-boards/specs/site-look/spec.md#requirement-numbered-steps-may-be-compact-with-the-lead-in-bold
		 */
		numbered() {
			return this.display === 'numbered'
		},

		/**
		 * @return {boolean} Whether each line carries a tick instead of a bullet.
		 * @spec openspec/changes/archive/2026-12-05-portal-start-page-blocks/specs/portaliq-cms/spec.md#requirement-a-list-may-mark-each-line-with-a-tick
		 */
		checks() {
			return this.display === 'checks'
		},
	},

	methods: {
		/**
		 * @param {{title: string, text: string}} item A line.
		 * @return {{lead: string, rest: string}} Its bold lead and the rest.
		 * @spec openspec/changes/archive/2026-11-29-site-callouts-steps-and-tables-follow-the-boards/specs/site-look/spec.md#requirement-numbered-steps-may-be-compact-with-the-lead-in-bold
		 */
		leadOf(item) {
			return stepLead(item)
		},

		/**
		 * @param {{title: string, text: string}} item A line.
		 * @return {string} The words after the bold lead, with the space before them.
		 * @spec openspec/changes/archive/2026-11-29-site-callouts-steps-and-tables-follow-the-boards/specs/site-look/spec.md#requirement-numbered-steps-may-be-compact-with-the-lead-in-bold
		 */
		restOf(item) {
			const rest = stepLead(item).rest
			return rest ? ` ${rest}` : ''
		},
	},
}
</script>

<style scoped>
.nl-list-steps {
	margin: 0;
	padding: 0;
	list-style: none;
	border-block-start: 1px solid
		var(--nldesign-color-border, var(--utrecht-color-grey-90, currentcolor));
}

.nl-list-steps__item {
	display: flex;
	gap: 1.5rem;
	margin: 0;
	padding-block: 1.375rem;
	border-block-end: 1px solid
		var(--nldesign-color-border, var(--utrecht-color-grey-90, currentcolor));
}

.nl-list-steps__number {
	flex: 0 0 2.5rem;
	color: var(--nldesign-color-primary, var(--utrecht-link-color, currentcolor));
	font-family: var(--nldesign-component-heading-font-family, inherit);
	font-size: 2.25rem;
	font-weight: 700;
	line-height: 1;
}

.nl-list-steps__text {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
}

.nl-list-steps__title {
	font-size: 1.25rem;
}

.nl-list-steps__line {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.nl-list-numbered {
	display: grid;
	gap: 0.875rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-list-numbered__item {
	display: flex;
	gap: 0.875rem;
	align-items: flex-start;
	margin: 0;
}

.nl-list-numbered__number {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: 1.75rem;
	block-size: 1.75rem;
	border-radius: 50%;
	background-color: var(--nldesign-color-primary, CanvasText);
	color: var(--nldesign-color-primary-text, Canvas);
	font-size: 0.875rem;
	font-weight: 700;
	line-height: 1;
}

.nl-list-checks {
	display: grid;
	gap: 10px;
	margin: 0;
	padding: 0;
	list-style: none;
	font-size: var(--utrecht-paragraph-font-size, 1rem);
	line-height: 24px;
}

.nl-list-checks__item {
	display: flex;
	gap: 10px;
	align-items: flex-start;
	margin: 0;
	padding: 0;
}

.nl-list-checks__item::before,
.nl-list-checks__item::marker {
	content: none;
}

.nl-list-checks__mark {
	flex: none;
	inline-size: 20px;
	block-size: 20px;
	margin-block-start: 2px;
	fill: var(--nldesign-color-primary, currentcolor);
}
</style>
