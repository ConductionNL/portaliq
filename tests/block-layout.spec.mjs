// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal lays out the blocks an app contributes (blockLayout): the steps
// as bars across the width, the facts under the portal's own heading, a side
// column with the portal's notes, as board rijkshuisstijl/PtCase draws the
// ministry's case page.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor, blockNoteFor } from '../src/site/components/mijn/blockNotes.js'
import {
	besideOpenRecord,
	blockValueLabelsIn,
	columnsPicked,
	omittedFields,
	openingRow,
	pageParts,
	placeOf,
	rowIsDone,
	staysBesideRecord,
	stepsCount,
	stepsShown,
	valueLabelsWorded,
	withBlockLayout,
} from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const PAGE = {
	id: 'mijnZaken',
	blocks: [
		{ type: 'steps', collection: 'mijnZaken' },
		{ type: 'detail', collection: 'mijnZaken', label: 'Gegevens' },
		{ type: 'documents', collection: 'mijnZaken', label: 'Stukken' },
		{ type: 'tasks', collection: 'vragenAanU', label: 'Uw taken bij deze zaak' },
	],
}

const LAYOUT = [
	{ type: 'steps', collection: 'mijnZaken', display: 'bars', place: 'top', label: 'Stappen', labels: { en: 'Steps' } },
	{ type: 'detail', collection: 'mijnZaken', label: 'Uw verzoek', labels: { en: 'Your request' } },
	{ type: 'tasks', collection: 'vragenAanU', place: 'aside' },
]

test('a block the layout names takes its display, heading and place', () => {
	const page = withBlockLayout(PAGE, LAYOUT, 'dossiq', 'nl')
	assert.deepEqual(page.blocks[0], { type: 'steps', collection: 'mijnZaken', display: 'bars', place: 'top', label: 'Stappen' })
	assert.equal(page.blocks[1].label, 'Uw verzoek')
	assert.equal(page.blocks[3].place, 'aside')
	// A block no entry names stays as the app wrote it.
	assert.deepEqual(page.blocks[2], PAGE.blocks[2])
	// The app's page itself is not changed.
	assert.equal(PAGE.blocks[0].display, undefined)
})

test('the heading follows the page language, its language for a regional code', () => {
	const page = withBlockLayout(PAGE, LAYOUT, 'dossiq', 'en-GB')
	assert.equal(page.blocks[0].label, 'Steps')
	assert.equal(page.blocks[1].label, 'Your request')
})

test('an unknown display or place is ignored, and an entry for another app does nothing', () => {
	const page = withBlockLayout(
		PAGE,
		[
			{ type: 'steps', collection: 'mijnZaken', display: 'zigzag', place: 'footer' },
			{ type: 'detail', collection: 'mijnZaken', app: 'pipelinq', place: 'aside' },
			{ type: 'documents', collection: 'mijnZaken', display: 'bars' },
		],
		'dossiq',
		'nl',
	)
	assert.deepEqual(page.blocks, PAGE.blocks)
})

test('an entry that names a page lays out the block on that page only', () => {
	const entry = [{ type: 'tasks', collection: 'vragenAanU', page: 'mijnZaken', place: 'aside' }]
	assert.equal(withBlockLayout(PAGE, entry, 'dossiq', 'nl').blocks[3].place, 'aside')
	const overview = { ...PAGE, id: 'overzicht' }
	assert.deepEqual(withBlockLayout(overview, entry, 'dossiq', 'nl').blocks, PAGE.blocks)
})

test('without a layout the page is the same object', () => {
	assert.equal(withBlockLayout(PAGE, [], 'dossiq', 'nl'), PAGE)
	assert.equal(withBlockLayout(PAGE, null, 'dossiq', 'nl'), PAGE)
})

test('a page that places nothing is one part, so it draws as before', () => {
	const items = PAGE.blocks.map((block, index) => ({ index, block }))
	assert.deepEqual(pageParts(items), [{ place: 'all', items }])
})

test('placed blocks stand in top, main and aside, in page order', () => {
	const items = withBlockLayout(PAGE, LAYOUT, 'dossiq', 'nl').blocks.map((block, index) => ({ index, block }))
	const parts = pageParts(items)
	assert.deepEqual(parts.map((part) => part.place), ['top', 'main', 'aside'])
	assert.deepEqual(parts[1].items.map((item) => item.index), [1, 2])
	assert.equal(placeOf({ block: {} }), 'main')
})

test('notes for the side column alone still open the side column', () => {
	const items = PAGE.blocks.map((block, index) => ({ index, block }))
	assert.deepEqual(pageParts(items, true).map((part) => part.place), ['main', 'aside'])
})

const RIGHTS = {
	collection: 'mijnZaken',
	type: 'steps',
	place: 'aside',
	title: 'Uw rechten',
	text: 'Blijft een besluit uit? Dan kunt u het ministerie in gebreke stellen.\nTegen het besluit kunt u binnen zes weken bezwaar maken.',
	translations: { en: { title: 'Your rights', text: 'No decision in time? Give notice of default.\nYou can object within six weeks.' } },
}

test('a note placed aside is not drawn under its block', () => {
	assert.equal(blockNoteFor([RIGHTS], { app: 'dossiq', collection: 'mijnZaken' }, 'nl'), null)
})

test('aside notes show where their block is on the page, each line a list item', () => {
	const notes = asideNotesFor([RIGHTS], { app: 'dossiq', blocks: [{ type: 'steps', collection: 'mijnZaken' }] }, 'nl')
	assert.equal(notes.length, 1)
	assert.equal(notes[0].title, 'Uw rechten')
	assert.deepEqual(notes[0].lines, [
		'Blijft een besluit uit? Dan kunt u het ministerie in gebreke stellen.',
		'Tegen het besluit kunt u binnen zes weken bezwaar maken.',
	])
	// Not on the overview, whose case list is another block of the same collection.
	assert.equal(asideNotesFor([RIGHTS], { app: 'dossiq', blocks: [{ type: 'cases', collection: 'mijnZaken' }] }, 'nl').length, 0)
	assert.equal(asideNotesFor([RIGHTS], { app: 'dossiq', blocks: [{ type: 'steps', collection: 'berichten' }] }, 'nl').length, 0)
	assert.equal(asideNotesFor([RIGHTS], { app: 'dossiq', blocks: [{ type: 'steps', collection: 'mijnZaken' }] }, 'en')[0].title, 'Your rights')
})

test('the ministry portal lays out its case page as board PtCase', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const layout = site.portal.blockLayout
	const steps = layout.find((entry) => entry.type === 'steps')
	assert.equal(steps.display, 'bars')
	assert.equal(steps.place, 'top')
	assert.ok(site.portal.blockNotes.some((note) => note.place === 'aside' && note.title === 'Uw rechten'))
})

test('the page draws its parts and the side column', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /v-for="part in parts"/)
	assert.match(page, /pq-contribution-page--columns/)
	assert.match(page, /withBlockLayout\(/)
})

