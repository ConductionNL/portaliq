// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A text widget said from the signed-in visitor's own rows (board
// conduction/PtInvoices: "Eén factuur open, betaal voor 5 januari", "Je
// betaaltermijn is 30 dagen"). The placement carries `state`, one clause in
// the shape of a status-line clause; the grid hands the shell's data only to
// such a placement. While signed out, unread, failed or matching no rule, the
// widget shows its authored text.
//
// @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows

import { headingStateIn, headingStateOf } from '../components/mijn/statusLine.js'
import { ownCollection, ownRows, ownShell } from './ownData.js'

/**
 * A said state as the opening of a sentence: first letter capitalised, and
 * Dutch "één" written "Eén", not "Één".
 *
 * @param {string} said The state's words.
 * @return {string} The opened words, '' for none.
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
 */
export function openedState(said) {
	if (typeof said !== 'string' || said === '') {
		return ''
	}
	const opened = said.replace(/^één(?=\s|$)/u, 'eén')
	return opened.charAt(0).toLocaleUpperCase() + opened.slice(1)
}

/**
 * @param {{app: string, collection: string}} source The state's source.
 * @param {unknown} rows What the read answered.
 * @return {object|null} The rows keyed `app:collection`, null when the read gave no list.
 */
function stateRowsOf(source, rows) {
	return Array.isArray(rows)
		? { [`${source.app}:${source.collection}`]: rows }
		: null
}

export default {
	props: {
		/**
		 * Text said from the signed-in visitor's own rows, in the shape of a
		 * status-line clause (source, inMonth, earliest, when). `{count}` is the
		 * clause's number, `{earliest}` the earliest date of the `earliest`
		 * field. While the rows are unknown, signed out or no rule holds, the
		 * authored text shows.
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
		 * @return {string} The state's words as a sentence opening, '' when it says nothing.
		 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
		 */
		stateText() {
			if (!this.stateRows) {
				return ''
			}
			return openedState(
				headingStateOf(this.stateClause, {
					rowsBySource: this.stateRows,
					locale: this.mijn?.locale || 'nl',
				}),
			)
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
			const declared = this.declaredStateCollection()
			if (!declared) {
				this.stateRows = null
				return
			}
			try {
				this.stateRows = stateRowsOf(
					this.stateClause.source,
					await ownRows(this.mijn, declared),
				)
			} catch {
				this.stateRows = null
			}
		},

		/**
		 * The collection the state reads, when signed in and the visitor's
		 * contributions declare it; else null.
		 *
		 * @return {object|null} The declared collection.
		 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
		 */
		declaredStateCollection() {
			const clause = this.stateClause
			if (!clause || ownShell(this.mijn) === null) {
				return null
			}
			return ownCollection(
				this.mijn,
				clause.source.app,
				clause.source.collection,
			)
		},
	},
}
