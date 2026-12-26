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
		app: 'keepiq',
		collection: 'credentialHandovers',
		label: 'Access details',
		limit: 5,
	},
	// One row per editor field: name, kind and the label the editor shows.
	fields: [
		['label', 'string', 'Kop'],
		['app', 'string', 'App'],
		['collection', 'string', 'Collectie van de app'],
		['limit', 'number', 'Aantal'],
		['headingLevel', 'number', 'Niveau van de kop'],
	].map(([name, kind, label]) => ({ name, kind, label })),
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
