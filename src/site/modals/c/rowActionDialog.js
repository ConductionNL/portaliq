/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * What the sign and the decline dialogs share: the row they act on, the
 * translator, the answer in words, and forwarding the row action.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-document-must-be-signable-and-declinable-from-its-row-req-srp-029
 */

import { outcome } from '../../../shared/signing.js'
import { rowIdOf, translatorOr } from '../../components/c/forms.js'

export const rowActionDialog = {
	props: {
		/** The resolved row action (`sign` or `decline`). */
		action: { type: Object, required: true },
		/** The collection the row belongs to. */
		collection: { type: Object, required: true },
		/** The row. */
		row: { type: Object, required: true },
		/** The portal api (`forwardRowAction`). */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
	},

	computed: {
		translate() {
			return translatorOr(this.t)
		},

		rowId() {
			return rowIdOf(this.row)
		},

		done() {
			return this.message !== null && this.message.done === true
		},
	},

	methods: {
		/**
		 * Forward the row action with its payload and show the answer.
		 *
		 * @param {string} kind `sign` or `decline`.
		 * @param {object} payload What the action sends.
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-document-must-be-signable-and-declinable-from-its-row-req-srp-029
		 */
		async forward(kind, payload) {
			this.busy = true
			const result = await this.api.forwardRowAction(
				this.collection,
				this.rowId,
				this.action.id,
				payload,
			)
			const answer = outcome(kind, result, this.documentName)
			this.busy = false
			this.message = answer
			if (answer.done) {
				this.$emit('done')
			}
		},
	},
}
