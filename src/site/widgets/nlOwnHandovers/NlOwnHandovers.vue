<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The open credential handovers of the visitor, in the access-details card
	of the environment page (environment-handover-list, portaliq#5293): a
	heading with "{n} staan klaar" beside it, and one line per open handover
	with its label, who sent it and its expiry or state. The rows are the
	visitor's own keepiq `credentialHandovers`, and keepiq's list carries no
	secret value. Without open handovers it draws only its heading, so the card
	shows its heading, text and link as before. Signed out it shows a sign-in prompt
	and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-handovers" data-testid="nl-own-handovers">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else>
			<div v-if="label || count > 0" class="pq-handovers__head">
				<component
					:is="`h${level}`"
					v-if="label"
					class="pq-handovers__title"
					:class="`utrecht-heading-${level}`">
					{{ tr(label) }}
				</component>
				<span
					v-if="count > 0"
					class="pq-handovers__count"
					data-testid="nl-own-handovers-count"
					>{{ countText }}</span
				>
			</div>
			<ul v-if="lines.length > 0" class="pq-handovers">
				<li
					v-for="line in lines"
					:key="line.key"
					class="pq-handovers__row"
					data-testid="nl-own-handovers-row">
					<strong>{{ line.label }}</strong>
					<span class="pq-handovers__detail">{{ line.detail }}</span>
				</li>
			</ul>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { dateLocale } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { handoverLines, openHandovers, readyCount } from './handovers.js'

import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'

/**
 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
 */
export default {
	name: 'NlOwnHandovers',

	components: { SignInPrompt },

	mixins: [ownRows],

	props: {
		/** The level of the heading, 2 or 3: 3 inside a side-column card, as the card's own title would be. */
		headingLevel: { type: [Number, String], default: 2 },
	},

	computed: {
		/**
		 * @return {number} The heading level, kept at 2 or 3.
		 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
		 */
		level() {
			const level = Number(this.headingLevel)
			return Number.isInteger(level) ? Math.min(3, Math.max(2, level)) : 2
		},

		/**
		 * @return {Array<object>} The visitor's open handovers.
		 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
		 */
		open() {
			return openHandovers(this.rows)
		},

		/**
		 * @return {number} How many are ready to view.
		 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
		 */
		count() {
			return readyCount(this.open)
		},

		/**
		 * @return {string} "2 staan klaar", in the page language.
		 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
		 */
		countText() {
			const key = this.count === 1 ? '{count} is ready' : '{count} are ready'
			return this.tr(key, { count: String(this.count) })
		},

		/**
		 * @return {Array<object>} The lines of the card.
		 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
		 */
		lines() {
			const format = new Intl.DateTimeFormat(
				dateLocale(this.mijn?.locale || this.locale),
				{
					day: 'numeric',
					month: 'long',
				},
			)
			return handoverLines(this.open, {
				limit: this.rowLimit,
				tr: this.tr,
				dateText: (value) => {
					const date = new Date(value)
					return Number.isNaN(date.getTime()) ? '' : format.format(date)
				},
			})
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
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
.pq-handovers__head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 0.75rem;
}

/* As a side card's own title, the heading takes the size the other side
   notes' titles take (BlockNote's aside title, boards conduction/PtEnvironment
   16/19.2), not the page heading-3 size. Unset, it reads the utrecht class. */
.pq-handovers__title.utrecht-heading-3 {
	font-size: var(
		--nldesign-website-note-aside-title-font-size,
		var(--utrecht-heading-3-font-size, revert)
	);
	line-height: var(
		--nldesign-website-note-aside-title-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

.pq-handovers__count {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-handovers {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-handovers__row {
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-handovers__detail {
	margin-inline-start: 0.25rem;
}
</style>
