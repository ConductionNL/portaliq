/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-record facts' description for the editor (client-environment-status task 2).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnFacts',
	group: 'mijn',
	label: 'Facts of your own record',
	nlds: 'Description List',
	synonyms: ['feiten', 'gegevens', 'omgeving', 'kenmerken', 'facts'],
	description: 'The facts of one of your own records, with links to open it.',
	sampleContent: {
		label: 'Je omgeving',
		fields: [
			{
				name: 'link',
				kind: 'json',
				label: 'Link naast de kop (label, labels, href)',
			},
			{ field: 'url', label: 'Adres', link: 'Open de omgeving' },
			{ field: 'nextcloudVersion', label: 'Nextcloud-versie' },
		],
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{
			name: 'ofOpenRecord',
			kind: 'boolean',
			label: 'Het record dat op de pagina openstaat',
		},
		{
			name: 'fields',
			kind: 'json',
			label: 'Feiten (field, label, link, render, from, chip)',
		},
		{
			name: 'link',
			kind: 'json',
			label: 'Link naast de kop (label, labels, href)',
		},
		{ name: 'card', kind: 'boolean', label: 'Op een witte kaart' },
		{
			name: 'badge',
			kind: 'json',
			label: 'Zeshoek boven de feiten (field, title, text; {value} is de waarde)',
		},
	],
	defaultSize: { gridWidth: 8, gridHeight: 3 },
	scope: 'signedIn',
}
