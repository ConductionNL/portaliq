/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The prepaid-hours block's description for the editor (board
 * conduction/PtStripCards, client-documents-overview REQ-CDO-010).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnPrepaidHours',
	group: 'mijn',
	label: 'Your prepaid hours',
	nlds: 'Data Badge',
	synonyms: [
		'strippenkaart',
		'strippenkaarten',
		'strip card',
		'prepaid',
		'uren',
		'hours',
		'tegoed',
	],
	description:
		'Each prepaid hour bundle of your organisation as a card: hours left of the hours bought, a bar of what is used and the term.',
	sampleContent: {
		label: 'Strippenkaarten',
		app: 'shillinq',
		collection: 'myStripCards',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'limit', kind: 'number', label: 'Aantal' },
		{
			name: 'empty',
			kind: 'string',
			label: 'Zin als er nog geen strippenkaart is',
		},
		{
			name: 'fields',
			kind: 'json',
			label: 'Veldnamen (numberField, titleField, boughtField, leftField, startField, endField)',
		},
	],
	defaultSize: { gridWidth: 9, gridHeight: 4 },
	scope: 'signedIn',
}
