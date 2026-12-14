/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The overview tiles' description for the editor (client-environment-status task 8).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnTiles',
	group: 'mijn',
	label: 'Overview tiles',
	nlds: 'Card as Link, Data Badge',
	synonyms: [
		'tegels',
		'overzicht',
		'kerncijfers',
		'omgeving',
		'tickets',
		'facturen',
		'tiles',
	],
	description:
		'A row of tiles, each with a state, a number, a short note and a link, each number read from the app that owns it.',
	sampleContent: {
		label: 'Overzicht',
		tiles: [
			{
				label: 'Omgeving',
				app: 'stackiq',
				collection: 'clientEnvironments',
				note: 'Draait',
				href: '/omgeving',
			},
			{
				label: 'Tickets',
				app: 'pipelinq',
				collection: 'clientRequests',
				note: 'Open tickets',
				href: '/tickets',
			},
		],
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{
			name: 'tiles',
			kind: 'json',
			label: 'Tegels: label, app, collection, value, where, stateField, state, note, href',
		},
	],
	defaultSize: { gridWidth: 12, gridHeight: 2 },
	scope: 'signedIn',
}
