/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-papers card's description for the editor (own-papers-widget,
 * board commonground/PtInvoices 'Documenten').
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnPapers',
	group: 'mijn',
	label: 'Papers of your own records',
	nlds: 'File',
	synonyms: ['documenten', 'papieren', 'contractstukken', 'bijlagen', 'papers'],
	description:
		'The papers of your own records in one collection, such as your contract, in one card.',
	sampleContent: {
		label: 'Documenten',
		app: 'pipelinq',
		collection: 'clientContracts',
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{ name: 'app', kind: 'string', label: 'App' },
		{ name: 'collection', kind: 'string', label: 'Collectie van de app' },
		{ name: 'groupBy', kind: 'string', label: 'Groepeer op veld' },
		{ name: 'empty', kind: 'string', label: 'Zin zonder papieren' },
	],
	defaultSize: { gridWidth: 6, gridHeight: 4 },
	scope: 'signedIn',
}
