/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The sum per month of the visitor's own rows, such as the cost per month of
 * the invoices (client-support-contract REQ-CSP-007, board
 * commonground/PtInvoices "Kosten per maand"), described for the editor.
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnMonthTotals',
	group: 'mijn',
	label: 'A total per month of your own records',
	nlds: 'Table',
	synonyms: [
		'kosten per maand',
		'facturen',
		'grafiek',
		'per maand',
		'costs',
		'chart',
	],
	description:
		'The sum of an amount per month of one year, such as what your invoices cost, as a bar chart with the same figures in a table.',
	sampleContent: {
		label: 'Kosten per maand',
		app: 'shillinq',
		collection: 'salesInvoices',
		dateField: 'invoiceDate',
		valueField: 'amountExclVat',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{
			name: 'dateField',
			kind: 'string',
			label: 'Veld met de datum (bepaalt de maand)',
		},
		{
			name: 'valueField',
			kind: 'string',
			label: 'Veld met het bedrag dat opgeteld wordt',
		},
		{
			name: 'year',
			kind: 'string',
			label: 'Jaar (leeg: het laatste jaar met gegevens)',
		},
		{ name: 'currency', kind: 'string', label: 'Valuta (EUR)' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
