/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The lookup answer's description for the editor
 * (a-visitor-follows-a-job-by-reference-and-postcode). Placed on the page a
 * lookup form opens: the reference and the postcode come from the address,
 * the answer from the app.
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlLookupAnswer',
	group: 'forms',
	label: 'Antwoord op een opzoekformulier',
	nlds: 'Description List, Heading',
	synonyms: [
		'klusnummer',
		'postcode',
		'volgen',
		'stand',
		'afspraak',
		'zonder inloggen',
	],
	description: 'Het antwoord op een opzoekformulier, uit een app.',
	sampleContent: {
		notFound: 'We vinden niets bij dit nummer en deze postcode.',
		backLabel: 'Terug naar de startpagina',
		backHref: '/',
	},
	fields: [
		{
			name: 'app',
			kind: 'string',
			label: 'Welke app antwoordt, bijvoorbeeld planninq',
		},
		{
			name: 'referenceParam',
			kind: 'string',
			label: 'Naam van het veld met het nummer, standaard reference',
		},
		{
			name: 'postcodeParam',
			kind: 'string',
			label: 'Naam van het veld met de postcode, standaard postcode',
		},
		{ name: 'notFound', kind: 'string', label: 'Tekst als niets past' },
		{ name: 'backLabel', kind: 'string', label: 'Tekst van de link terug' },
		{ name: 'backHref', kind: 'string', label: 'Adres van de link terug' },
	],
	defaultSize: { gridWidth: 8, gridHeight: 6 },
	scope: 'public',
}
