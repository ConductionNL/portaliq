/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own month-bars block's description for the editor (own-month-bars).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnMonthBars',
	group: 'mijn',
	label: 'Sum per month of your own records',
	nlds: 'Table',
	synonyms: [
		'verbruik',
		'kosten',
		'per maand',
		'grafiek',
		'usage',
		'costs',
		'chart',
	],
	description:
		'The sum of one field of your own records per month of one year, as bars with the amount under each bar.',
	sampleContent: {
		label: 'Verbruik en kosten per maand',
		app: 'shillinq',
		collection: 'salesInvoices',
		dateField: 'invoiceDate',
		sumField: 'netAmount',
		caption: '',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'dateField', kind: 'string', label: 'Veld met de datum' },
		{ name: 'sumField', kind: 'string', label: 'Veld met het bedrag' },
		{ name: 'caption', kind: 'string', label: 'Regel onder de kop' },
		{
			name: 'captions',
			kind: 'json',
			label: 'Regel onder de kop per taal (en)',
		},
	],
	defaultSize: { gridWidth: 8, gridHeight: 3 },
	scope: 'signedIn',
}
