/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The notice switches' description for the editor (board conduction/PtTeam).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnNotices',
	group: 'mijn',
	label: 'Your notices',
	nlds: 'Switch',
	synonyms: ['meldingen', 'notificaties', 'e-mail', 'notices', 'notifications'],
	description:
		'Per kind of notice a switch: does the signed-in person get an e-mail for it.',
	sampleContent: {
		label: 'Meldingen',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'intro', kind: 'string', label: 'Regel onder de kop' },
	],
	defaultSize: { gridWidth: 4, gridHeight: 3 },
	scope: 'signedIn',
}
