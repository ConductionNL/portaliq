/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The location map widget's description for the editor: the places of an
 * organisation as a numbered list beside a sketch map (board LocationsMap).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlLocationMap',
	group: 'content',
	label: 'Locaties op een kaart',
	nlds: 'Heading, Link List',
	synonyms: [
		'kaart',
		'locaties',
		'adressen',
		'vestigingen',
		'gebouwen',
		'openingstijden',
		'route',
	],
	description: 'Plekken op een kaart, met een lijst ernaast.',
	sampleContent: {
		heading: 'Locaties',
		allLabel: 'Alle locaties',
		locations: [
			{
				name: 'Stadskantoor',
				address: 'Markt 1',
				category: 'Balie',
				lat: 52.09,
				lon: 5.12,
			},
		],
	},
	fields: [
		{
			name: 'heading',
			kind: 'string',
			label: 'Kop boven de lijst, {count} wordt het aantal',
		},
		{ name: 'intro', kind: 'text', label: 'Regel boven de kaart' },
		{
			name: 'locations',
			kind: 'json',
			label: 'Locaties (naam, adres, openingstijden, uren per dag als {"ma": "8.30-17.00"}, soort, breedtegraad, lengtegraad, links)',
		},
		{ name: 'allLabel', kind: 'string', label: 'Naam van het filter op alles' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 6 },
	scope: 'public',
}
