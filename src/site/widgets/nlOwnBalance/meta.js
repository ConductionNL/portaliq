/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-balance card's description for the editor (overview-strip-card).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnBalance',
	group: 'mijn',
	label: 'A balance of your own record',
	nlds: 'Data Badge',
	synonyms: ['strippenkaart', 'tegoed', 'saldo', 'uren', 'balance', 'credit'],
	description:
		'What is left of something you bought, such as hours on a strip card, with a bar, what you used and until when it holds.',
	sampleContent: {
		label: 'Strippenkaart',
		app: 'shillinq',
		collection: 'myStripCards',
		valueField: 'remainingHours',
		totalField: 'purchasedHours',
		untilField: 'periodEnd',
		unit: 'uur',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'valueField', kind: 'string', label: 'Veld met wat er over is' },
		{ name: 'totalField', kind: 'string', label: 'Veld met wat er gekocht is' },
		{ name: 'untilField', kind: 'string', label: 'Veld met de einddatum' },
		{
			name: 'lapseField',
			kind: 'string',
			label: 'Veld met de laatste dag (wat niet gebruikt is vervalt de dag erna)',
		},
		{
			name: 'display',
			kind: 'string',
			label: 'Toon wat over is (left) of wat gebruikt is (used)',
		},
		{
			name: 'referenceField',
			kind: 'string',
			label: 'Veld met het kaartnummer',
		},
		{
			name: 'lastBooking',
			kind: 'json',
			label: 'Velden van de laatste boeking (hoursField, dateField, noteField)',
		},
		{ name: 'unit', kind: 'string', label: 'Eenheid (uur)' },
		{ name: 'units', kind: 'json', label: 'Eenheid per taal ({en: "hours"})' },
		{
			name: 'link',
			kind: 'json',
			label: 'Link onder de kaart (label, labels, href)',
		},
	],
	defaultSize: { gridWidth: 4, gridHeight: 3 },
	scope: 'signedIn',
}