test('an entry may hide a block, order blocks and tell two blocks on one collection apart by display (board rijkshuisstijl/PtOverview)', () => {
	const overview = {
		id: 'overzicht',
		blocks: [
			{ type: 'greeting' },
			{ type: 'tasks', collection: 'vragenAanU' },
			{ type: 'cta', page: 'startWoo' },
			{ type: 'cta', page: 'startMelding' },
			{ type: 'cases', collection: 'mijnZaken', display: 'compact' },
			{ type: 'inbox', collection: 'berichten', display: 'list' },
			{ type: 'inbox', collection: 'berichten', display: 'recent' },
		],
	}
	const ov = { app: 'dossiq', page: 'overzicht' }
	const page = withBlockLayout(
		overview,
		[
			{ type: 'greeting', collection: '', ...ov, place: 'top' },
			{ type: 'cta', collection: '', ...ov, hidden: true },
			{ type: 'inbox', collection: 'berichten', ...ov, blockDisplay: 'list', order: 1, label: 'Berichtenbox' },
			{ type: 'cases', collection: 'mijnZaken', ...ov, display: 'row', order: 2 },
			{ type: 'inbox', collection: 'berichten', ...ov, blockDisplay: 'recent', hidden: true },
		],
		'dossiq',
		'nl',
	)
	assert.deepEqual(
		page.blocks.map((block) => `${block.type}:${block.display || ''}`),
		['greeting:', 'tasks:', 'inbox:list', 'cases:row'],
	)
	assert.equal(page.blocks[0].place, 'top')
	assert.equal(page.blocks[2].label, 'Berichtenbox')
	// Another page keeps its blocks: the entries name the overview.
	const other = withBlockLayout({ ...overview, id: 'elders' }, [{ type: 'cta', collection: '', ...ov, hidden: true }], 'dossiq', 'nl')
	assert.equal(other.blocks.length, 7)
})

test('a portal tells the papers of the shown row from those gathered in one card', () => {
	// Board zuidwaard/PtInvoices: the shown invoice's papers stay under it,
	// the proofs of payment of the paid ones stand in the side column.
	const invoices = {
		id: 'salesInvoices',
		blocks: [
			{ type: 'collection', collection: 'salesInvoices' },
			{ type: 'detail', collection: 'salesInvoices' },
			{ type: 'documents', collection: 'salesInvoices', label: 'Documents' },
			{ type: 'documents', collection: 'salesInvoices', eachRecord: true, together: true, label: 'Proofs of payment' },
		],
	}
	const sq = { app: 'shillinq', page: 'salesInvoices' }
	const page = withBlockLayout(
		invoices,
		[
			{ type: 'collection', collection: 'salesInvoices', ...sq, place: 'aside', label: 'Al je facturen' },
			{ type: 'documents', collection: 'salesInvoices', ...sq, blockTogether: true, place: 'aside', label: 'Betaalbewijzen' },
		],
		'shillinq',
		'nl',
	)
	assert.deepEqual(
		page.blocks.map((block) => `${block.type}:${block.place || 'main'}:${block.label || ''}`),
		[
			'collection:aside:Al je facturen',
			'detail:main:',
			'documents:main:Documents',
			'documents:aside:Betaalbewijzen',
		],
	)
	// blockTogether: false names the shown row's papers only.
	const own = withBlockLayout(
		invoices,
		[{ type: 'documents', collection: 'salesInvoices', ...sq, blockTogether: false, hidden: true }],
		'shillinq',
		'nl',
	)
	assert.deepEqual(own.blocks.map((block) => block.label || block.type), ['collection', 'detail', 'Proofs of payment'])
	// Without blockTogether the entry names both, as before.
	const first = withBlockLayout(
		invoices,
		[{ type: 'documents', collection: 'salesInvoices', ...sq, place: 'aside' }],
		'shillinq',
		'nl',
	)
	assert.equal(first.blocks[2].place, 'aside')
	assert.equal(first.blocks[3].place, 'aside')
})

test('a detail block may open on the first row meeting a condition', () => {
	const page = withBlockLayout(
		{
			id: 'salesInvoices',
			blocks: [
				{ type: 'collection', collection: 'salesInvoices' },
				{ type: 'detail', collection: 'salesInvoices' },
			],
		},
		[
			{ type: 'detail', collection: 'salesInvoices', opensRow: { field: 'lifecycleState', in: ['issued', 'overdue'] } },
			{ type: 'collection', collection: 'salesInvoices', opensRow: { field: 'x', in: ['y'] }, place: 'main' },
		],
		'shillinq',
		'nl',
	)
	const detail = page.blocks[1]
	assert.deepEqual(detail.opensRow, { field: 'lifecycleState', in: ['issued', 'overdue'] })
	assert.equal(page.blocks[0].opensRow, undefined)
	const rows = [
		{ id: 'a', lifecycleState: 'paid' },
		{ id: 'b', lifecycleState: 'overdue' },
		{ id: 'c', lifecycleState: 'issued' },
	]
	assert.equal(openingRow(detail, rows).id, 'b')
	assert.equal(openingRow(detail, [{ id: 'a', lifecycleState: 'paid' }]), null)
	// No opensRow, or a malformed one: the detail waits for a pick, as before.
	assert.equal(openingRow({ type: 'detail' }, rows), null)
	assert.equal(openingRow({ type: 'detail', opensRow: { field: 'lifecycleState', in: [] } }, rows), null)
	assert.equal(openingRow(detail, null), null)
})

test('a portal may let an open-only cases block list the closed cases too', () => {
	const page = withBlockLayout(
		{
			id: 'overzicht',
			blocks: [
				{ type: 'cases', collection: 'mijnZaken', open: true },
				{ type: 'tasks', collection: 'mijnZaken', open: true },
			],
		},
		[
			{ type: 'cases', collection: 'mijnZaken', open: false },
			{ type: 'tasks', collection: 'mijnZaken', open: false },
		],
		'dossiq',
		'nl',
	)
	assert.equal(page.blocks[0].open, false)
	assert.equal(page.blocks[1].open, true, 'open is a cases block setting only')
	const kept = withBlockLayout(
		{ id: 'overzicht', blocks: [{ type: 'cases', collection: 'mijnZaken', open: true }] },
		[{ type: 'cases', collection: 'mijnZaken', open: 'no', display: 'row' }],
		'dossiq',
		'nl',
	)
	assert.equal(kept.blocks[0].open, true, 'a value that is not a boolean changes nothing')
})

test('a portal may let a tasks block list the unfinished forms too', () => {
	const page = withBlockLayout(
		{
			id: 'overzicht',
			blocks: [
				{ type: 'tasks', collection: 'vragenAanU' },
				{ type: 'cases', collection: 'mijnZaken' },
			],
		},
		[
			{ type: 'tasks', collection: 'vragenAanU', drafts: true },
			{ type: 'cases', collection: 'mijnZaken', drafts: true },
		],
		'dossiq',
		'nl',
	)
	assert.equal(page.blocks[0].drafts, true)
	assert.equal(page.blocks[1].drafts, undefined, 'drafts is a tasks block setting only')
	const kept = withBlockLayout(
		{ id: 'overzicht', blocks: [{ type: 'tasks', collection: 'vragenAanU' }] },
		[{ type: 'tasks', collection: 'vragenAanU', drafts: 'yes' }],
		'dossiq',
		'nl',
	)
	assert.equal(kept.blocks[0].drafts, undefined, 'only true asks for the drafts')
})

test('an unknown cases display is ignored', () => {
	const page = withBlockLayout(
		{ id: 'p', blocks: [{ type: 'cases', collection: 'mijnZaken' }] },
		[{ type: 'cases', collection: 'mijnZaken', display: 'zigzag', place: 'aside' }],
		'dossiq',
		'nl',
	)
	assert.equal(page.blocks[0].display, undefined)
})

