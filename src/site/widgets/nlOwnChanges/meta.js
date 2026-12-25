/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment changes block's description for the editor (client-environment-status task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnChanges',
	group: 'mijn',
	label: 'Recent changes to your environment',
	nlds: 'Data Badge',
	synonyms: ['wijzigingen', 'storingen', 'updates', 'omgeving', 'changes'],
	description:
		'The latest changes to your own environment, newest first, incidents marked apart.',
	sampleContent: {
		label: 'Laatste wijzigingen',
		app: 'stackiq',
		collection: 'clientEnvironmentEvents',
		limit: 5,
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'limit', kind: 'number', label: 'Aantal' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
