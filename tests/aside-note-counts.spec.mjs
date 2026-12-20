// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A side-column note may count the rows of its collection on the page
// (`counts`, board conduction/PtTickets "Deze maand").
//
// @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	averageMinutes,
	countRows,
	countsOf,
	formatDuration,
	meanText,
	meterPercent,
	noteForRecord,
	noteWithCounts,
	withinShare,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const TODAY = new Date(Date.UTC(2026, 11, 15))
const ROWS = [
	{ status: 'new', occurredAt: '2026-12-14T09:00:00Z' },
	{ status: 'resolved', occurredAt: '2026-12-01T00:00:00Z' },
	{ status: 'closed', occurredAt: '2026-12-09T11:20:00Z' },
	{ status: 'resolved', occurredAt: '2026-11-30T23:59:59Z' },
	{ status: 'in_progress' },
]
const COUNTS = {
	reported: { since: { field: 'occurredAt', period: 'month' } },
	resolved: {
		where: { field: 'status', in: ['resolved', 'closed'] },
		since: { field: 'occurredAt', period: 'month' },
	},
}
const NOTE = {
	app: 'pipelinq',
	collection: 'clientRequests',
	place: 'aside',
	display: 'terms',
	title: 'Deze maand',
	text: 'Gemeld | {reported}\nOpgelost | {resolved}',
	counts: COUNTS,
	translations: {
		en: {
			title: 'This month',
			text: 'Reported | {reported}\nResolved | {resolved}',
		},
	},
}
const WHERE = {
	app: 'pipelinq',
	blocks: [{ type: 'collection', collection: 'clientRequests' }],
}

test('a count takes the rows of this month that match', () => {
	assert.equal(countRows(ROWS, COUNTS.reported, TODAY), 3)
	assert.equal(countRows(ROWS, COUNTS.resolved, TODAY), 2)
	assert.equal(countRows(ROWS, {}, TODAY), 5)
	assert.equal(countRows(null, COUNTS.reported, TODAY), 0)
})

test('malformed counts are left out', () => {
	assert.equal(countsOf(null), null)
	assert.equal(countsOf([]), null)
	assert.equal(countsOf({ 'bad name': {} }), null)
	assert.equal(
		countsOf({ x: { since: { field: 'occurredAt', period: 'year' } } }),
		null,
	)
	assert.equal(countsOf({ x: { where: { field: 'status', in: [] } } }), null)
	assert.deepEqual(countsOf(COUNTS), COUNTS)
})

test('the note keeps its counts and collection, and fills them from the rows', () => {
	const note = asideNotesFor([NOTE], WHERE, 'nl')[0]
	assert.deepEqual(note.counts, COUNTS)
	assert.equal(note.collection, 'clientRequests')
	const filled = noteForRecord(noteWithCounts(note, ROWS, TODAY), null, {
		locale: 'nl',
	})
	assert.equal(filled.counts, undefined)
	assert.deepEqual(filled.terms, [
		{ term: 'Gemeld', value: '3' },
		{ term: 'Opgelost', value: '2' },
	])
})

test('the note reads in the page language', () => {
	const note = asideNotesFor([NOTE], WHERE, 'en')[0]
	const filled = noteForRecord(noteWithCounts(note, ROWS, TODAY), null, {
		locale: 'en',
	})
	assert.equal(filled.title, 'This month')
	assert.deepEqual(
		filled.terms.map((one) => one.term),
		['Reported', 'Resolved'],
	)
})

test('while the rows are unknown the note is not drawn; a note without counts is unchanged', () => {
	const note = asideNotesFor([NOTE], WHERE, 'nl')[0]
	assert.equal(noteWithCounts(note, null, TODAY), null)
	const plain = { title: 'Je afspraken', text: 'Eerste reactie | < 4 uur' }
	assert.equal(noteWithCounts(plain, null, TODAY), plain)
})

