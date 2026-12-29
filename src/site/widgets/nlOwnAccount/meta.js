/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own account card's description for the editor (board conduction/PtTeam).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnAccount',
	group: 'mijn',
	label: 'Your own account',
	nlds: 'Description List',
	synonyms: ['account', 'profiel', 'profile', 'naam', 'e-mail', 'mijn gegevens'],
	description:
		'The signed-in person: initials, name, the organisation they act for and the e-mail address of their account.',
	sampleContent: {
		label: 'Je account',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop (alleen voor schermlezers)' },
		{ name: 'intro', kind: 'string', label: 'Regel boven de velden' },
	],
	defaultSize: { gridWidth: 8, gridHeight: 3 },
	scope: 'signedIn',
}
