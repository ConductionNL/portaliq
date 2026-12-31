/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment storage and users block's description for the editor (client-environment-status task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnUsage',
	group: 'mijn',
	label: 'Storage and users of your environment',
	nlds: 'Data Badge',
	synonyms: [
		'opslag',
		'gebruikers',
		'licenties',
		'storage',
		'licences',
		'omgeving',
	],
	description:
		'Storage and users in use in your own environment, against what your contract holds.',
	sampleContent: {
		label: 'Opslag en gebruikers',
		app: 'stackiq',
		collection: 'clientEnvironments',
		contractApp: '',
		contractCollection: '',
		storageField: '',
		licencesField: '',
		extendHref: '',
	},
	fields: [
		{
			name: 'link',
			kind: 'json',
			label: 'Link naast de kop (label, labels, href)',
		},
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'contractApp', kind: 'string', label: 'App van het contract' },
		{
			name: 'contractCollection',
			kind: 'string',
			label: 'Collectie van het contract',
		},
		{
			name: 'storageField',
			kind: 'string',
			label: 'Veld met de afgesproken opslag (bytes)',
		},
		{
			name: 'licencesField',
			kind: 'string',
			label: 'Veld met het aantal licenties',
		},
		{ name: 'extendHref', kind: 'string', label: 'Link om uit te breiden' },
		{
			name: 'notes',
			kind: 'json',
			label:
				'Noot onder een regel (storage, users: note, notes, warning, warnings, figure, figures)',
		},
		{
			name: 'display',
			kind: 'string',
			label: 'Weergave: list of columns',
		},
	],
	defaultSize: { gridWidth: 6, gridHeight: 3 },
	scope: 'signedIn',
}
