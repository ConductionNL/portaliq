#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// publication-documents.spec.mjs: the documents of a publication, as the
// publication page lists them (woo-search-and-detail, REQ-WSD-005).
//
// Usage:
//   node --test tests/publication-documents.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { VALUE_LISTS } from '../src/site/config/valueLists.js'
import { labelBuckets, valueLabel } from '../src/site/lib/facetLabels.js'
import {
	allDetailRows,
	downloadAllLink,
	humanSize,
	propertyLabel,
	publicationSummary,
	themeIdsOf,
	toDocuments,
	visitorRows,
} from '../src/site/lib/publicationDetail.js'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'
import { hostProps } from './support/widget-grid-props.mjs'

function bundle(locale) {
	return JSON.parse(
		readFileSync(
			new URL(`../src/shared/i18n/${locale}.json`, import.meta.url),
			'utf8',
		),
	)
}
function createTranslator(locale) {
	const strings = bundle(locale)
	return (key) => strings[key] || key
}

test('documents from the envelope', () => {
	const documents = toDocuments({
		results: [
			{
				id: 11,
				title: 'besluit.pdf',
				extension: 'pdf',
				type: 'application/pdf',
				size: 120000,
				downloadUrl: 'https://gemeente.example/s/abc/download',
				accessUrl: 'https://gemeente.example/s/abc',
			},
			{
				id: 12,
				title: 'inventaris.xlsx',
				type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
				size: 2400000,
				accessUrl: '/index.php/s/def',
			},
		],
		total: 2,
	})

	assert.deepEqual(documents, [
		{
			id: '11',
			title: 'besluit.pdf',
			type: 'PDF',
			size: '120 kB',
			href: 'https://gemeente.example/s/abc/download',
			view: 'https://gemeente.example/s/abc',
			metadataUrl: '',
			diwooUrl: '',
		},
		{
			id: '12',
			title: 'inventaris.xlsx',
			type: 'XLSX',
			size: '2,4 MB',
			href: '/index.php/s/def',
			view: '',
			metadataUrl: '',
			diwooUrl: '',
		},
	])
})

test('unsafe link', () => {
	const [document] = toDocuments({
		results: [{ id: 1, title: 'x.pdf', downloadUrl: 'javascript:alert(1)' }],
	})
	assert.equal(document.href, '')

	const [protocolRelative] = toDocuments({
		results: [{ id: 2, title: 'y.pdf', downloadUrl: '//evil.example/y.pdf' }],
	})
	assert.equal(protocolRelative.href, '')
})

// The attachment shape of opencatalogi's publication-detail-for-the-portal
// (REQ-PDP-002, openspec/changes/publication-detail-for-the-portal/specs/
// publications/spec.md on opencatalogi development): documentId, title,
// format, size, published, downloadUrl, metadataUrl and diwooUrl.
const READ = {
	results: [
		{
			documentId: '301',
			id: 301,
			title: 'besluit.pdf',
			format: 'application/pdf',
			extension: 'pdf',
			size: 120000,
			downloadUrl: '/index.php/s/abc/download',
			accessUrl: '/index.php/s/abc',
			metadataUrl: '/index.php/apps/opencatalogi/api/woo/p-1/documents/301',
			diwooUrl: '/index.php/apps/opencatalogi/api/woo/p-1/documents/301/diwoo',
		},
		{
			documentId: '302',
			id: 302,
			title: 'inventaris.csv',
			format: 'text/csv',
			extension: 'csv',
			size: 2400,
			downloadUrl: '/index.php/s/def/download',
			accessUrl: '/index.php/s/def',
			metadataUrl: '/index.php/apps/opencatalogi/api/woo/p-1/documents/302',
		},
	],
	total: 2,
}

test('a pdf opens rather than downloads', () => {
	const [pdf] = toDocuments(READ)
	assert.equal(pdf.view, '/index.php/s/abc')
	assert.equal(pdf.href, '/index.php/s/abc/download')
	assert.equal(pdf.id, '301')
})

test('a data file goes to the preview when the library has it', () => {
	assert.equal(toDocuments(READ)[1].view, '')
	assert.equal(toDocuments(READ, { preview: true })[1].view, '/index.php/s/def')
	// An office file is never previewed, with or without the library.
	const [office] = toDocuments(
		{ results: [{ id: 5, title: 'brief.docx', accessUrl: '/index.php/s/ghi' }] },
		{ preview: true },
	)
	assert.equal(office.view, '')
})

