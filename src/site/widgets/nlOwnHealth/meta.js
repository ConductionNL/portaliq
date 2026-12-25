/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment health block's description for the editor (client-environment-status task 4).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnHealth',
	group: 'mijn',
	label: 'Health of your environment',
	nlds: 'Data Badge',
	synonyms: ['gezondheid', 'status', 'controle', 'omgeving', 'health'],
	description:
		'One state per service of your own environment, the time of the last check and a one-line summary.',
	sampleContent: {
		label: 'Gezondheid van je omgeving',
		app: 'stackiq',
		collection: 'clientEnvironmentChecks',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'summaryOnly', kind: 'boolean', label: 'Alleen de samenvatting' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
