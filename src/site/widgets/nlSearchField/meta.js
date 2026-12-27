/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The search field widget's description for the editor.
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlSearchField',
	group: 'forms',
	label: 'Search field',
	nlds: 'Text Input',
	synonyms: ['zoeken', 'zoekveld', 'zoek', 'filter'],
	description: 'A search field that narrows a list elsewhere on the page.',
	sampleContent: {
		placeholder: 'Zoek op naam of factuurnummer',
	},
	fields: [
		{ name: 'placeholder', kind: 'text', label: 'Voorbeeldtekst in het veld' },
		{
			name: 'label',
			kind: 'text',
			label: 'Naam van het veld voor schermlezers',
		},
		{
			name: 'target',
			kind: 'text',
			label: 'Id van de lijst die het veld doorzoekt',
		},
	],
	defaultSize: { gridWidth: 4, gridHeight: 1 },
	scope: 'public',
}