test('a foreign url is not opened', () => {
	const [foreign, script, nested] = toDocuments({
		results: [
			{ id: 1, title: 'a.pdf', accessUrl: 'https://evil.example/a.pdf' },
			{ id: 2, title: 'b.pdf', accessUrl: 'javascript:alert(1)' },
			{ id: 3, title: 'c.pdf', accessUrl: '/index.php/apps/other/s/abc' },
		],
	})
	assert.equal(foreign.view, '')
	assert.equal(script.view, '')
	assert.equal(nested.view, '')
})

test('metadata json links the url the read carries', () => {
	const [pdf, csv] = toDocuments(READ)
	assert.equal(
		pdf.metadataUrl,
		'/index.php/apps/opencatalogi/api/woo/p-1/documents/301',
	)
	assert.equal(
		csv.metadataUrl,
		'/index.php/apps/opencatalogi/api/woo/p-1/documents/302',
	)
	const [bare] = toDocuments({ results: [{ id: 9, title: 'x.pdf' }] })
	assert.equal(bare.metadataUrl, '')
})

test('a document without a diwoo url has no diwoo link', () => {
	const [pdf, csv] = toDocuments(READ)
	assert.equal(
		pdf.diwooUrl,
		'/index.php/apps/opencatalogi/api/woo/p-1/documents/301/diwoo',
	)
	assert.equal(csv.diwooUrl, '')
})

test('download alles links the zip route with the count', () => {
	assert.deepEqual(downloadAllLink({ id: 'p-1', count: 3, catalogSlug: 'woo' }), {
		href: '/index.php/apps/opencatalogi/api/woo/p-1/download',
		count: 3,
	})
	// Without a catalogue slug: the zip route of the read the page used.
	assert.deepEqual(
		downloadAllLink({
			id: 'p 1',
			count: 2,
			endpoint: '/index.php/apps/opencatalogi/api/federation/publications/',
		}),
		{
			href: '/index.php/apps/opencatalogi/api/federation/publications/p%201/download',
			count: 2,
		},
	)
})

test('no documents, no download alles', () => {
	assert.equal(downloadAllLink({ id: 'p-1', count: 0, catalogSlug: 'woo' }), null)
	assert.equal(downloadAllLink({ id: '', count: 3, catalogSlug: 'woo' }), null)
	assert.equal(downloadAllLink({ id: 'p-1', count: 3, catalogSlug: '../x' }), null)
})

test('an envelope that is not one lists nothing', () => {
	assert.deepEqual(toDocuments(null), [])
	assert.deepEqual(toDocuments({ error: 'Not Found' }), [])
	assert.deepEqual(toDocuments([{ id: 3, title: 'bare.pdf' }]).length, 1)
})

test('human size', () => {
	assert.equal(humanSize(512), '512 B')
	assert.equal(humanSize(1500000), '1,5 MB')
	assert.equal(humanSize(undefined), '')
})

// WHAT A VISITOR READS (resident-sees-words-not-codes): the category's name,
// the themes' names, the date; never Plooi, retention or organisation ids.
// @spec openspec/changes/resident-sees-words-not-codes/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words

const THEME = 'f75bc1d0-65e4-499c-b53e-8b6df3154b67'
const PUBLICATION = {
	'@self': { id: 'p-1', register: '7', organisation: 'org-uuid' },
	id: 'p-1',
	title: 'Besluit op Woo-verzoek over parkeervergunningen',
	summary: 'Besluit op een verzoek om informatie over parkeervergunningen.',
	description: '',
	caseReference: null,
	organization: '4b1c2d3e-0000-0000-0000-000000000001',
	plooiDeliveredAt: null,
	plooiIdentifier: null,
	plooiReason: null,
	plooiStatus: null,
	depublicationDate: null,
	period: null,
	publicationDate: '2026-09-02T09:00:00+00:00',
	publicationKind: 'woo-besluit',
	retentionAction: null,
	retentionCategory: null,
	retentionTermMonths: null,
	sourceUrl: 'https://example.org/besluit.pdf',
	status: 'published',
	themes: [THEME, 'unknown-theme'],
	wooCategory: 'infocat014',
}

