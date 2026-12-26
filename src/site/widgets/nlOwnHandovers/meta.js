/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The open-handovers list's description for the editor (environment-handover-list, portaliq#5293).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnHandovers',
	group: 'mijn',
	label: 'Your open credential handovers',
	nlds: 'Data Badge',
	synonyms: [
		'toegangsgegevens',
		'handovers',
		'credentials',
		'sleutels',
		'wachtwoorden',
	],
	description:
		'The keys and passwords handed to you that still wait for you, with how many are ready to view. Never shows a secret value.',
	sampleContent: {
		label: 'Access details',
		app: 'keepiq',
		collection: 'credentialHandovers',
		limit: 5,
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'limit', kind: 'number', label: 'Aantal' },
		{ name: 'headingLevel', kind: 'number', label: 'Niveau van de kop' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
