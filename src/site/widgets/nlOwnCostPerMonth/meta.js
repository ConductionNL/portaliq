/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The cost-per-month block's description for the editor (client-support-contract task 7, REQ-CSP-007).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnCostPerMonth',
	group: 'mijn',
	label: 'Cost per month of your invoices',
	nlds: 'Table',
	synonyms: ['kosten', 'facturen', 'per maand', 'cost', 'invoices', 'monthly'],
	description:
		'The yearly total and the cost per month of your own invoices, as bars with a table alternative.',
	sampleContent: {
		label: 'Kosten per maand',
		app: 'shillinq',
		collection: 'salesInvoices',
		dateField: 'invoiceDate',
		amountField: 'netAmount',
		currency: 'EUR',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'dateField', kind: 'string', label: 'Veld met de factuurdatum' },
		{
			name: 'amountField',
			kind: 'string',
			label: 'Veld met het bedrag (zonder btw)',
		},
		{ name: 'currency', kind: 'string', label: 'Valuta (EUR)' },
	],
	defaultSize: { gridWidth: 9, gridHeight: 5 },
	scope: 'signedIn',
}
