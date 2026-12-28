/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Tekst widget's description for the editor (design D1 row 69).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlParagraph',
	group: 'content',
	label: 'Paragraph',
	nlds: 'Paragraph',
	synonyms: ['tekst', 'alinea', 'paragraaf', 'uitleg', 'broodtekst'],
	description: 'A paragraph of running text.',
	sampleContent: {
		text: 'Gooi glas in de glasbak en papier in de blauwe container.',
	},
	fields: [
		{ name: 'text', kind: 'text', label: 'Tekst' },
		{ name: 'lead', kind: 'boolean', label: 'Groter, als inleiding' },
		{
			name: 'state',
			kind: 'json',
			label: 'Tekst uit je eigen gegevens (source, inMonth, earliest, when)',
		},
	],
	defaultSize: { gridWidth: 6, gridHeight: 2 },
	scope: 'public',
}