test('a cases row takes the line the layout gives it, in the page language (board rijkshuisstijl/PtOverview)', async () => {
	const { filledLine } = await import('../src/site/lib/recordHead.js')
	const overview = { id: 'overzicht', blocks: [{ type: 'cases', collection: 'mijnZaken' }] }
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const layout = site.portal.blockLayout
	const nl = withBlockLayout(overview, layout, 'dossiq', 'nl').blocks[0]
	const en = withBlockLayout(overview, layout, 'dossiq', 'en').blocks[0]
	assert.equal(nl.display, 'row')
	const record = { identifier: 'MVZ-2026-1187', startDate: '2026-11-04' }
	assert.equal(filledLine(nl.line, record, 'nl'), 'MVZ-2026-1187 · ingediend 4 november 2026')
	assert.equal(filledLine(en.line, record, 'en'), 'MVZ-2026-1187 · submitted 4 November 2026')
	// The organisation that handles the case leads the line, as the board draws it (dossiq organisationPublicName).
	const atAgency = { ...record, organisationPublicName: 'Dienst Voorbeeldregelingen', identifier: 'DVR-2026-33019' }
	assert.equal(filledLine(nl.line, atAgency, 'nl'), 'Dienst Voorbeeldregelingen · DVR-2026-33019 · ingediend 4 november 2026')
	assert.equal(filledLine(en.line, atAgency, 'en'), 'Dienst Voorbeeldregelingen · DVR-2026-33019 · submitted 4 November 2026')
	// The head over the open case names the same organisation, not the ministry for every case.
	const { filledHead } = await import('../src/site/lib/recordHead.js')
	const head = site.portal.recordHeads.find((h) => h.collection === 'mijnZaken')
	assert.equal(filledHead(head, atAgency, 'nl').meta, 'Dienst Voorbeeldregelingen · zaaknummer DVR-2026-33019')
	assert.equal(filledHead(head, atAgency, 'en').meta, 'Dienst Voorbeeldregelingen · case number DVR-2026-33019')
	// A part whose field is empty is left out whole; no line without a record or a template.
	assert.equal(filledLine(nl.line, { identifier: 'Z-2026-04412' }, 'nl'), 'Z-2026-04412')
	assert.equal(filledLine('', record, 'nl'), '')
	assert.equal(filledLine(nl.line, null, 'nl'), '')
	// Without a line the block carries none, so the row draws as before.
	assert.equal(withBlockLayout(overview, [{ type: 'cases', collection: 'mijnZaken', display: 'row' }], 'dossiq', 'nl').blocks[0].line, undefined)
})

test('the case card draws the line and the step line only on a lined row, the number without one', () => {
	const card = read('src/site/components/mijn/CaseCard.vue')
	const block = read('src/site/components/mijn/CasesBlock.vue')
	assert.match(card, /v-if="card\.number && line === ''"/)
	assert.match(card, /data-testid="mijn-case-card-line"/)
	assert.match(card, /v-if="line !== '' && stepLine"/)
	assert.match(card, /v-if="card\.dueDay && line === ''"/)
	assert.match(block, /line: filledLine\(this\.block\?\.line, row, this\.locale\)/)
	assert.match(block, /:line="entry\.line"/)
})

test('the Berichtenbox rows take the line "sender · day", a square while unread (board rijkshuisstijl/PtOverview)', async () => {
	const { filledLine } = await import('../src/site/lib/recordHead.js')
	const overview = { id: 'overzicht', blocks: [{ type: 'inbox', collection: 'berichten', display: 'list' }] }
	const layout = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json')).portal.blockLayout
	const block = withBlockLayout(overview, layout, 'dossiq', 'nl').blocks[0]
	assert.equal(block.line, '{senderRole} · {day}')
	assert.equal(filledLine(block.line, { senderRole: 'Ministerie van Voorbeeldzaken', day: 'vandaag' }, 'nl'), 'Ministerie van Voorbeeldzaken · vandaag')
	// A message without a sender reads its day alone.
	assert.equal(filledLine(block.line, { day: '4 november' }, 'nl'), '4 november')
	const inbox = read('src/site/components/mijn/InboxBlock.vue')
	assert.match(inbox, /v-else-if="plain && lined"/)
	assert.match(inbox, /'pq-inbox-block__dot--unread': entry\.unread/)
	assert.match(inbox, /<span\s*v-if="\s*entry\.unread\s*"\s*class="\s*sr-only\s*"\s*>\s*/)
})

// board kvk/PtStatus lists the case's documents without an add button.
test('a documents block may leave out its add button (record-cards)', () => {
	const page = { id: 'mijnZaken', blocks: [{ type: 'documents', collection: 'mijnZaken', upload: true }] }
	const off = withBlockLayout(page, [{ type: 'documents', collection: 'mijnZaken', upload: false }], 'dossiq', 'nl')
	assert.equal(off.blocks[0].upload, false)
	// Only `false` changes it; a layout entry without `upload` keeps the app's.
	const kept = withBlockLayout(page, [{ type: 'documents', collection: 'mijnZaken', label: 'Documenten' }], 'dossiq', 'nl')
	assert.equal(kept.blocks[0].upload, true)
	const site = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const kvk = withBlockLayout(page, site.portal.blockLayout, 'dossiq', 'nl')
	assert.equal(kvk.blocks[0].upload, false)
	assert.equal(kvk.blocks[0].label, 'Documenten')
})

// board rijkshuisstijl/PtCase words the right to withdraw inside Uw rechten, not as a button.
test('a case block may leave out its withdraw button', () => {
	const page = { id: 'mijnZaken', blocks: [{ type: 'citizenCase', collection: 'mijnZaken', display: 'actions' }] }
	const off = withBlockLayout(page, [{ type: 'citizenCase', collection: 'mijnZaken', blockDisplay: 'actions', withdraw: false }], 'dossiq', 'nl')
	assert.equal(off.blocks[0].withdraw, false)
	// Only `false` changes it, and only on a case block.
	const kept = withBlockLayout(page, [{ type: 'citizenCase', collection: 'mijnZaken', blockDisplay: 'actions', withdraw: 'no' }], 'dossiq', 'nl')
	assert.equal(kept.blocks[0].withdraw, undefined)
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const ministry = withBlockLayout(page, site.portal.blockLayout, 'dossiq', 'nl')
	assert.equal(ministry.blocks[0].withdraw, false)
})

test('a detail block may draw its facts as pairs with one in-site heading link (board kvk/PtStatus)', () => {
	const page = withBlockLayout(
		{ id: 'mijnZaken', blocks: [{ type: 'detail', collection: 'mijnZaken' }] },
		[{
			type: 'detail',
			collection: 'mijnZaken',
			display: 'pairs',
			link: { label: 'Al je gegevens', labels: { en: 'All your details' }, route: '/mijn/details' },
		}],
		'dossiq',
		'en',
	)
	assert.equal(page.blocks[0].display, 'pairs')
	assert.deepEqual(page.blocks[0].link, { label: 'All your details', route: '/mijn/details' })
})

test('a heading link out of the site, or on another block type, is left out', () => {
	const page = withBlockLayout(
		{ id: 'mijnZaken', blocks: [{ type: 'detail', collection: 'mijnZaken' }, { type: 'steps', collection: 'mijnZaken' }] },
		[
			{ type: 'detail', collection: 'mijnZaken', link: { label: 'Elders', route: '//example.com' } },
			{ type: 'steps', collection: 'mijnZaken', display: 'pairs', link: { label: 'Stappen', route: '/mijn' } },
		],
		'dossiq',
		'nl',
	)
	assert.equal(page.blocks[0].link, undefined)
	assert.equal(page.blocks[1].link, undefined)
	assert.equal(page.blocks[1].display, undefined)
})

