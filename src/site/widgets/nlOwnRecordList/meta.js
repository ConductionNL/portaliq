/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-record list's description for the editor (board conduction/PtDocuments
 * 'Alle documenten', client-documents-overview REQ-CDO-001).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnRecordList',
	group: 'mijn',
	label: 'Your records from several collections',
	nlds: 'Table',
	synonyms: [
		'documenten',
		'alle documenten',
		'overzicht',
		'tabel',
		'documents',
		'records',
	],
	description:
		'Your own rows of several collections in one table, newest first: title, folder, date and status.',
	sampleContent: {
		label: 'Alle documenten',
		sources: [
			{
				app: 'pipelinq',
				collection: 'clientContracts',
				folder: 'Contracten',
				title: 'title',
				meta: 'contractNumber',
				date: 'startDate',
			},
		],
	},
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{
			name: 'lede',
			kind: 'string',
			label: 'Regel onder de kop ({count} telt de rijen)',
		},
		{ name: 'empty', kind: 'string', label: 'Zin bij een lege tabel' },
		{
			name: 'emptyAction',
			kind: 'json',
			label: 'Actie bij een lege tabel (label, labels, href)',
		},
		{
			name: 'sources',
			kind: 'json',
			label: 'Bronnen (app, collection, folder, title, meta, amount, date, until, status, statuses, href)',
		},
		{
			name: 'columns',
			kind: 'json',
			label: 'Kolommen (field: title, folder, date, term, amount, status of action; label, labels)',
		},
		{
			name: 'highlight',
			kind: 'json',
			label: 'Melding boven de tabel voor de eerste rij met een status (status, title, text, action; {title} en {until})',
		},
		{ name: 'search', kind: 'boolean', label: 'Zoekveld boven de tabel' },
		{ name: 'limit', kind: 'number', label: 'Aantal' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 6 },
	scope: 'signedIn',
}
