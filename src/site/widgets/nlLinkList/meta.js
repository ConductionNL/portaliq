/*!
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
		{
			name: 'headingHidden',
			kind: 'boolean',
			label: 'Kop alleen voor schermlezers',
		},
		{ name: 'intro', kind: 'text', label: 'Regel onder de kop' },
		{
			name: 'headingLook',
			kind: 'string',
			label: 'Kop als heading (standaard) of eyebrow (een kleine regel in hoofdletters boven de lijst)',
		},
		{
			name: 'linkIcon',
			kind: 'string',
			label: 'Icoon voor elke link: folder, of leeg voor geen icoon',
		},
		{ name: 'note', kind: 'text', label: 'Regel onder de links, na een lijn' },
		{ name: 'items', kind: 'json', label: 'Regels zonder link, voor de links' },
		{
			name: 'links',
			kind: 'json',
			label: 'Links (tekst, adres, uitleg; labels: tekst per taal; current: true markeert deze pagina; count: {app, collection} of een lijst daarvan telt de eigen rijen)',
		},
		{
			name: 'display',
			kind: 'string',
			label: 'Weergave: plain, card, tinted, inverse, accent, grid (kaarten met zoeken) of side (zijmenu, de link met current: true is deze pagina)',
		},
		{
			name: 'groups',
			kind: 'json',
			label: 'Bij grid: groepen met een kop en links (heading, links)',
		},
		{
			name: 'columns',
			kind: 'number',
			label: 'Bij grid: kaarten per rij (2 tot 4)',
		},
		{
			name: 'searchLabel',
			kind: 'string',
			label: 'Bij grid: label van het zoekveld',
		},
		{
			name: 'searchPlaceholder',
			kind: 'string',
			label: 'Voorbeeld in het zoekveld',
		},
		{
			name: 'topics',
			kind: 'json',
			label: 'Bij grid: onderwerpknoppen (id, label); een link noemt de zijne in topics',
		},
		{
			name: 'topicsLabel',
			kind: 'string',
			label: 'Naam van de onderwerpknoppen',
		},
		{
			name: 'allLabel',
			kind: 'string',
			label: 'Tekst van de knop die alles toont',
		},
		{
			name: 'footer',
			kind: 'json',
			label: 'Onder de links: caption, text ({organisationName} is de organisatie) en link (label, href); captions, texts en labels per taal',
		},
	],
	defaultSize: { gridWidth: 4, gridHeight: 3 },
	scope: 'public',
}