// board kvk/PtStatus shows the team in 'Behandeld door', not again in 'Wat KVK heeft vastgelegd'.
test('a detail block may leave fields out (omit); other blocks and bad names keep nothing', () => {
	const page = withBlockLayout(
		{ id: 'mijnZaken', blocks: [{ type: 'detail', collection: 'mijnZaken' }, { type: 'steps', collection: 'mijnZaken' }] },
		[
			{ type: 'detail', collection: 'mijnZaken', omit: ['assignedGroupPublicName', 'assignedGroupPublicName', 'not a field', 7] },
			{ type: 'steps', collection: 'mijnZaken', omit: ['deadline'] },
		],
		'dossiq',
		'nl',
	)
	assert.deepEqual(page.blocks[0].omit, ['assignedGroupPublicName'])
	assert.equal(page.blocks[1].omit, undefined)
	assert.deepEqual(omittedFields(Array.from({ length: 30 }, (_, i) => `f${i}`)).length, 20)
	assert.deepEqual(omittedFields('assignedGroupPublicName'), [])
	const kvk = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const detail = kvk.portal.blockLayout.find((entry) => entry.type === 'detail' && entry.collection === 'mijnZaken')
	assert.deepEqual(detail.omit, ['assignedGroupPublicName'])
	const zuid = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	assert.equal((zuid.portal.blockLayout || []).some((entry) => 'omit' in entry), false)
})

// board kvk/PtStatus draws only the steps taken, with '5 van 5 stappen klaar'.
test('a steps block may draw only the reached steps with a count line (steps-reached-and-count)', () => {
	const page = { id: 'mijnZaken', blocks: [{ type: 'steps', collection: 'mijnZaken' }] }
	const entry = { type: 'steps', collection: 'mijnZaken', reached: true, count: '{done} van {total} stappen klaar', counts: { en: '{done} of {total} steps done' } }
	const nl = withBlockLayout(page, [entry], 'dossiq', 'nl')
	assert.equal(nl.blocks[0].reached, true)
	assert.equal(nl.blocks[0].count, '{done} van {total} stappen klaar')
	assert.equal(withBlockLayout(page, [entry], 'dossiq', 'en-GB').blocks[0].count, '{done} of {total} steps done')
	// Without the keys the block is as the app wrote it.
	const plain = withBlockLayout(page, [{ type: 'steps', collection: 'mijnZaken', label: 'Stappen' }], 'dossiq', 'nl')
	assert.equal(plain.blocks[0].reached, undefined)
	assert.equal(plain.blocks[0].count, undefined)
	// Another block type does not take them.
	const tasks = withBlockLayout({ id: 'x', blocks: [{ type: 'tasks', collection: 'v' }] }, [{ type: 'tasks', collection: 'v', reached: true, count: '{done}' }], 'dossiq', 'nl')
	assert.equal(tasks.blocks[0].reached, undefined)
	assert.equal(tasks.blocks[0].count, undefined)
	const site = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const kvk = withBlockLayout(page, site.portal.blockLayout, 'dossiq', 'nl')
	assert.equal(kvk.blocks[0].reached, true)
})

test('the reached steps are those done or current; the count fills {done} and {total}', () => {
	const steps = [
		{ label: 'Ontvangen', state: 'done' },
		{ label: 'In behandeling', state: 'done' },
		{ label: 'Beoordeling', state: 'current' },
		{ label: 'Ingeschreven', state: 'todo' },
		{ label: 'Geweigerd', state: 'todo' },
	]
	assert.equal(stepsShown(steps, false).length, 5)
	const shown = stepsShown(steps, true)
	assert.deepEqual(shown.map((step) => step.label), ['Ontvangen', 'In behandeling', 'Beoordeling'])
	assert.equal(stepsCount('{done} van {total} stappen klaar', shown), '2 van 3 stappen klaar')
	assert.equal(stepsCount('', shown), '')
	assert.equal(stepsCount('{done} van {total}', []), '')
	assert.deepEqual(stepsShown(null, true), [])
})

test('a tasks block may draw as a checklist whose done rows are ticked (board kvk/PtStatus)', () => {
	const page = withBlockLayout(
		{
			id: 'zaak',
			blocks: [
				{ type: 'tasks', collection: 'vragenAanU' },
				{ type: 'cases', collection: 'mijnZaken' },
			],
		},
		[
			{ type: 'tasks', collection: 'vragenAanU', display: 'checklist', doneWhen: { field: 'state', in: ['answered'] } },
			{ type: 'cases', collection: 'mijnZaken', display: 'checklist', doneWhen: { field: 'state', in: ['x'] } },
		],
		'dossiq',
		'nl',
	)
	assert.equal(page.blocks[0].display, 'checklist')
	assert.deepEqual(page.blocks[0].doneWhen, { field: 'state', in: ['answered'] })
	assert.equal(page.blocks[1].display, undefined, 'checklist is a tasks display only')
	assert.equal(page.blocks[1].doneWhen, undefined, 'doneWhen is a tasks block setting only')
	const loose = withBlockLayout(
		{ id: 'zaak', blocks: [{ type: 'tasks', collection: 'vragenAanU' }] },
		[{ type: 'tasks', collection: 'vragenAanU', doneWhen: { field: 'state', in: [] } }],
	)
	assert.equal(loose.blocks[0].doneWhen, undefined, 'an empty value list is dropped')
	assert.equal(rowIsDone({ state: 'answered' }, { field: 'state', in: ['answered'] }), true)
	assert.equal(rowIsDone({ state: 'open' }, { field: 'state', in: ['answered'] }), false)
	assert.equal(rowIsDone({ state: 'answered' }, undefined), false)
})

test('a messages block may read as a conversation (board conduction/PtTicket)', () => {
	const page = withBlockLayout(
		{
			id: 'ticket',
			blocks: [
				{ type: 'messages', collection: 'clientRequests' },
				{ type: 'tasks', collection: 'vragenAanU' },
			],
		},
		[
			{ type: 'messages', collection: 'clientRequests', display: 'conversation', oldestFirst: true },
			{ type: 'tasks', collection: 'vragenAanU', display: 'conversation' },
		],
		'pipelinq',
		'nl',
	)
	assert.equal(page.blocks[0].display, 'conversation')
	assert.equal(page.blocks[0].oldestFirst, true)
	assert.equal(page.blocks[1].display, undefined, 'conversation is a messages display only')
})

// board rijkshuisstijl/PtOverview draws the to-do card under the greeting
// without a heading, its button white with an edge.
test('a block may stand without its heading and a highlight button may be the secondary one', () => {
	const page = { id: 'overzicht', blocks: [{ type: 'tasks', collection: 'vragenAanU', label: 'Wat u nog moet doen', display: 'highlight' }] }
	const off = withBlockLayout(page, [{ type: 'tasks', collection: 'vragenAanU', heading: false, button: 'secondary' }], 'dossiq', 'nl')
	assert.equal(off.blocks[0].label, '')
	assert.equal(off.blocks[0].button, 'secondary')
	// Only `false` and 'secondary' change them.
	const kept = withBlockLayout(page, [{ type: 'tasks', collection: 'vragenAanU', heading: 'no', button: 'tertiary' }], 'dossiq', 'nl')
	assert.equal(kept.blocks[0].label, 'Wat u nog moet doen')
	assert.equal(kept.blocks[0].button, undefined)
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const ministry = withBlockLayout(page, site.portal.blockLayout, 'dossiq', 'nl')
	assert.equal(ministry.blocks[0].label, '')
	assert.equal(ministry.blocks[0].button, 'secondary')
})