test('a Woo category reads as its name, in the site language', () => {
	assert.equal(
		valueLabel('wooCategory', 'infocat014', 'nl'),
		'Woo-verzoeken en -besluiten',
	)
	assert.equal(
		valueLabel('wooCategory', 'infocat014', 'en'),
		'Woo requests and decisions',
	)
	assert.equal(valueLabel('wooCategory', 'infocat016', 'de'), 'Beschikkingen')
	assert.equal(valueLabel('wooCategory', 'infocat999', 'nl'), 'infocat999')
})

test('a field without a configured list reads as the code itself', () => {
	assert.equal(valueLabel('organization', 'org-1', 'nl'), 'org-1')
	assert.equal(valueLabel('toString', 'infocat014', 'nl'), 'infocat014')
	assert.equal(valueLabel('wooCategory', 'toString', 'nl'), 'toString')
	assert.equal(valueLabel(undefined, undefined, 'nl'), '')
})

test('every configured code has a Dutch and an English name', () => {
	const lists = Object.entries(VALUE_LISTS)
	assert.ok(lists.length > 0)
	for (const [field, codes] of lists) {
		assert.ok(Object.keys(codes).length > 0, `${field} has no codes`)
		for (const [code, names] of Object.entries(codes)) {
			for (const locale of ['nl', 'en']) {
				assert.equal(
					typeof names[locale],
					'string',
					`${field}.${code}.${locale}`,
				)
				assert.notEqual(
					names[locale].trim(),
					'',
					`${field}.${code}.${locale}`,
				)
			}
		}
	}
	assert.equal(Object.keys(VALUE_LISTS.wooCategory).length, 17)
})

test('the category filter shows names, other filters keep their labels', () => {
	const buckets = [
		{ value: 'infocat014', label: 'infocat014', count: 3 },
		{ value: 'infocat016', label: 'infocat016', count: 1 },
	]
	assert.deepEqual(
		labelBuckets(buckets, 'wooCategory', 'nl').map((bucket) => bucket.label),
		['Woo-verzoeken en -besluiten', 'Beschikkingen'],
	)
	const organisations = [{ value: 'org-1', label: 'Gemeente Tilburg', count: 2 }]
	assert.deepEqual(
		labelBuckets(organisations, 'organization', 'nl'),
		organisations,
	)
})

// woo-search-names-the-organisation: the organisation filter read
// "bacda7a4-b1ae-4a51-9c3e-c1b00c0bc596 (13)" on the Zuiddrecht rehearsal.
test('the organisation filter reads the name the host knows, and keeps any other label', () => {
	const buckets = [
		{ value: 'bacda7a4', label: 'bacda7a4', count: 13 },
		{ value: 'other-org', label: 'other-org', count: 1 },
	]
	assert.deepEqual(
		labelBuckets(buckets, 'organization', 'nl', {
			bacda7a4: 'Gemeente Zuiddrecht',
		}).map((bucket) => [bucket.value, bucket.label, bucket.count]),
		[
			['bacda7a4', 'Gemeente Zuiddrecht', 13],
			['other-org', 'other-org', 1],
		],
	)
	assert.deepEqual(
		labelBuckets(
			[{ value: 'infocat014', label: 'infocat014', count: 1 }],
			'wooCategory',
			'nl',
			{},
		).map((bucket) => bucket.label),
		['Woo-verzoeken en -besluiten'],
		'a configured list still names its codes',
	)
})

test('the page shows date, category and named themes only, never internal fields', () => {
	const t = createTranslator('nl')
	const rows = visitorRows(PUBLICATION, {
		t,
		locale: 'nl',
		themeNames: { [THEME]: 'Verkeer en parkeren' },
	})
	assert.deepEqual(
		rows.map((row) => [row.label, row.value]),
		[
			['Publicatiedatum', '2 september 2026'],
			['Informatiecategorie', 'Woo-verzoeken en -besluiten'],
			["Thema's", ['Verkeer en parkeren']],
		],
	)
	const shown = JSON.stringify(rows)
	for (const internal of [
		'plooi',
		'retention',
		'organization',
		'infocat014',
		THEME,
		'woo-besluit',
		'published',
	]) {
		assert.ok(!shown.toLowerCase().includes(internal.toLowerCase()), internal)
	}
	assert.equal(publicationSummary(PUBLICATION), PUBLICATION.summary)
	assert.equal(
		publicationSummary({ description: 'Alleen een omschrijving' }),
		'Alleen een omschrijving',
	)
	assert.deepEqual(themeIdsOf(PUBLICATION), [THEME, 'unknown-theme'])
})

