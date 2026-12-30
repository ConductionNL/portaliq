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
		{ name: 'labels', kind: 'json', label: 'Kop per taal (en)' },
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
			label: 'Bronnen (app, collection, folder, kind, title, meta, amount, date, until, due, description, status, statuses, openStatuses, href, documents, thisYear, total, totalStates, download, ubl, share)',
		},
		{ name: 'search', kind: 'boolean', label: 'Zoekveld boven de tabel' },
		{
			name: 'searchFrom',
			kind: 'text',
			label: 'Doorzocht door het zoekveld met dit doel (in plaats van een eigen veld)',
		},
		{ name: 'card', kind: 'boolean', label: 'Op een witte kaart' },
		{
			name: 'ledeBeside',
			kind: 'boolean',
			label: 'Toelichting rechts naast de kop',
		},
		{
			name: 'chip',
			kind: 'string',
			label: 'Chip naast de kop ({total} telt het totaal)',
		},
		{ name: 'hideFolder', kind: 'boolean', label: 'Zonder kolom met de map' },
		{
			name: 'documentHead',
			kind: 'text',
			label: 'Kop van de eerste kolom (leeg: Document)',
		},
		{
			name: 'display',
			kind: 'string',
			label: 'Weergave: table, of open-cards (een kaart per open rij)',
		},
		{ name: 'limit', kind: 'number', label: 'Aantal' },
	],
	defaultSize: { gridWidth: 12, gridHeight: 6 },
	scope: 'signedIn',
}
