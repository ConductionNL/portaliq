/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The package calculator's description for the editor (client-plan-order task 1).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlPlanCalculator',
	group: 'content',
	label: 'Package calculator',
	nlds: 'Form Field, Data Badge',
	synonyms: [
		'prijs',
		'calculator',
		'pakket',
		'prijsberekening',
		'offerte',
		'plans',
	],
	description:
		'Pick a package, a number of users and options, and see the lines, the monthly sum without VAT and the price per user, from the package catalogue.',
	sampleContent: {
		source: { app: 'shillinq', kind: 'plans' },
		locale: 'nl',
	},
	fields: [
		{
			name: 'source',
			kind: 'json',
			label: 'Uit welke app: {"app": "shillinq", "kind": "plans"}',
		},
		{ name: 'locale', kind: 'string', label: 'Taal: nl of en' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 5 },
	scope: 'public',
}
