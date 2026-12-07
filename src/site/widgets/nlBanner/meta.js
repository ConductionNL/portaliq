/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Meldingsbalk widget's description for the editor (design D1 row 61).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlBanner',
	group: 'feedback',
	label: 'Meldingsbalk',
	nlds: 'Notification Banner',
	synonyms: ['balk', 'storingsmelding', 'bovenaan', 'onderhoud', 'mededeling'],
	description: 'Een balk met een mededeling over de hele breedte.',
	sampleContent: {
		kind: 'notice',
		lead: 'Let op',
		text: 'Zaterdag is het stadskantoor open van 9:00 tot 13:00 uur.',
		band: true,
	},
	fields: [
		{
			name: 'kind',
			kind: 'string',
			label: 'Soort: info, ok, warning, error of notice',
		},
		{ name: 'lead', kind: 'string', label: 'Vette woorden vooraan (Let op)' },
		{ name: 'text', kind: 'text', label: 'Tekst' },
		{ name: 'linkLabel', kind: 'string', label: 'Tekst van de link erachter' },
		{ name: 'linkHref', kind: 'string', label: 'Adres van die link' },
		{ name: 'band', kind: 'boolean', label: 'Over de hele breedte' },
		{ name: 'closable', kind: 'boolean', label: 'Bezoeker kan sluiten' },
		{ name: 'closeLabel', kind: 'string', label: 'Tekst van de sluitknop' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 1 },
	scope: 'public',
}
