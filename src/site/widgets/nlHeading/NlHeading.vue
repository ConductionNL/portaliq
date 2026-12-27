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
import { headingStateIn, headingStateOf } from '../../components/mijn/statusLine.js'
import { ownCollection, ownRows, ownShell } from '../ownData.js'
import { eyebrowLine } from './eyebrow.js'

import '@utrecht/heading-1-css/dist/index.css'
import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/heading-4-css/dist/index.css'
import '@utrecht/heading-5-css/dist/index.css'
import '@utrecht/heading-6-css/dist/index.css'

export default {
	name: 'NlHeading',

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
		/**
		 * A heading said from the signed-in visitor's own rows, in the shape of
		 * a status-line clause (source, inMonth, earliest, when; board
		 * conduction/PtInvoices 'Eén factuur open, betaal voor 5 januari').
		 * `{count}` is the number of rows, `{earliest}` the earliest date of the
		 * `earliest` field. While the rows are unknown, signed out or no rule
		 * holds, the heading reads `text`.
		 */
		state: { type: Object, default: null },
		/** The shell's signed-in data; handed down by the grid, never authored. */
		mijn: { type: Object, default: null },
	},

	data() {
		return {
			/** The state's rows per `app:collection`, null while unknown. */
			stateRows: null,
		}
	},

	computed: {
		/**
		 * @return {object|null} The authored state clause, or null.
		 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
		 */
		stateClause() {
			return headingStateIn(this.state, this.mijn?.locale || 'nl')
		},

		/**
		 * @return {string} The state when it says something, else the text.
		 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
		 */
		shownText() {
			const said = this.stateRows
				? headingStateOf(this.stateClause, {
						rowsBySource: this.stateRows,
						locale: this.mijn?.locale || 'nl',
					})
				: ''
			if (said === '') {
				return this.text
			}
			// Dutch opens a sentence with "Eén", not "Één".
			const opened = said.replace(/^één(?=\s|$)/u, 'eén')
			return opened.charAt(0).toLocaleUpperCase() + opened.slice(1)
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

	watch: {
		mijn() {
			this.readState()
		},
	},

	mounted() {
		this.readState()
	},

	methods: {
		/**
		 * Read the state's collection when signed in and the visitor's
		 * contributions declare it; anything else leaves the text standing.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
		 */
		async readState() {
			const clause = this.stateClause
			if (!clause || ownShell(this.mijn) === null) {
				this.stateRows = null
				return
			}
			const { app, collection } = clause.source
			const declared = ownCollection(this.mijn, app, collection)
			if (!declared) {
				this.stateRows = null
				return
			}
			try {
				const rows = await ownRows(this.mijn, declared)
				this.stateRows = Array.isArray(rows)
					? { [`${app}:${collection}`]: rows }
					: null
			} catch {
				this.stateRows = null
			}
		},
	},
}
</script>
