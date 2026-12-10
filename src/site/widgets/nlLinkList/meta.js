/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Lijst met links widget's description for the editor (design D1 row 54).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlLinkList',
	group: 'nav',
	label: 'List of links',
	nlds: 'Link List',
	synonyms: ['links', 'verwijzingen', 'menu', 'handige links', 'doorverwijzingen'],
	description: 'A row of links one below the other, with a heading.',
	sampleContent: {
		heading: 'Meer over afval',
		links: [
			{
				label: 'Ophaaldagen',
				href: '/afval',
			},
			{
				label: 'Grofvuil aanmelden',
				href: '/grofvuil',
			},
		],
	},
	fields: [
		{ name: 'heading', kind: 'string', label: 'Kop boven de lijst' },
		{ name: 'intro', kind: 'text', label: 'Regel onder de kop' },
		{ name: 'items', kind: 'json', label: 'Regels zonder link, voor de links' },
		{ name: 'links', kind: 'json', label: 'Links (tekst, adres, uitleg)' },
		{
			name: 'display',
			kind: 'string',
			label: 'Weergave: plain, card, tinted, inverse of accent',
		},
	],
	defaultSize: { gridWidth: 4, gridHeight: 3 },
	scope: 'public',
}
