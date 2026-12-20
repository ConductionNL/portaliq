// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTickets: the counted line closes with whether every
// counted ticket is in time, the table pages its rows ("1 tot 7 van 44
// tickets") and a chip keeps the tickets the signed-in person reported.
//
// @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	clearIn,
	pageOfRows,
	pagingIn,
	tabCounts,
	tabsIn,
	tabsLine,
} from '../src/site/lib/blockLayout.js'
import { filtersIn, mineChoice, rowsChosen } from '../src/site/lib/tableFilters.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const tabsRaw = {
	field: 'status',
	items: [
		{
			id: 'open',
			label: 'Open',
			sentence: '{count} open.',
			in: ['open', 'awaiting_customer'],
		},
		{
			id: 'waiting',
			label: 'Wacht op jou',
			sentence: '{count} wacht op je antwoord.',
			in: ['awaiting_customer'],
		},
		{ id: 'resolved', label: 'Opgelost', in: ['resolved'] },
	],
	clear: {
		field: 'agreement.state',
		in: ['breached'],
		sentence: 'Alles binnen de afgesproken tijd.',
		sentences: { en: 'All within the agreed time.' },
		otherwise: '{count} over de afgesproken tijd.',
	},
}

test('the counted line closes with "Alles binnen de afgesproken tijd." when no counted ticket is late', () => {
	const tabs = tabsIn(tabsRaw, 'nl')
	const rows = [
		{ status: 'open', agreement: { state: 'running' } },
		{ status: 'open' },
		{ status: 'awaiting_customer', agreement: { state: 'running' } },
		// A late resolved ticket is not counted in the line.
		{ status: 'resolved', agreement: { state: 'breached' } },
	]
	const line = tabsLine(tabCounts(tabs, rows), {
		clear: tabs.clear,
		field: tabs.field,
		rows,
	})
	assert.equal(
		line,
		'3 open. 1 wacht op je antwoord. Alles binnen de afgesproken tijd.',
	)
})

test('a late counted ticket turns the closing words into the otherwise sentence', () => {
	const tabs = tabsIn(tabsRaw, 'nl')
	const rows = [
		{ status: 'open', agreement: { state: 'breached' } },
		{ status: 'open', agreement: { state: 'running' } },
	]
	assert.equal(
		tabsLine(tabCounts(tabs, rows), {
			clear: tabs.clear,
			field: tabs.field,
			rows,
		}),
		'2 open. 1 over de afgesproken tijd.',
	)
	const plain = { ...tabsRaw.clear, otherwise: undefined }
	assert.equal(
		tabsLine(tabCounts(tabs, rows), {
			clear: clearIn(plain, 'nl'),
			field: tabs.field,
			rows,
		}),
		'2 open.',
	)
})

test('no counted rows, no line and no closing words; the closing words read in the page language', () => {
	const tabs = tabsIn(tabsRaw, 'en')
	assert.equal(tabs.clear.sentence, 'All within the agreed time.')
	assert.equal(
		tabsLine(tabCounts(tabs, []), {
			clear: tabs.clear,
			field: tabs.field,
			rows: [],
		}),
		'',
	)
	assert.equal(clearIn({ field: 'a.b.c', in: ['x'], sentence: 'S' }, 'nl'), null)
	assert.equal(clearIn({ field: 'state', in: [], sentence: 'S' }, 'nl'), null)
	assert.equal(clearIn({ field: 'state', in: ['x'] }, 'nl'), null)
})

test('a paged table shows one page and says which rows show', () => {
	const paging = pagingIn(
		{
			size: 7,
			line: '{from} tot {to} van {total} tickets',
			lines: { en: '{from} to {to} of {total} tickets' },
		},
		'nl',
	)
	const rows = Array.from({ length: 44 }, (_, index) => ({ id: index + 1 }))
	const first = pageOfRows(rows, paging)
	assert.deepEqual(
		first.rows.map((row) => row.id),
		[1, 2, 3, 4, 5, 6, 7],
	)
	assert.equal(first.pages, 7)
	assert.equal(first.line, '1 tot 7 van 44 tickets')
	const last = pageOfRows(rows, paging, 7)
	assert.deepEqual(
		last.rows.map((row) => row.id),
		[43, 44],
	)
	assert.equal(last.line, '43 tot 44 van 44 tickets')
	assert.equal(pageOfRows(rows, paging, 99).page, 7)
	assert.equal(pageOfRows(rows, paging, 0).page, 1)
	assert.equal(pageOfRows([], paging).line, '')
	assert.equal(
		pagingIn(
			{ size: 7, lines: { en: '{from} to {to} of {total} tickets' } },
			'en',
		).line,
		'{from} to {to} of {total} tickets',
	)
	assert.equal(pagingIn({ size: 1 }, 'nl'), null)
	assert.equal(pagingIn({ size: '7' }, 'nl'), null)
	assert.equal(pagingIn(null, 'nl'), null)
})