test('the contribution page fills counting notes from the rows it loaded', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(
		page,
		/noteWithCounts\(\s*note,\s*this\.countedRowsOf\(note\),\s*new Date\(\),\s*this\.lang,?\s*\)/,
	)
	assert.match(page, /countedRowsOf\(note\) \{/)
})

test('mijn-conduction shows "Deze maand" beside the tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const notes = site.portal?.blockNotes ?? site.blockNotes ?? JSON.stringify(site)
	const month = (Array.isArray(notes) ? notes : []).find(
		(one) => one.title === 'Deze maand',
	)
	assert.ok(month, 'the note exists')
	assert.equal(month.collection, 'clientRequests')
	assert.deepEqual(Object.keys(month.counts), [
		'reported',
		'resolved',
		'replyTime',
		'satisfaction',
	])
	assert.deepEqual(month.counts.satisfaction.mean, { field: 'satisfaction' })
	assert.deepEqual(month.counts.replyTime.average, {
		from: 'occurredAt',
		to: 'firstResponseAt',
	})
})

// @spec openspec/changes/aside-note-average-duration/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-mean-time-between-two-moments-of-its-rows
const ANSWERED = [
	{ occurredAt: '2026-12-02T09:00:00Z', firstResponseAt: '2026-12-02T10:00:00Z' },
	{ occurredAt: '2026-12-03T09:00:00Z', firstResponseAt: '2026-12-03T11:20:00Z' },
	{ occurredAt: '2026-12-04T09:00:00Z' },
	{ occurredAt: '2026-11-20T09:00:00Z', firstResponseAt: '2026-11-25T09:00:00Z' },
	{ occurredAt: '2026-12-05T09:00:00Z', firstResponseAt: 'not a date' },
]
const REPLY = {
	since: { field: 'occurredAt', period: 'month' },
	average: { from: 'occurredAt', to: 'firstResponseAt' },
}

test("an average count takes the mean time between two moments of this month's answered rows", () => {
	assert.equal(averageMinutes(ANSWERED, REPLY.average, REPLY, TODAY), 100)
	assert.equal(
		averageMinutes(
			[{ occurredAt: '2026-12-04T09:00:00Z' }],
			REPLY.average,
			REPLY,
			TODAY,
		),
		null,
	)
	assert.equal(
		averageMinutes(
			[
				{
					occurredAt: '2026-12-04T10:00:00Z',
					firstResponseAt: '2026-12-04T09:00:00Z',
				},
			],
			REPLY.average,
			REPLY,
			TODAY,
		),
		null,
		'an answer before the question is no measure',
	)
})

test('the average reads as the board writes it, in the page language', () => {
	assert.equal(formatDuration(100, 'nl'), '1u 40')
	assert.equal(formatDuration(100, 'en'), '1h 40')
	assert.equal(formatDuration(65, 'nl'), '1u 05')
	assert.equal(formatDuration(35, 'nl'), '35 min')
	assert.equal(formatDuration(3000, 'nl'), '2d 2u')
	assert.equal(formatDuration(null, 'nl'), '–')
})

test('a note fills an average count as a duration', () => {
	const note = {
		title: 'Deze maand',
		display: 'terms',
		text: 'Reactietijd | {replyTime}',
		counts: { replyTime: REPLY },
	}
	assert.equal(
		noteWithCounts(note, ANSWERED, TODAY, 'nl').text,
		'Reactietijd | 1u 40',
	)
	assert.equal(noteWithCounts(note, [], TODAY, 'en').text, 'Reactietijd | –')
})

test('a malformed average leaves its count out', () => {
	assert.equal(countsOf({ x: { average: { from: 'occurredAt' } } }), null)
	assert.equal(countsOf({ x: { average: { from: 'a b', to: 'c' } } }), null)
	assert.deepEqual(countsOf({ replyTime: REPLY }), { replyTime: REPLY })
})

