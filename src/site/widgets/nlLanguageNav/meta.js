/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Taalkeuze widget's description for the editor (design D1 row 52).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlLanguageNav',
	group: 'nav',
	label: 'Language choice',
	nlds: 'Language Navigation',
	synonyms: ['taal', 'talen', 'language', 'nederlands', 'engels', 'taalwissel'],
	description: "The choice between the site's languages.",
	sampleContent: {
		sampleLocales: [
			{ locale: 'nl', label: 'Nederlands', href: '#' },
			{ locale: 'en', label: 'English', href: '#' },
		],
	},
	fields: [
		{ name: 'cards', kind: 'boolean', label: 'Als keuzekaarten' },
		{ name: 'heading', kind: 'string', label: 'Kop bij de keuzekaarten' },
		{ name: 'intro', kind: 'string', label: 'Regel onder de kop' },
		{
			name: 'descriptions',
			kind: 'json',
			label: 'Regel per taal onder de kaart',
		},
		{
			name: 'showScheme',
			kind: 'boolean',
			label: 'Ook de weergavekeuze (licht, donker, apparaat)',
		},
	],
	defaultSize: { gridWidth: 3, gridHeight: 1 },
	scope: 'public',
}