test('a mine chip keeps the rows that name the signed-in person, and lets go again', () => {
	const filters = filtersIn(
		[
			{ field: 'category', label: 'Alle apps' },
			{
				field: 'reporterName',
				label: 'Gemeld door mij',
				labels: { en: 'Reported by me' },
				mine: true,
			},
		],
		'en',
	)
	assert.deepEqual(filters[1], {
		field: 'reporterName',
		label: 'Reported by me',
		mine: true,
	})
	assert.equal(filters[0].mine, undefined)
	const session = { displayName: 'Fatima el Idrissi' }
	const pressed = mineChoice(false, session)
	assert.equal(pressed, 'Fatima el Idrissi')
	const rows = [
		{ reporterName: 'Fatima el Idrissi' },
		{ reporterName: 'Noor de Vries' },
	]
	assert.deepEqual(
		rowsChosen(rows, { filters, chosen: { reporterName: pressed } }),
		[rows[0]],
	)
	assert.equal(mineChoice(true, session), '')
	assert.equal(mineChoice(false, null), '')
})

test('the tickets page draws the chip and the pager; mijn-conduction asks for both and the closing words', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /contribution-page-chip-/)
	assert.match(page, /<TablePager/)
	assert.match(
		read('src/site/components/collections/TablePager.vue'),
		/table-pager-line/,
	)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const table = site.portal.blockLayout.find(
		(entry) =>
			entry.type === 'collection' && entry.collection === 'clientRequests',
	)
	assert.equal(table.paging.size, 7)
	assert.equal(table.tabs.clear.field, 'agreement.state')
	assert.ok(
		table.filters.some(
			(filter) => filter.mine === true && filter.field === 'reporterName',
		),
	)
})

test('the tickets table stands in a card the set frames, without its own heading', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /class="pq-contribution-page__table-card"/)
	assert.match(page, /--nldesign-website-collection-card-border-width, 0/)
	assert.match(page, /item\.block\.heading !== false/)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const table = site.portal.blockLayout.find(
		(entry) =>
			entry.type === 'collection' && entry.collection === 'clientRequests',
	)
	assert.equal(table.heading, false)
	assert.equal(
		site.portal.tokens['--nldesign-website-collection-card-background'],
		'#ffffff',
	)
})

test('a rows note may put each head and its term on one line, by tokens', () => {
	const note = read('src/site/components/mijn/BlockNote.vue')
	assert.match(
		note,
		/grid-template-columns: var\(--nldesign-website-note-row-columns, 1fr\)/,
	)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	assert.equal(
		site.portal.tokens['--nldesign-website-note-row-columns'],
		'1fr auto',
	)
})

test('a layout entry without its heading marks the block so', async () => {
	const { withBlockLayout } = await import('../src/site/lib/blockLayout.js')
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const laid = withBlockLayout(
		{
			id: 'organisationRequests',
			blocks: [{ type: 'collection', collection: 'clientRequests' }],
		},
		site.portal.blockLayout,
		'pipelinq',
		'nl',
	)
	assert.equal(laid.blocks[0].heading, false)
	assert.equal(laid.blocks[0].label, '')
})

test('an aside note keeps its icon, so the outage card draws the alert sign', async () => {
	const { asideNotesFor } =
		await import('../src/site/components/mijn/blockNotes.js')
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const notes = asideNotesFor(
		site.portal.blockNotes,
		{
			app: 'pipelinq',
			blocks: [{ type: 'collection', collection: 'clientRequests' }],
		},
		'nl',
	)
	const outage = notes.find((note) => note.tone === 'inverse')
	assert.equal(outage.icon, 'Alert')
	const other = notes.find((note) => note.tone !== 'inverse')
	assert.equal(other.icon, undefined)
})

test('a badge draws its mark and pill from tokens, by value and by column', () => {
	const table = read('src/site/components/collections/CollectionTable.vue')
	assert.match(
		table,
		/--nldesign-website-table-badge-\$\{value\}-color, currentColor/,
	)
	assert.match(table, /--nldesign-website-table-badge-\$\{field\}-border-width, 0/)
	assert.match(table, /--nldesign-website-table-badge-mark-size, 0/)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	for (const name of Object.keys(site.portal.tokens)) {
		assert.match(
			name,
			/^--[a-z0-9-]+$/,
			`${name} is a token name the portal keeps`,
		)
	}
	assert.equal(
		site.portal.tokens['--nldesign-website-table-badge-high-color'],
		'#e35205',
	)
})
