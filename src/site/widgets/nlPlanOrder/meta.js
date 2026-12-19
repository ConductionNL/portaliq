/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The order page's description for the editor (client-plan-order task 3).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlPlanOrder',
	group: 'mijn',
	label: 'Order on the current package',
	nlds: 'Form Field, Description List, Button',
	synonyms: [
		'bestellen',
		'uitbreiden',
		'pakket wijzigen',
		'order',
		'licenties',
		'opslag',
	],
	description:
		'Starting from the current contract, pick a package, users and options, see the sum now and after, the start and the first invoice, and place the order as a ticket.',
	sampleContent: {
		app: 'pipelinq',
		collection: 'clientContracts',
		source: { app: 'shillinq', kind: 'plans' },
		ticket: { app: 'pipelinq', action: 'createRequest', category: 'Sales' },
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App van het contract: pipelinq' },
		{
			name: 'collection',
			kind: 'string',
			label: 'Collectie van het contract: clientContracts',
		},
		{
			name: 'source',
			kind: 'json',
			label: 'Pakketcatalogus: {"app": "shillinq", "kind": "plans"}',
		},
		{
			name: 'ticket',
			kind: 'json',
			label: 'Ticket: {"app": "pipelinq", "action": "createRequest", "category": "Sales"}',
		},
		{
			name: 'organisationField',
			kind: 'string',
			label: 'Veld van het contract met de organisatie',
		},
	],
	defaultSize: { gridWidth: 12, gridHeight: 6 },
	scope: 'signedIn',
}