test('a row without a value is left out, and English reads English', () => {
	const t = createTranslator('en')
	const rows = visitorRows(
		{ wooCategory: 'infocat010', themes: [THEME] },
		{ t, locale: 'en', themeNames: {} },
	)
	assert.deepEqual(
		rows.map((row) => [row.label, row.value]),
		[['Information category', 'Advice']],
	)
	assert.deepEqual(visitorRows(null, { t, locale: 'en' }), [])
})

test('the publication page renders the summary and the visitor rows, no internal field', async () => {
	const nl = JSON.stringify(bundle('nl'))
	const component = await loadSfc(
		'src/site/components/PublicationDetailBlock.vue',
		{
			'../../shared/i18n/index.js': `const nl = ${nl}\nexport function createTranslator() { return (key) => nl[key] || key }\n`,
		},
	)
	const data = component.data
	const html = await renderComponent(
		{
			...component,
			mounted() {},
			data() {
				return {
					...data.call(this),
					loading: false,
					publication: PUBLICATION,
					themeNames: { [THEME]: 'Verkeer en parkeren' },
					documents: [],
				}
			},
		},
		{ subjectId: 'p-1' },
	)
	assert.match(html, /Besluit op een verzoek om informatie/)
	assert.match(html, /Woo-verzoeken en -besluiten/)
	assert.match(html, /Verkeer en parkeren/)

	// The worded part (everything before the "All details" table) carries
	// no stored code; the table at the end does.
	const tableAt = html.indexOf('data-testid="publication-all-details"')
	assert.ok(tableAt > 0, 'the page ends with the All details table')
	const worded = html.slice(0, tableAt)
	const table = html.slice(tableAt)
	assert.doesNotMatch(worded, /Plooi|Retention|infocat014|f75bc1d0|woo-besluit/)
	assert.match(table, /Alle gegevens/)
	// Board Publication: a head row names the two columns.
	assert.match(table, /<thead[^>]*>\s*<tr[^>]*>\s*<th scope="col"[^>]*>\s*Eigenschap\s*<\/th>\s*<th scope="col"[^>]*>\s*Waarde\s*<\/th>/)
	assert.match(table, /Elke eigenschap zoals de publicatie is opgeslagen/)
	const cell = (label) => table.match(new RegExp(`<th[^>]*>\\s*${label}\\s*</th>\\s*<td[^>]*>(.*?)</td>`))?.[1] ?? ''
	assert.match(cell('Woo-informatiecategorie'), /<span>infocat014<\/span>/)
	assert.match(cell('Bronpagina'), /<a[^>]*href="https:\/\/example\.org\/besluit\.pdf"/)
	assert.match(cell('Titel'), /Besluit op Woo-verzoek over parkeervergunningen/, 'the labels read in the reader\'s language')
	assert.match(cell('Thema&#39;s'), /Verkeer en parkeren/, 'a theme shows by name')
	assert.doesNotMatch(table, /data-property="(@self|id|depublicationDate|plooiStatus)"/)
	assert.equal(html.indexOf('data-testid="publication-documents"') < tableAt, true, 'the table comes after the documents')
})

// ALL DETAILS (publication-page-all-details): every stored property below
// the worded part, labelled from its name, URLs as links, empties left out.
// @spec openspec/changes/archive/2026-12-02-publication-page-all-details/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-end-with-an-all-details-table-of-every-stored-property

test('the All details table lists every stored property except metadata and empty values', () => {
	const rows = allDetailRows(PUBLICATION)
	assert.deepEqual(
		rows.map((row) => [row.name, row.label, row.items]),
		[
			['title', 'Title', [{ text: PUBLICATION.title, href: '' }]],
			['summary', 'Summary', [{ text: PUBLICATION.summary, href: '' }]],
			['organization', 'Organization', [{ text: PUBLICATION.organization, href: '' }]],
			['publicationDate', 'Publication date', [{ text: '2026-09-02T09:00:00+00:00', href: '' }]],
			['publicationKind', 'Publication kind', [{ text: 'woo-besluit', href: '' }]],
			['sourceUrl', 'Source URL', [{ text: 'https://example.org/besluit.pdf', href: 'https://example.org/besluit.pdf' }]],
			['status', 'Status', [{ text: 'published', href: '' }]],
			['themes', 'Themes', [{ text: THEME, href: '' }, { text: 'unknown-theme', href: '' }]],
			['wooCategory', 'Woo information category', [{ text: 'infocat014', href: '' }]],
		],
	)
	for (const left of ['@self', 'id', 'description', 'depublicationDate', 'plooiStatus', 'retentionCategory', 'period']) {
		assert.ok(!rows.some((row) => row.name === left), left)
	}
})

