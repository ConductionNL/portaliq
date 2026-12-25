/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment availability block's description for the editor (client-environment-status task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnAvailability',
	group: 'mijn',
	label: 'Availability of your environment',
	nlds: 'Data Badge',
	synonyms: ['beschikbaarheid', 'uptime', 'storingen', 'omgeving', 'availability'],
	description:
		'The availability of your own environment over a period, one mark per day and each incident.',
	sampleContent: {
		label: 'Beschikbaarheid, laatste 30 dagen',
		app: 'stackiq',
		collection: 'clientEnvironmentAvailability',
		days: 30,
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'days', kind: 'number', label: 'Aantal dagen' },
		{ name: 'summaryOnly', kind: 'boolean', label: 'Alleen het percentage' },
	],
	defaultSize: { gridWidth: 8, gridHeight: 4 },
	scope: 'signedIn',
}
