/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-people block's description for the editor (board conduction/PtHome).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnPeople',
	group: 'mijn',
	label: 'People of your own record',
	nlds: 'Avatar',
	synonyms: [
		'team',
		'contactpersonen',
		'consultant',
		'accountmanager',
		'people',
		'contacts',
	],
	description:
		'The people one of your own records names, each with a role and one action, such as your team at the supplier.',
	sampleContent: { label: 'Je team', field: 'portalTeam' },
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'field', kind: 'string', label: 'Lijstveld met de mensen' },
		{ name: 'note', kind: 'string', label: 'Regel onder de lijst' },
		{ name: 'mark', kind: 'string', label: 'Vorm om de initialen (round, hex)' },
		{ name: 'titleSize', kind: 'string', label: 'Kopgrootte (card)' },
		{ name: 'display', kind: 'string', label: 'Weergave (line voor één regel)' },
		{
			name: 'sentence',
			kind: 'string',
			label: 'Zin bij line, zoals {name} is je aanspreekpunt',
		},
	],
	defaultSize: { gridWidth: 4, gridHeight: 3 },
	scope: 'signedIn',
}
