/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-team block's description for the editor (client-organisation-users task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnTeam',
	group: 'mijn',
	label: 'Team of your organisation',
	nlds: 'Data Badge',
	synonyms: [
		'team',
		'gebruikers',
		"collega's",
		'rollen',
		'licenties',
		'users',
		'seats',
	],
	description:
		'The people of your organisation with access to the portal, their role, last activity and the seats in use.',
	sampleContent: { label: 'Team' },
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'roles', kind: 'boolean', label: 'Rollen tonen' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
