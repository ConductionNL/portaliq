/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Kanttekening widget's description for the editor (design D1 row 60).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlNote',
	group: 'feedback',
	label: 'Side note',
	nlds: 'Note',
	synonyms: ['opmerking', 'kanttekening', 'tip', 'ter info', 'notitie'],
	description: 'A note beside the main text.',
	sampleContent: {
		tone: 'subtle',
		heading: 'Goed om te weten',
		text: 'Je kunt je aanvraag tot het besluit intrekken.',
	},
	fields: [
		{ name: 'heading', kind: 'string', label: 'Kop' },
		{ name: 'text', kind: 'text', label: 'Tekst' },
		{
			name: 'tone',
			kind: 'string',
			label: 'Ondergrond: geen, subtle, inverse, card of tint',
		},
		{ name: 'buttons', kind: 'json', label: 'Knoppen (label, href)' },
		{ name: 'items', kind: 'json', label: 'Regels (tekst, of label en href)' },
		{ name: 'ordered', kind: 'boolean', label: 'Genummerd' },
		{
			name: 'headingLevel',
			kind: 'number',
			label: 'Kopniveau: 1 als de notitie de paginakop draagt, anders 2',
		},
		{ name: 'badge', kind: 'string', label: 'Badge onder de notitie' },
		{ name: 'logo', kind: 'boolean', label: 'Logo boven de kop' },
		{
			name: 'itemMark',
			kind: 'string',
			label: 'Teken voor de regels: leeg (bolletje) of emblem',
		},
		{
			name: 'display',
			kind: 'string',
			label: 'Weergave: leeg, of action (knop met de tekst ernaast)',
		},
		{
			name: 'textSignedIn',
			kind: 'text',
			label: 'Tekst als iemand is ingelogd ({name} is de naam)',
		},
		{
			name: 'buttonsSignedIn',
			kind: 'json',
			label: 'Knoppen als iemand is ingelogd (label, href)',
		},
	],
	defaultSize: { gridWidth: 6, gridHeight: 2 },
	scope: 'public',
}
