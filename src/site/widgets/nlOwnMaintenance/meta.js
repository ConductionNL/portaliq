/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-environment planned maintenance line's description for the editor
 * (board commonground/PtTickets "Storingen en onderhoud").
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnMaintenance',
	group: 'mijn',
	label: 'Next planned maintenance',
	nlds: 'Paragraph',
	synonyms: ['onderhoud', 'gepland', 'update', 'omgeving', 'maintenance'],
	description:
		'The next planned maintenance of your own environment in one line: when, what changes and how long it is down.',
	sampleContent: {
		label: '',
		app: 'stackiq',
		collection: 'clientMaintenance',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 2 },
	scope: 'signedIn',
}
