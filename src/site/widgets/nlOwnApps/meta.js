/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment apps block's description for the editor (client-environment-status task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnApps',
	group: 'mijn',
	label: 'Apps in your environment',
	nlds: 'Data Badge',
	synonyms: ['apps', 'versies', 'updates', 'omgeving', 'applicaties'],
	description:
		'The apps installed in your own environment with their version, the newest version and a state.',
	sampleContent: {
		label: 'Apps',
		app: 'stackiq',
		collection: 'clientEnvironments',
		appsField: 'apps',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'appsField', kind: 'string', label: 'Veld met de apps' },
		{
			name: 'display',
			kind: 'string',
			label: 'Weergave (card voor een kaart, grid voor tegels, table voor een tabel)',
		},
		{
			name: 'lede',
			kind: 'json',
			label: 'Regel onder de kop, {veld} uit de omgeving (nl, en)',
		},
		{
			name: 'link',
			kind: 'json',
			label: 'Link naast de kop (label, labels, href)',
		},
		{
			name: 'actions',
			kind: 'json',
			label: 'Acties in de tabel, een per soort (kind: planned, trial, update, current of default; label, labels, href)',
		},
		{ name: 'empty', kind: 'json', label: 'Zin zonder apps (nl, en)' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
