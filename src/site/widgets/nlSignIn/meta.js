/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Inloggen widget's description for the editor (design D1 row 55,
 * site-school-blocks for the card).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlSignIn',
	group: 'nav',
	label: 'Sign-in block',
	nlds: 'Login Link',
	synonyms: ['inloggen', 'aanmelden', 'digid', 'eherkenning', 'mijn omgeving'],
	description: 'The button or block a visitor signs in with.',
	sampleContent: {
		heading: 'Inloggen',
		display: 'button',
		buttonLabel: 'Inloggen met DigiD',
	},
	fields: [
		{ name: 'heading', kind: 'string', label: 'Kop boven de knoppen' },
		{
			name: 'eyebrow',
			kind: 'string',
			label: 'Klein label boven de kop (kaart)',
		},
		{ name: 'display', kind: 'string', label: 'Weergave: buttons of card' },
		{ name: 'intro', kind: 'text', label: 'Tekst op de kaart' },
		{
			name: 'signedInIntro',
			kind: 'text',
			label: 'Tekst op de kaart als de bezoeker is ingelogd',
		},
		{ name: 'points', kind: 'json', label: 'Punten op de kaart' },
		{ name: 'buttonLabel', kind: 'string', label: 'Tekst op de knop' },
		{ name: 'note', kind: 'string', label: 'Regel onder de knop' },
		{
			name: 'noteLink',
			kind: 'json',
			label: 'Link achter die regel (label, href)',
		},
		{
			name: 'listWays',
			kind: 'json',
			label: 'Manieren van inloggen op de kaart (bijv. email-link, example-resident)',
		},
		{
			name: 'emailLabel',
			kind: 'string',
			label: 'Label van het e-mailveld op de kaart',
		},
		{ name: 'tone', kind: 'string', label: 'Kleur: inverse, light of outline' },
	],
	defaultSize: { gridWidth: 4, gridHeight: 2 },
	scope: 'public',
}