test('the All details labels are the schema titles in the reader\'s language and related objects show their names', () => {
	const nl = bundle('nl')
	const rows = allDetailRows(PUBLICATION, {
		t: (key) => nl[key] || key,
		names: {
			organization: { [PUBLICATION.organization]: 'Gemeente Zuiddrecht' },
			themes: { [THEME]: 'Verkeer en parkeren' },
		},
	})
	const row = (name) => rows.find((entry) => entry.name === name)
	assert.equal(row('title').label, 'Titel')
	assert.equal(row('summary').label, 'Samenvatting')
	assert.equal(row('publicationDate').label, 'Publicatiedatum')
	assert.equal(row('wooCategory').label, 'Woo-informatiecategorie')
	assert.equal(row('organization').label, 'Organisatie')
	assert.deepEqual(row('organization').items, [{ text: 'Gemeente Zuiddrecht', href: '' }])
	assert.deepEqual(
		row('themes').items,
		[{ text: 'Verkeer en parkeren', href: '' }, { text: 'unknown-theme', href: '' }],
		'an id the reader knows no name for stays as stored',
	)
	const en = bundle('en')
	assert.equal(allDetailRows(PUBLICATION, { t: (key) => en[key] || key })[3].label, 'Publication date')
	assert.deepEqual(
		allDetailRows({ organization: { id: 'org-1', title: 'Gemeente Zuiddrecht' } })[0].items,
		[{ text: 'Gemeente Zuiddrecht', href: '' }],
		'an embedded object shows its title',
	)
})

test('a page can place the All details card as its own block across the grid', async () => {
	const nl = JSON.stringify(bundle('nl'))
	const component = await loadSfc(
		'src/site/components/PublicationDetailBlock.vue',
		{
			'../../shared/i18n/index.js': `const nl = ${nl}\nexport function createTranslator() { return (key) => nl[key] || key }\n`,
		},
	)
	const data = component.data
	const render = (part) =>
		renderComponent(
			{
				...component,
				mounted() {},
				data() {
					return { ...data.call(this), loading: false, publication: PUBLICATION, documents: [] }
				},
			},
			{ subjectId: 'p-1', part },
		)

	const details = await render('details')
	assert.match(details, /data-testid="publication-all-details-block"/)
	assert.match(details, /data-testid="publication-all-details"/)
	assert.doesNotMatch(details, /data-testid="publication-detail-title"/, 'the card alone, no article')

	const article = await render('article')
	assert.match(article, /data-testid="publication-detail-title"/)
	assert.doesNotMatch(article, /data-testid="publication-all-details"/, 'the article leaves the card to its own block')

	assert.match(await render(''), /data-testid="publication-all-details"/, 'by default the card ends the article')
})

test('a value is a link only when it is a web address, and nested values read as text', () => {
	const rows = allDetailRows({
		id: 'p-2',
		homepage: ' https://example.org/a ',
		path: '/index.php/apps/x',
		script: 'javascript:alert(1)',
		mixed: ['https://example.org/one', '', null, 'plain'],
		count: 0,
		open: false,
		nested: { a: 1 },
		emptyNested: {},
	})
	assert.deepEqual(
		rows.map((row) => [row.name, row.items]),
		[
			['homepage', [{ text: ' https://example.org/a ', href: 'https://example.org/a' }]],
			['path', [{ text: '/index.php/apps/x', href: '' }]],
			['script', [{ text: 'javascript:alert(1)', href: '' }]],
			['mixed', [{ text: 'https://example.org/one', href: 'https://example.org/one' }, { text: 'plain', href: '' }]],
			['count', [{ text: '0', href: '' }]],
			['open', [{ text: 'false', href: '' }]],
			['nested', [{ text: '{"a":1}', href: '' }]],
		],
	)
	assert.deepEqual(allDetailRows(null), [])
	assert.deepEqual(allDetailRows(['not', 'an', 'object']), [])
})

test('a property name reads as a label', () => {
	assert.equal(propertyLabel('wooCategory'), 'Woo category')
	assert.equal(propertyLabel('sourceUrl'), 'Source URL')
	assert.equal(propertyLabel('organisationId'), 'Organisation ID')
	assert.equal(propertyLabel('retention_term_months'), 'Retention term months')
	assert.equal(propertyLabel('HTMLBody'), 'HTML body')
	assert.equal(propertyLabel('_'), '')
})

