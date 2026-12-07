/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The link columns' description for the editor (site-matches-the-zuiddrecht-boards).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlLinkColumns',
	group: 'nav',
	label: 'Kolommen met links',
	nlds: 'Link List, Heading',
	synonyms: ['kolommen', 'bestuur', 'organisatie', 'band', 'linkgroepen'],
	description: 'Links of korte teksten in kolommen naast elkaar.',
	sampleContent: {
		heading: 'Zo werkt het',
		columns: [
			{
				title: 'Aanvragen',
				text: 'Vul het formulier in.',
			},
			{
				title: 'Volgen',
				text: 'Zie de stand van je aanvraag.',
			},
			{
				title: 'Besluit',
				text: 'Je krijgt bericht.',
			},
		],
	},
	fields: [
		{ name: 'heading', kind: 'string', label: 'Kop boven de kolommen' },
		{
			name: 'columns',
			kind: 'json',
			label: 'Kolommen (title, text, items, links, more)',
		},
		{ name: 'tone', kind: 'string', label: 'Ondergrond: surface of plain' },
		{ name: 'look', kind: 'string', label: 'Weergave: links of ruled' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 4 },
	scope: 'public',
}