// board rijkshuisstijl/PtOverview writes the count after the links to all
// messages and all cases: 'Alle berichten (14)', 'Alle zaken (5)'.
test('an inbox or cases block may count its all-link; only true, on those two types', () => {
	const page = {
		id: 'overzicht',
		blocks: [
			{ type: 'inbox', collection: 'berichten', display: 'list', label: 'Berichten' },
			{ type: 'cases', collection: 'mijnZaken', label: 'Lopende zaken' },
			{ type: 'tasks', collection: 'vragenAanU', label: 'Wat u nog moet doen' },
		],
	}
	const on = withBlockLayout(
		page,
		[
			{ type: 'inbox', collection: 'berichten', allCount: true },
			{ type: 'cases', collection: 'mijnZaken', allCount: true },
			{ type: 'tasks', collection: 'vragenAanU', allCount: true },
		],
		'dossiq',
		'nl',
	)
	const of = (laid, type) => laid.blocks.find((block) => block.type === type)
	assert.deepEqual(['inbox', 'cases', 'tasks'].map((type) => of(on, type).allCount), [true, true, undefined])
	const loose = withBlockLayout(page, [{ type: 'inbox', collection: 'berichten', allCount: 'yes' }], 'dossiq', 'nl')
	assert.equal(loose.blocks[0].allCount, undefined)
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const ministry = withBlockLayout(page, site.portal.blockLayout, 'dossiq', 'nl')
	assert.equal(of(ministry, 'inbox').allCount, true)
	assert.equal(of(ministry, 'cases').allCount, true)
})

// board conduction/PtTickets: the ticket list first, the new-ticket form behind 'Nieuw ticket'.
test('an action block may keep its form behind its button', () => {
	const page = { id: 'organisationRequests', blocks: [{ type: 'action', action: 'createRequest' }] }
	const behind = withBlockLayout(page, [{ type: 'action', page: 'organisationRequests', behindButton: true, label: 'Nieuw ticket' }], 'pipelinq', 'nl')
	assert.equal(behind.blocks[0].behindButton, true)
	assert.equal(behind.blocks[0].label, 'Nieuw ticket')
	// Only `true` changes it, and only on an action block.
	const kept = withBlockLayout(page, [{ type: 'action', page: 'organisationRequests', behindButton: 'yes' }], 'pipelinq', 'nl')
	assert.equal(kept.blocks[0].behindButton, undefined)
	const other = withBlockLayout({ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }, [{ type: 'collection', collection: 'clientRequests', behindButton: true }], 'pipelinq', 'nl')
	assert.equal(other.blocks[0].behindButton, undefined)
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		const layout = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal.blockLayout
		assert.equal(withBlockLayout(page, layout, 'pipelinq', 'nl').blocks[0].behindButton, true, site)
	}
})

// Board conduction/PtTickets: tabs over the ticket list (Open, Wacht op jou,
// Opgelost, Alles), each with its count.
test('a collection table takes tabs over one field, each with its count', async () => {
	const { activeTab, rowsInTab, tabCounts, tabsIn } = await import('../src/site/lib/blockLayout.js')
	const entry = {
		type: 'collection',
		collection: 'clientRequests',
		tabs: {
			field: 'status',
			items: [
				{ id: 'open', label: 'Open', in: ['new', 'open'] },
				{ id: 'waiting', label: 'Wacht op jou', labels: { en: 'Waiting for you' }, in: ['awaiting_customer'] },
				{ id: 'all', label: 'Alles' },
				{ id: 'all', label: 'Twice' },
				{ label: 'No id' },
			],
		},
	}
	const page = withBlockLayout({ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }, [entry], 'pipelinq', 'en')
	const tabs = page.blocks[0].tabs
	assert.deepEqual(tabs.items.map((tab) => [tab.id, tab.label]), [['open', 'Open'], ['waiting', 'Waiting for you'], ['all', 'Alles']])

	const rows = [{ status: 'open' }, { status: 'new' }, { status: 'awaiting_customer' }, { status: 'closed' }]
	assert.deepEqual(tabCounts(tabs, rows).map((tab) => tab.count), [2, 1, 4])
	assert.equal(rowsInTab(tabs, rows).length, 2, 'the first tab shows when none is chosen')
	assert.deepEqual(rowsInTab(tabs, rows, 'waiting'), [{ status: 'awaiting_customer' }])
	assert.equal(rowsInTab(tabs, rows, 'gone').length, 2, 'an unknown tab falls back to the first')
	assert.equal(rowsInTab(undefined, rows).length, 4, 'a table without tabs shows every row')
	assert.equal(activeTab(tabs, 'all'), 'all')
	assert.equal(activeTab(tabs, 'gone'), 'open')

	assert.equal(tabsIn({ items: [{ id: 'a', label: 'A' }] }, 'nl'), null, 'tabs name a field')
	assert.equal(tabsIn({ field: 'status', items: [] }, 'nl'), null, 'tabs need a valid tab')
	const action = withBlockLayout({ id: 'p', blocks: [{ type: 'action', action: 'x' }] }, [{ type: 'action', tabs: entry.tabs }], 'pipelinq', 'nl')
	assert.equal(action.blocks[0].tabs, undefined, 'only a collection table takes tabs')
})

// Board conduction/PtTickets: the ticket table draws Ticket, Prioriteit, Status,
// Afspraak, Laatste update and Behandelaar, without Categorie or Ingediend.
test('a laid-out collection table picks its columns, in order', async () => {
	const page = { id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }
	const entry = { type: 'collection', collection: 'clientRequests', columns: ['status', 'title', 'status', 'bad name', 7] }
	assert.deepEqual(withBlockLayout(page, [entry], 'pipelinq', 'nl').blocks[0].columns, ['status', 'title'])
	assert.equal(withBlockLayout(page, [{ ...entry, columns: 'title' }], 'pipelinq', 'nl').blocks[0].columns, undefined, 'a list only')
	const action = withBlockLayout({ id: 'p', blocks: [{ type: 'action', action: 'x' }] }, [{ type: 'action', columns: ['title'] }], 'pipelinq', 'nl')
	assert.equal(action.blocks[0].columns, undefined, 'only a collection table picks columns')
	const layout = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal.blockLayout
	// The first column reads "Ticket", as boards conduction/PtTickets and PtHome head it, in both languages.
	const boardColumns = [{ field: 'title', label: 'Ticket' }, 'priority', 'status', 'agreement', '@self.updated', 'handlerName']
	assert.deepEqual(withBlockLayout(page, layout, 'pipelinq', 'nl').blocks[0].columns, boardColumns)
	assert.deepEqual(withBlockLayout(page, layout, 'pipelinq', 'en').blocks[0].columns, boardColumns)
})

// Board conduction/PtTickets draws four tabs; commonground/PtTickets three on status
// plus 'Storingen en onderhoud' on its own field (openspec/changes/tab-own-field).
const boardTabs = {
	'mijn-conduction': ['Open', 'Wacht op jou', 'Opgelost', 'Alles'],
	'mijn-commonground': ['Open', 'Wacht op jou', 'Gesloten', 'Storingen en onderhoud'],
}
for (const [site, labels] of Object.entries(boardTabs)) {
	test(`${site} draws the ticket list with the board's tabs`, () => {
		const layout = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal.blockLayout
		const page = withBlockLayout({ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }, layout, 'pipelinq', 'nl')
		assert.deepEqual(page.blocks[0].tabs.items.map((tab) => tab.label), labels)
		assert.equal(page.blocks[0].tabs.field, 'status')
	})
}

