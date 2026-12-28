/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The environment users block's description for the editor (client-organisation-users task 6).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlEnvironmentUsers',
	group: 'mijn',
	label: 'Users of your environment',
	nlds: 'Table',
	synonyms: [
		'gebruikers',
		'groepen',
		'licenties',
		'gasten',
		'users',
		'groups',
		'licences',
		'guests',
	],
	description:
		"The users of the client's environment with group, search and 90-day filters, a CSV download, licence revoke and guest invite, read through the platform broker; without the environment's consent it shows the ticket text.",
	sampleContent: { ticketText: 'Maak een ticket.' },
	fields: [
		{ name: 'ticketText', kind: 'string', label: 'Tekst zonder toestemming' },
		{ name: 'ticketLabel', kind: 'string', label: 'Knoptekst ticket' },
		{ name: 'ticketHref', kind: 'string', label: 'Link ticket' },
	],
	defaultSize: { gridWidth: 8, gridHeight: 6 },
	scope: 'signedIn',
}
