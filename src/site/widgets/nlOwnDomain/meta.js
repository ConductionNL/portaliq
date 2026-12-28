/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment domain and sign-in block's description for the editor (client-environment-status task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnDomain',
	group: 'mijn',
	label: 'Domain and sign-in of your environment',
	nlds: 'Description List',
	synonyms: ['domein', 'inloggen', 'certificaat', 'adres', 'domain', 'sign-in'],
	description:
		'The address, certificate end and sign-in settings of your own environment.',
	sampleContent: {
		label: 'Domein en inloggen',
		app: 'stackiq',
		collection: 'clientEnvironments',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 3 },
	scope: 'signedIn',
}
