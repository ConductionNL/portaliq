/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The live counts' description for the editor (home-and-theme-landing-pages).
 * Totals of what the portal publishes, each linking into the search.
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlPortalCounts',
	group: 'content',
	label: 'What we publish, in numbers',
	nlds: 'Link List, Heading',
	synonyms: [
		'aantallen',
		'tellers',
		'cijfers',
		'publicaties',
		'statistiek',
		'home',
	],
	description: 'How much the site publishes, by kind.',
	sampleContent: {
		heading: 'Openbare informatie',
		by: 'category',
		display: 'card',
		limit: 4,
		sampleCounts: [
			{ value: 'besluiten', label: 'Besluiten', count: 128, href: '/zoeken' },
			{ value: 'rapporten', label: 'Rapporten', count: 46, href: '/zoeken' },
			{
				value: 'vergaderstukken',
				label: 'Vergaderstukken',
				count: 312,
				href: '/zoeken',
			},
			{
				value: 'convenanten',
				label: 'Convenanten',
				count: 9,
				href: '/zoeken',
			},
		],
	},
	fields: [
		{ name: 'heading', kind: 'string', label: 'Kop' },
		{ name: 'by', kind: 'string', label: 'Per wat: category, subject of year' },
		{
			name: 'searchRoute',
			kind: 'string',
			label: 'Zoekpagina (standaard /zoeken)',
		},
		{ name: 'display', kind: 'string', label: 'Weergave: plain of card' },
		{ name: 'intro', kind: 'text', label: 'Inleiding' },
		{ name: 'note', kind: 'text', label: 'Voetnoot' },
		{ name: 'linkLabel', kind: 'string', label: 'Link: tekst' },
		{ name: 'linkHref', kind: 'string', label: 'Link: adres' },
		{ name: 'limit', kind: 'number', label: 'Hoogstens (0 is alle)' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 3 },
	scope: 'public',
}
