/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Kop widget's description for the editor (design D1 row 41, 48).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlHeading',
	group: 'content',
	label: 'Heading',
	nlds: 'Heading',
	synonyms: ['titel', 'kop', 'heading', 'hoofdstuk', 'tussenkop'],
	description: 'A heading above part of the page.',
	sampleContent: {
		text: 'Afval scheiden',
		level: 2,
	},
	fields: [
		{ name: 'text', required: true, kind: 'string', label: 'Tekst' },
		{ name: 'level', kind: 'number', label: 'Niveau 1 tot 6' },
		{ name: 'eyebrow', kind: 'string', label: 'Regel boven de kop' },
		{
			name: 'state',
			kind: 'json',
			label: 'Kop uit je eigen gegevens (source, inMonth, earliest, when)',
		},
	],
	defaultSize: { gridWidth: 12, gridHeight: 1 },
	scope: 'public',
}
