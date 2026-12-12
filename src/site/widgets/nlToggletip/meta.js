/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Uitleg bij een woord widget's description for the editor (design D1 row 98).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlToggletip',
	group: 'content',
	label: 'Explanation of a word',
	nlds: 'Toggletip',
	synonyms: ['uitleg', 'toelichting', 'wat betekent dit', 'vraagteken', 'begrip'],
	description: 'A word with an explanation that opens when you click it.',
	sampleContent: {
		term: 'Leges',
		explanation: 'Het bedrag dat je betaalt voor een aanvraag.',
	},
	fields: [
		{ name: 'term', required: true, kind: 'string', label: 'Het woord' },
		{ name: 'explanation', kind: 'text', label: 'De uitleg' },
	],
	defaultSize: { gridWidth: 4, gridHeight: 1 },
	scope: 'public',
}
