/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The sign-in protection card's description for the editor (board
 * conduction/PtAccount, Beveiliging).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnSecurity',
	group: 'mijn',
	label: 'Your sign-in',
	nlds: 'Description List',
	synonyms: [
		'beveiliging',
		'tweede stap',
		'2fa',
		'security',
		'sign-in',
		'inloggen',
		'apparaten',
		'sessies',
	],
	description:
		'How the signed-in person signs in, whether a second step is on, and a link to manage it.',
	sampleContent: {
		label: 'Beveiliging',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{
			name: 'showDevices',
			kind: 'boolean',
			label: 'Toon waar je bent ingelogd',
		},
	],
	defaultSize: { gridWidth: 4, gridHeight: 2 },
	scope: 'signedIn',
}