test('the publication page offers view, metadata, download alles and the reaction period', async () => {
	const nl = JSON.stringify(bundle('nl'))
	const component = await loadSfc(
		'src/site/components/PublicationDetailBlock.vue',
		{
			'../../shared/i18n/index.js': `const nl = ${nl}\nexport function createTranslator() { return (key, vars = {}) => Object.entries(vars).reduce((text, [name, value]) => text.replace('{' + name + '}', String(value)), nl[key] || key) }\n`,
		},
	)
	const data = component.data
	const render = (publication, documents) =>
		renderComponent(
			{
				...component,
				mounted() {},
				data() {
					return {
						...data.call(this),
						loading: false,
						publication,
						documents,
					}
				},
			},
			{ subjectId: 'p-1', catalogSlug: 'woo' },
		)

	const html = await render(
		{
			...PUBLICATION,
			commentPeriod: {
				state: 'open',
				endDate: '2026-11-16',
				reactionFormUrl: 'https://gemeente.example/zienswijze',
			},
		},
		toDocuments(READ),
	)
	assert.match(html, /Download alles \(2 documenten\)/)
	assert.match(
		html,
		/href="\/index.php\/apps\/opencatalogi\/api\/woo\/p-1\/download"/,
	)
	assert.match(html, /Reageren kan tot en met 16 november 2026/)
	assert.match(html, /href="https:\/\/gemeente.example\/zienswijze"/)
	// The pdf opens in a new tab, the csv (no public preview yet) does not.
	assert.equal(html.match(/data-testid="publication-document-view"/g).length, 1)
	assert.match(html, /href="\/index.php\/s\/abc" target="_blank"/)
	assert.equal(
		html.match(/data-testid="publication-document-metadata"/g).length,
		2,
	)
	assert.equal(html.match(/data-testid="publication-document-diwoo"/g).length, 1)

	const empty = await render({ ...PUBLICATION }, [])
	assert.doesNotMatch(empty, /publication-download-all|publication-comment-period/)
})

test('the publication tells the page its title for the breadcrumb, and nothing when it is not found (REQ-RR3-004)', async () => {
	const { instance } = await import('./support/page-instance.mjs')
	const component = await loadSfc(
		'src/site/components/PublicationDetailBlock.vue',
		{
			'../../shared/i18n/index.js':
				'export function createTranslator() { return (key) => key }\n',
		},
	)
	assert.ok(component.emits.includes('subject'))
	const savedFetch = globalThis.fetch
	const savedWindow = globalThis.window
	globalThis.window = { location: { origin: 'https://zuiddrecht.test' } }
	try {
		for (const [answer, told] of [
			[PUBLICATION, { title: PUBLICATION.title }],
			[null, null],
		]) {
			globalThis.fetch = async () => ({
				ok: answer !== null,
				status: answer ? 200 : 404,
				json: async () => answer,
			})
			const block = instance(component, {
				subjectId: PUBLICATION.id,
				endpoint: '/index.php/apps/opencatalogi/api/federation/publications',
				t: (key) => key,
			})
			block.loadDocuments = () => {}
			block.loadThemeNames = () => {}
			await block.load()
			assert.deepEqual(block.emitted.at(-1), ['subject', told])
		}
	} finally {
		globalThis.fetch = savedFetch
		globalThis.window = savedWindow
	}
})

test('the host hands the search block its organisation by name, after the authored props', async () => {
	const read = (file) =>
		readFileSync(new URL(`../${file}`, import.meta.url), 'utf8')
	const named = await hostProps('federatedSearch', { facetNames: { organization: {} } }, {
		organisation: { id: 'org-1', name: 'Gemeente Zuiddrecht' },
	})
	assert.deepEqual(named.facetNames, { organization: { 'org-1': 'Gemeente Zuiddrecht' } })
	assert.deepEqual((await hostProps('federatedSearch', {}, { organisation: null })).facetNames, {})
	assert.match(
		read('src/site/App.vue'),
		/organisation: this\.site\.organisation \|\| null,/,
		'the site record reaches every grid',
	)
	assert.match(
		read('src/site/components/FederatedSearchBlock.vue'),
		/pageLocale\(\),\s*this\.facetNames\[field\],/,
	)
})