// A search field over a collection table (board conduction/PtTickets 'Zoek in tickets').
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes

const { searchIn, rowsMatching } = await import('../src/site/lib/blockLayout.js')

test('a search field takes its words in the page language, or is left out', () => {
	assert.deepEqual(searchIn({ label: 'Zoek in tickets', labels: { en: 'Search tickets' } }, 'en'), { label: 'Search tickets' })
	assert.deepEqual(searchIn({ label: 'Zoek in tickets' }, 'nl'), { label: 'Zoek in tickets' })
	assert.equal(searchIn({ label: '' }, 'nl'), null)
	assert.equal(searchIn(true, 'nl'), null)
	// The hint inside the field may be worded apart from the label (board commonground/PtTickets).
	const worded = { label: 'Zoek een ticket', placeholder: 'Zoek op nummer of onderwerp', placeholders: { en: 'Search by number or subject' } }
	assert.deepEqual(searchIn(worded, 'nl'), { label: 'Zoek een ticket', placeholder: 'Zoek op nummer of onderwerp' })
	assert.deepEqual(searchIn({ ...worded, labels: { en: 'Find a ticket' } }, 'en'), { label: 'Find a ticket', placeholder: 'Search by number or subject' })
	assert.equal(searchIn({ label: '', placeholder: 'Zoek' }, 'nl'), null, 'a placeholder alone does not make a search field')
	const page = withBlockLayout(
		{ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }, { type: 'action', action: 'createRequest' }] },
		[
			{ type: 'collection', collection: 'clientRequests', search: { label: 'Zoek in tickets' } },
			{ type: 'action', search: { label: 'Zoek' } },
		],
		'pipelinq',
		'nl',
	)
	assert.deepEqual(page.blocks.find((block) => block.type === 'collection').search, { label: 'Zoek in tickets' })
	assert.equal(page.blocks.find((block) => block.type === 'action').search, undefined)
})

test('a search keeps the rows that hold every word, ignoring case and accents', () => {
	const rows = [
		{ id: 'T-2026-0871', title: 'Woo-publicatie blijft hangen', status: 'awaiting_customer', count: 3 },
		{ id: 'T-2026-0866', title: 'Koppeling met het zaaksysteem geeft 502', status: 'open', nested: { title: 'woo' } },
		{ id: 'T-2026-0859', title: 'Extra opslag voor het documentenregister', status: 'new' },
	]
	assert.deepEqual(rowsMatching(rows, ''), rows)
	assert.deepEqual(rowsMatching(rows, '  ').map((row) => row.id), rows.map((row) => row.id))
	assert.deepEqual(rowsMatching(rows, 'woo').map((row) => row.id), ['T-2026-0871'])
	assert.deepEqual(rowsMatching(rows, 'KOPPELING 502').map((row) => row.id), ['T-2026-0866'])
	assert.deepEqual(rowsMatching(rows, '0859').map((row) => row.id), ['T-2026-0859'])
	assert.deepEqual(rowsMatching(rows, 'koppeling opslag'), [])
	assert.deepEqual(rowsMatching([{ title: 'Publicatie geëxporteerd' }], 'geexporteerd').length, 1)
	assert.deepEqual(rowsMatching(null, 'x'), [])
})

test('the page draws the search field over its table and filters the rows it shows', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	// Whitespace-tolerant: Prettier wraps long attribute values over lines.
	assert.match(page, /v-if="\s*item\.block\.search\s*&&\s*groupsOf\(item\)\.length === 0\s*"/)
	assert.match(page, /rowsMatching\(\s*rowsInTab\(/)
	assert.match(page, /@input="\s*searchTable\(item, \$event\.target\.value\)\s*"/)
})

for (const [site, label] of [['mijn-conduction', 'Zoek in tickets'], ['mijn-commonground', 'Zoek een ticket']]) {
	test(`${site} searches its ticket list`, () => {
		const layout = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal.blockLayout
		const page = withBlockLayout({ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }, layout, 'pipelinq', 'nl')
		assert.equal(page.blocks[0].search.label, label)
	})
}

test('a portal words the line beside a staff post on a messages block, per language', () => {
	const page = { id: 'organisationRequests', blocks: [{ type: 'messages', collection: 'clientRequests' }] }
	const layout = [{ type: 'messages', collection: 'clientRequests', staffOrganisation: 'Conduction support', staffOrganisations: { en: 'Conduction support team' } }]
	assert.equal(withBlockLayout(page, layout, 'pipelinq', 'nl').blocks[0].staffOrganisation, 'Conduction support')
	assert.equal(withBlockLayout(page, layout, 'pipelinq', 'en').blocks[0].staffOrganisation, 'Conduction support team')
	assert.equal(withBlockLayout(page, [{ type: 'messages', collection: 'clientRequests' }], 'pipelinq', 'nl').blocks[0].staffOrganisation, undefined)
})

test('a portal keeps a messages block reply form open, with its own label per language', () => {
	const page = {
		id: 'organisationRequests',
		blocks: [{ type: 'messages', collection: 'clientRequests', askAction: 'replyToRequest', askLabel: 'Reageren' }],
	}
	const layout = [
		{ type: 'messages', collection: 'clientRequests', askOpen: true, askLabel: 'Je antwoord', askLabels: { en: 'Your reply' } },
	]
	const nl = withBlockLayout(page, layout, 'pipelinq', 'nl').blocks[0]
	assert.equal(nl.askOpen, true)
	assert.equal(nl.askLabel, 'Je antwoord')
	assert.equal(withBlockLayout(page, layout, 'pipelinq', 'en').blocks[0].askLabel, 'Your reply')
	// The conversation may read oldest first; only a boolean true says so.
	assert.equal(nl.oldestFirst, undefined)
	const oldest = withBlockLayout(page, [{ type: 'messages', collection: 'clientRequests', oldestFirst: true }], 'pipelinq', 'nl').blocks[0]
	assert.equal(oldest.oldestFirst, true)
	const notOldest = withBlockLayout(page, [{ type: 'messages', collection: 'clientRequests', oldestFirst: 'yes' }], 'pipelinq', 'nl').blocks[0]
	assert.equal(notOldest.oldestFirst, undefined)
	// Only a boolean true opens it; without an entry the app's own label stays.
	const loose = withBlockLayout(page, [{ type: 'messages', collection: 'clientRequests', askOpen: 'yes' }], 'pipelinq', 'nl').blocks[0]
	assert.equal(loose.askOpen, undefined)
	assert.equal(loose.askLabel, 'Reageren')
	// Another block type does not take the option.
	const other = withBlockLayout(
		{ id: 'x', blocks: [{ type: 'detail', collection: 'clientRequests' }] },
		[{ type: 'detail', collection: 'clientRequests', askOpen: true }],
		'pipelinq',
		'nl',
	).blocks[0]
	assert.equal(other.askOpen, undefined)
})

test('mijn-conduction keeps the ticket reply form open under the conversation', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const entry = site.portal.blockLayout.find((e) => e.type === 'messages' && e.page === 'organisationRequests')
	assert.ok(entry, 'a messages entry on organisationRequests')
	assert.equal(entry.askOpen, true)
	assert.equal(entry.askLabel, 'Je antwoord')
	// The reply field carries the board's placeholder (conduction/PtTicket).
	assert.match(entry.askForm.fields.description.placeholder, /^Schrijf je antwoord\./)
	assert.ok(entry.askForm.fields.description.placeholders.en)
})