// @spec openspec/changes/aside-note-mean/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-mean-of-a-number-of-its-rows
const RATED = [
	{ occurredAt: '2026-12-02T09:00:00Z', satisfaction: 5 },
	{ occurredAt: '2026-12-03T09:00:00Z', satisfaction: 4.6 },
	{ occurredAt: '2026-12-04T09:00:00Z' },
	{ occurredAt: '2026-11-20T09:00:00Z', satisfaction: 1 },
	{ occurredAt: '2026-12-05T09:00:00Z', satisfaction: '5' },
]
const SATISFACTION = {
	since: { field: 'occurredAt', period: 'month' },
	mean: { field: 'satisfaction' },
}

test("a mean count reads the mean of this month's numbers with one decimal, in the page language", () => {
	assert.equal(
		meanText(RATED, SATISFACTION.mean, SATISFACTION, TODAY, 'nl'),
		'4,8',
	)
	assert.equal(
		meanText(RATED, SATISFACTION.mean, SATISFACTION, TODAY, 'en'),
		'4.8',
	)
	assert.equal(
		meanText(
			[{ occurredAt: '2026-12-04T09:00:00Z' }],
			SATISFACTION.mean,
			SATISFACTION,
			TODAY,
			'nl',
		),
		'–',
	)
	const note = {
		title: 'Deze maand',
		display: 'terms',
		text: 'Tevredenheid | {satisfaction}',
		counts: { satisfaction: SATISFACTION },
	}
	assert.equal(noteWithCounts(note, RATED, TODAY, 'nl').text, 'Tevredenheid | 4,8')
	assert.equal(countsOf({ x: { mean: { field: 'a b' } } }), null)
	assert.deepEqual(countsOf({ satisfaction: SATISFACTION }), {
		satisfaction: SATISFACTION,
	})
})

// @spec openspec/changes/aside-note-within-share/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
test("a within count takes the share of this month's answered rows done in time, and a rows line draws it as a bar", () => {
	const within = { from: 'occurredAt', to: 'firstResponseAt', minutes: 90 }
	const count = { since: { field: 'occurredAt', period: 'month' }, within }
	// This month two rows hold both moments: 60 min (in time) and 140 min (late).
	assert.equal(withinShare(ANSWERED, { count, today: TODAY }), 50)
	assert.equal(
		withinShare([{ occurredAt: '2026-12-04T09:00:00Z' }], {
			count,
			today: TODAY,
		}),
		null,
	)
	assert.deepEqual(countsOf({ onTime: count }).onTime.within, within)
	assert.equal(
		countsOf({ bad: { within: { from: 'occurredAt', to: 'x' } } }),
		null,
	)
	assert.equal(countsOf({ bad: { within: { ...within, minutes: 0 } } }), null)

	const note = noteWithCounts(
		{
			display: 'rows',
			text: 'Eerste reactie | < 4 uur | Gemiddeld deze maand | {onTime}',
			rows: [
				{
					head: 'Eerste reactie',
					sub: '< 4 uur',
					note: 'Gemiddeld deze maand',
					meter: '{onTime}',
				},
			],
			counts: { onTime: count },
		},
		ANSWERED,
		TODAY,
		'nl',
	)
	assert.equal(note.rows[0].meter, '50%')
	assert.equal(meterPercent(note.rows[0].meter), 50)
	assert.equal(meterPercent('99,9%'), 99.9)
	assert.equal(meterPercent('–'), null)
	assert.equal(meterPercent('120%'), null)
	assert.equal(meterPercent(undefined), null)

	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const sla = site.portal.blockNotes.find((one) => one.title === 'Je afspraken')
	assert.match(sla.text, /\| \{onTime\}\n/)
	assert.equal(sla.counts.onTime.within.minutes, 240)
	assert.match(
		read('src/site/components/mijn/BlockNote.vue'),
		/mijn-block-note-row-meter/,
	)
})
