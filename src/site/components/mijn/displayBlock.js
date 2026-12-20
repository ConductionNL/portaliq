// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What every display of a collection block on a Mijn page takes (dated rows,
// grade bars, mark chips): the rows, the block with its display keys, the
// collection for its value labels, the heading and its level, the loading
// state, and the site translator with the page language. Plain JavaScript, so
// the node tests mount the displays as they are.

import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 */
export const displayBlock = {
	props: {
		/** The rows, already windowed and sorted by the page. */
		rows: { type: Array, required: true },
		/** The block, with its display keys. */
		block: { type: Object, required: true },
		/** The collection, for its value labels. */
		collection: { type: Object, default: null },
		/** The heading. */
		label: { type: String, default: '' },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** Whether the rows are still loading. */
		loading: { type: Boolean, default: false },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The site's words first, then the Mijn ones.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},
	},
}