test('a messages block reply form takes the portal words per field and language', () => {
	const page = {
		id: 'organisationRequests',
		blocks: [{ type: 'messages', collection: 'clientRequests', askAction: 'replyToRequest' }],
	}
	const layout = [
		{
			type: 'messages',
			collection: 'clientRequests',
			askForm: { fields: { description: { placeholder: 'Schrijf je antwoord.', placeholders: { en: 'Write your answer.' } } } },
		},
	]
	assert.equal(withBlockLayout(page, layout, 'pipelinq', 'nl').blocks[0].askForm.fields.description.placeholder, 'Schrijf je antwoord.')
	assert.equal(withBlockLayout(page, layout, 'pipelinq', 'en').blocks[0].askForm.fields.description.placeholder, 'Write your answer.')
	// Without words there is no form; another block type does not take it.
	assert.equal(withBlockLayout(page, [{ type: 'messages', collection: 'clientRequests', askForm: { fields: {} } }], 'pipelinq', 'nl').blocks[0].askForm, undefined)
	const other = withBlockLayout(
		{ id: 'x', blocks: [{ type: 'detail', collection: 'clientRequests' }] },
		[{ type: 'detail', collection: 'clientRequests', askForm: layout[0].askForm }],
		'pipelinq',
		'nl',
	).blocks[0]
	assert.equal(other.askForm, undefined)
})

test('a table block picks the collection columns it names, in its order', () => {
	const collection = {
		id: 'clientRequests',
		columns: [
			{ field: 'title', label: 'Onderwerp' },
			{ field: 'category', label: 'Categorie' },
			{ field: 'status', label: 'Status' },
			{ field: 'agreement', label: 'Afspraak' },
		],
	}
	const picked = columnsPicked(collection, ['agreement', 'title', 'handlerName', 'status'])
	assert.deepEqual(picked.columns.map((column) => column.label), ['Afspraak', 'Onderwerp', 'Status'])
	assert.equal(picked.id, 'clientRequests')
	assert.equal(collection.columns.length, 4)
	assert.equal(columnsPicked(collection, undefined), collection)
	assert.equal(columnsPicked(collection, ['nope']), collection)
	assert.equal(columnsPicked(null, ['title']), null)
})

// An export button over a collection table (board conduction/PtTickets 'Exporteren').
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows

const { tableCsv, csvFileName } = await import('../src/site/lib/tableExport.js')

test('an export button takes its words in the page language, on a collection table only', () => {
	const page = withBlockLayout(
		{ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }, { type: 'action', action: 'createRequest' }] },
		[
			{ type: 'collection', collection: 'clientRequests', export: { label: 'Exporteren', labels: { en: 'Export' } } },
			{ type: 'action', export: { label: 'Exporteren' } },
		],
		'pipelinq',
		'en',
	)
	assert.deepEqual(page.blocks.find((block) => block.type === 'collection').export, { label: 'Export' })
	assert.equal(page.blocks.find((block) => block.type === 'action').export, undefined)
	const layout = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal.blockLayout
	const tickets = withBlockLayout({ id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }, layout, 'pipelinq', 'nl')
	assert.deepEqual(tickets.blocks[0].export, { label: 'Exporteren' })
})

test('a table exports as CSV with its labels, its words and quoted fields', () => {
	const columns = [{ field: 'title', label: 'Onderwerp' }, { field: 'priority', label: 'Prioriteit' }, { field: 'note' }]
	const words = { high: 'Hoog' }
	const csv = tableCsv(
		[{ title: 'Koppeling, 502', priority: 'high', note: 'zegt "nee"' }, { title: 'Opslag\nextra', priority: 'low' }],
		{ columns, cellText: (row, column) => (column.field === 'priority' ? words[row.priority] ?? row.priority : row[column.field] ?? '') },
	)
	assert.equal(csv, '\uFEFFOnderwerp,Prioriteit,note\r\n"Koppeling, 502",Hoog,"zegt ""nee"""\r\n"Opslag\nextra",low,\r\n')
	assert.equal(tableCsv([], { columns: [{ field: 'a', label: 'A' }], cellText: () => '' }), '\uFEFFA\r\n')
	assert.equal(csvFileName('Je tickets'), 'Je tickets.csv')
	assert.equal(csvFileName('a/b: c?'), 'a b c.csv')
	assert.equal(csvFileName(''), 'export.csv')
})

test('the page head may carry Exporteren: it exports the first exporting table, which then draws no button', async () => {
	const { EXPORT_ACTION, exportableTable, exportOverTable } = await import('../src/site/lib/tableExport.js')
	const table = { kind: 'table', block: { export: { label: 'Exporteren' } } }
	const plain = { kind: 'table', block: {} }
	const parts = [{ items: [{ kind: 'cta', block: { action: 'createRequest' } }, plain] }, { items: [table] }]
	assert.equal(EXPORT_ACTION, 'export')
	assert.equal(exportableTable(parts), table)
	assert.equal(exportableTable([{ items: [plain] }]), null)
	assert.equal(exportableTable(undefined), null)
	assert.equal(exportOverTable(table, []), true)
	assert.equal(exportOverTable(table, ['createRequest']), true)
	assert.equal(exportOverTable(table, ['export', 'createRequest']), false)
	assert.equal(exportOverTable(plain, []), false)
	// Mijn Conduction's Tickets head: Exporteren before Nieuw ticket (board conduction/PtTickets).
	const head = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal.pageHeads['pipelinq:organisationRequests']
	assert.deepEqual(head.actions.map((one) => one.action), ['export', 'createRequest'])
	assert.equal(head.actions[0].label, 'Exporteren')
	assert.equal(head.actions[0].tone, 'secondary')
})

// A collection table block names its own words per value (board conduction/PtTickets: P1 to P4).
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
test('a table block lays its own words per value over the app\'s', () => {
	const collection = {
		id: 'clientRequests',
		columns: [
			{ field: 'title', label: 'Onderwerp' },
			{ field: 'priority', label: 'Prioriteit', render: 'badge', valueLabels: { urgent: 'Urgent', high: 'Hoog', normal: 'Normaal' } },
		],
		fieldConfigs: { priority: { label: 'Prioriteit', valueLabels: { normal: 'Normaal' } } },
	}
	const words = { priority: { urgent: 'P1', high: 'P2', normal: 'P3', low: 'P4' }, 'bad field': { a: 'b' }, status: 'Open' }
	assert.deepEqual(blockValueLabelsIn(words), { priority: { urgent: 'P1', high: 'P2', normal: 'P3', low: 'P4' } })
	const worded = valueLabelsWorded(collection, words)
	assert.deepEqual(worded.columns[1].valueLabels, { urgent: 'P1', high: 'P2', normal: 'P3', low: 'P4' })
	assert.equal(worded.columns[1].render, 'badge')
	assert.equal(worded.columns[0], collection.columns[0])
	assert.equal(worded.fieldConfigs.priority.valueLabels.normal, 'P3')
	assert.equal(worded.fieldConfigs.priority.label, 'Prioriteit')
	assert.equal(collection.columns[1].valueLabels.urgent, 'Urgent')
	assert.equal(valueLabelsWorded(collection, undefined), collection)
	assert.equal(valueLabelsWorded(collection, { priority: { urgent: ' ' } }), collection)
	assert.equal(valueLabelsWorded(null, words), null)
	assert.equal(blockValueLabelsIn(['P1']), null)
	const perLanguage = { status: { open: { nl: 'Open', en: 'Open' }, awaiting_customer: { nl: 'Wacht op jou', en: 'Waiting for you' }, new: 'Nieuw' } }
	assert.deepEqual(blockValueLabelsIn(perLanguage, 'en'), { status: { open: 'Open', awaiting_customer: 'Waiting for you', new: 'Nieuw' } })
	assert.deepEqual(blockValueLabelsIn(perLanguage, 'nl'), { status: { open: 'Open', awaiting_customer: 'Wacht op jou', new: 'Nieuw' } })
})

