<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A heading, at the level the author chose (design D1 rows 41 to 48).

	The level is clamped to 1 to 6 rather than trusted: a page with an h0 or an
	h9 is markup no browser has an outline for, and a heading is the one element
	a screen-reader user navigates by.
-->
<template>
	<div v-if="eyebrowText" class="pq-heading">
		<p class="pq-heading__eyebrow" data-testid="nl-heading-eyebrow">
			{{ eyebrowText }}
		</p>
		<component :is="tag" :class="headingClass" data-testid="nl-heading">
			{{ shownText }}
		</component>
	</div>
	<component :is="tag" v-else :class="headingClass" data-testid="nl-heading">
		{{ shownText }}
	</component>
</template>

<script>
import ownStateMixin from '../ownStateMixin.js'
import { eyebrowLine } from './eyebrow.js'

import '@utrecht/heading-1-css/dist/index.css'
import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/heading-4-css/dist/index.css'
import '@utrecht/heading-5-css/dist/index.css'
import '@utrecht/heading-6-css/dist/index.css'

export default {
	name: 'NlHeading',

	mixins: [ownStateMixin],

	inject: {
		siteOrganisationName: { default: () => () => '' },
		sitePersonName: { default: () => () => '' },
	},

	props: {
		/** The text the visitor reads. */
		text: { type: String, default: '' },
		/** The heading level, 1 to 6. */
		level: { type: [Number, String], default: 2 },
		/**
		 * A short line above the heading (board conduction/PtTeam 'Account en
		 * team · {organisationName}'); `{organisationName}` is the signed-in
		 * organisation and `{personName}` the signed-in person (board PtAccount).
		 */
		eyebrow: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {string} The state when it says something, else the text.
		 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
		 */
		shownText() {
			return this.stateText || this.text
		},

		/**
		 * @return {string} The line above the heading, or ''.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 * @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1
		 */
		eyebrowText() {
			return eyebrowLine(this.eyebrow, {
				organisationName: this.siteOrganisationName(),
				personName: this.sitePersonName(),
			})
		},

		/**
		 * @return {number} The level, clamped into 1 to 6.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		safeLevel() {
			const level = Math.round(Number(this.level) || 2)
			return Math.min(Math.max(level, 1), 6)
		},

		/**
		 * @return {string} The element to render.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		tag() {
			return `h${this.safeLevel}`
		},

		/**
		 * @return {string} Utrecht's class for that level.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		headingClass() {
			return `utrecht-heading-${this.safeLevel}`
		},
	},
}
</script>