test('a layout entry carries its words per value onto the table block', () => {
	const page = { id: 'organisationRequests', blocks: [{ type: 'collection', app: 'pipelinq', collection: 'clientRequests', display: 'table' }] }
	const layout = [{ type: 'collection', app: 'pipelinq', collection: 'clientRequests', valueLabels: { priority: { urgent: 'P1' } } }]
	const laid = withBlockLayout(page, layout, 'pipelinq', 'nl')
	assert.deepEqual(laid.blocks[0].valueLabels, { priority: { urgent: 'P1' } })
})

test('a detail block carries its own words per value onto the card', async () => {
	const { fieldValueLabels } = await import('../src/site/components/collections/cells.js')
	const page = { id: 'organisationRequests', blocks: [{ type: 'detail', app: 'pipelinq', collection: 'clientRequests' }] }
	const layout = [{ type: 'detail', app: 'pipelinq', collection: 'clientRequests', valueLabels: { priority: { high: 'P2, verstoring zonder uitval', low: ' ' } } }]
	const laid = withBlockLayout(page, layout, 'pipelinq', 'nl')
	assert.deepEqual(laid.blocks[0].valueLabels, { priority: { high: 'P2, verstoring zonder uitval' } })
	const collection = { id: 'clientRequests', columns: [{ field: 'priority', valueLabels: { high: 'Hoog', normal: 'Normaal' } }] }
	const worded = valueLabelsWorded(collection, laid.blocks[0].valueLabels)
	assert.equal(fieldValueLabels(worded, 'priority').high, 'P2, verstoring zonder uitval')
	assert.equal(fieldValueLabels(worded, 'priority').normal, 'Normaal')
	assert.equal(fieldValueLabels(collection, 'priority').high, 'Hoog')
})

test('a table filter offers the block\'s own words per value', async () => {
	const { filterChoices } = await import('../src/site/lib/tableFilters.js')
	const collection = { id: 'clientRequests', columns: [{ field: 'priority', valueLabels: { high: 'Hoog', normal: 'Normaal' } }] }
	const rows = [{ priority: 'normal' }, { priority: 'high' }]
	const worded = valueLabelsWorded(collection, { priority: { high: 'P2', normal: 'P3' } })
	assert.deepEqual(filterChoices({ field: 'priority' }, { rows, collection: worded, locale: 'nl' }), [
		{ value: 'high', text: 'P2' },
		{ value: 'normal', text: 'P3' },
	])
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /filterChoicesOf\(item, filter\) \{\s*return filterChoices\(filter, \{\s*rows: this\.rowsOf\(item\),\s*collection: valueLabelsWorded\(/)
})

// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-their-tickets-with-priority-and-the-promise-req-csp-001
test('a ticket that waits on the client reads "Wacht op jou" in the warning tone, and its tab counts it (REQ-CSP-001)', async () => {
	const { tabCounts } = await import('../src/site/lib/blockLayout.js')
	const { chipLook, filledHead, recordHeadFor } =
		await import('../src/site/lib/recordHead.js')
	const portal = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	const page = withBlockLayout(
		{
			id: 'organisationRequests',
			blocks: [{ type: 'collection', collection: 'clientRequests' }],
		},
		portal.blockLayout,
		'pipelinq',
		'nl',
	)
	const tickets = [
		{ reference: 'T-2026-0871', priority: 'P2', status: 'awaiting_customer' },
		{ reference: 'T-2026-0870', priority: 'P3', status: 'in_progress' },
		{ reference: 'T-2026-0866', priority: 'P4', status: 'resolved' },
	]
	const counts = Object.fromEntries(
		tabCounts(page.blocks[0].tabs, tickets).map((tab) => [tab.label, tab.count]),
	)
	assert.equal(counts['Wacht op jou'], 1)

	const head = recordHeadFor(portal.recordHeads, {
		app: 'pipelinq',
		collection: 'clientRequests',
	})
	const drawn = filledHead(head, tickets[0], 'nl')
	assert.ok(drawn.badges.includes('Wacht op jou'), drawn.badges.join(', '))
	const chip = drawn.chips.find((entry) => entry.text === 'Wacht op jou')
	assert.match(chipLook(chip)['--pq-chip-tone'], /badge-awaiting-customer-color/)
	assert.equal(
		portal.tokens['--nldesign-website-table-badge-awaiting-customer-color'],
		portal.tokens['--nldesign-website-table-badge-high-color'],
		'the waiting colour is the warning orange the board draws',
	)
})

// @spec openspec/changes/list-beside-open-record/specs/portal-contribution-contract/spec.md#requirement-a-collection-list-may-stay-beside-an-open-record
const TICKETS = {
	id: 'tickets',
	blocks: [
		{ type: 'collection', collection: 'clientRequests' },
		{ type: 'detail', collection: 'clientRequests' },
	],
}
const BESIDE = [{ type: 'collection', collection: 'clientRequests', besideRecord: true }]

test('a list that asks to stay beside an open record moves to the side column while one is open', () => {
	const page = withBlockLayout(TICKETS, BESIDE, 'pipelinq', 'nl')
	const items = page.blocks.map((block, index) => ({ index, kind: block.type === 'collection' ? 'table' : 'detail', block }))
	const parts = pageParts(besideOpenRecord(items, true), false)
	assert.deepEqual(parts.map((part) => part.place), ['main', 'aside'])
	assert.deepEqual(parts[0].items.map((item) => item.index), [1])
	assert.deepEqual(parts[1].items.map((item) => item.index), [0])
})

test('with no record open the list keeps the full width', () => {
	const page = withBlockLayout(TICKETS, BESIDE, 'pipelinq', 'nl')
	const items = page.blocks.map((block, index) => ({ index, kind: block.type === 'collection' ? 'table' : 'detail', block }))
	assert.deepEqual(besideOpenRecord(items, false), items)
	assert.deepEqual(pageParts(besideOpenRecord(items, false), false), [{ place: 'all', items }])
})

test('a portal without the option is unchanged, and the option is kept on a collection only', () => {
	const plain = withBlockLayout(TICKETS, [{ type: 'collection', collection: 'clientRequests' }], 'pipelinq', 'nl')
	assert.deepEqual(plain.blocks, TICKETS.blocks)
	const items = TICKETS.blocks.map((block, index) => ({ index, kind: block.type === 'collection' ? 'table' : 'detail', block }))
	assert.deepEqual(pageParts(besideOpenRecord(items, true), false), [{ place: 'all', items }])
	const detail = withBlockLayout(TICKETS, [{ type: 'detail', collection: 'clientRequests', besideRecord: true }], 'pipelinq', 'nl')
	assert.equal(detail.blocks[1].besideRecord, undefined)
})

test('only a list that asks for it stays on the page while a record is open', () => {
	assert.equal(staysBesideRecord({ kind: 'table', block: { besideRecord: true } }), true)
	assert.equal(staysBesideRecord({ kind: 'table', block: {} }), false)
	assert.equal(staysBesideRecord({ kind: 'detail', block: { besideRecord: true } }), false)
	assert.equal(staysBesideRecord(null), false)
})
