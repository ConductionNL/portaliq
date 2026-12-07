// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The appointments marked for the person a record is about: the rows an
// `appointments` block draws, and a side-column note that stands above the
// blocks (board kvk/PtStatus "Termijn" over "Afspraak").
//
// @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	appointmentBadge,
	appointmentLine,
	appointmentRows,
	appointmentTile,
} from '../src/site/components/mijn/appointmentRows.js'
import { asideNotesFor, noteForRecord } from '../src/site/components/mijn/blockNotes.js'
import { blocks } from '../src/site/components/mijn/index.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const tr = (key) => ({ 'Took place': 'Geweest', Planned: 'Gepland' }[key] || key)
const AFSPRAAK = {
	title: 'Identiteitscontrole en KVK-nummer',
	location: 'KVK-kantoor Utrecht, balie 2',
	start: '2026-11-30T11:00:00+01:00',
	end: '2026-11-30T11:30:00+01:00',
}

test('the line reads the day, the hour and the place as the board writes it', () => {
	process.env.TZ = 'Europe/Amsterdam'
	assert.equal(
		appointmentLine(AFSPRAAK, 'nl'),
		'30 november, 11.00 uur · KVK-kantoor Utrecht, balie 2',
	)
	assert.equal(appointmentLine({ start: '2026-11-30' }, 'nl'), '30 november')
	assert.equal(appointmentLine({ start: '2026-11-30', location: 'online' }, 'nl'), '30 november · online')
	assert.equal(appointmentLine({ location: 'balie 2' }, 'nl'), 'balie 2')
	assert.match(appointmentLine(AFSPRAAK, 'en'), /^30 November, 11:00 · /)
})

test('the tile is the short month over the day of the month', () => {
	assert.deepEqual(appointmentTile(AFSPRAAK, 'nl'), { month: 'nov', day: '30', datetime: '2026-11-30' })
	assert.equal(appointmentTile({ start: 'later' }, 'nl'), null)
})

test('the badge says whether the appointment is still to come', () => {
	const past = appointmentBadge(AFSPRAAK, tr, new Date('2026-12-07T09:00:00+01:00'))
	assert.deepEqual(past, { label: 'Geweest', tone: 'past' })
	const planned = appointmentBadge(AFSPRAAK, tr, new Date('2026-11-29T09:00:00+01:00'))
	assert.deepEqual(planned, { label: 'Gepland', tone: 'planned' })
	// Without an end, the start decides; without either, no badge.
	assert.equal(appointmentBadge({ start: '2026-12-09T10:00:00+01:00' }, tr, new Date('2026-12-07T09:00:00+01:00')).tone, 'planned')
	assert.equal(appointmentBadge({}, tr, new Date()), null)
})

test('the rows keep the provider order and drop an appointment without a title', () => {
	const rows = appointmentRows(
		[AFSPRAAK, { title: '  ', start: '2026-12-09T10:00:00+01:00' }, { title: 'Tweede gesprek', start: '2026-12-09T10:00:00+01:00' }],
		{ tr, locale: 'nl', today: new Date('2026-12-07T09:00:00+01:00') },
	)
	assert.deepEqual(rows.map((row) => row.title), ['Identiteitscontrole en KVK-nummer', 'Tweede gesprek'])
	assert.equal(rows[0].badge.label, 'Geweest')
	assert.equal(rows[1].badge.label, 'Gepland')
	assert.equal(rows[0].tile.month, 'nov')
	assert.deepEqual(appointmentRows(null, { tr }), [])
})

test('the block is a lazy mijn block and reads its own route', () => {
	assert.equal(typeof blocks.appointments, 'function')
	const vue = read('src/site/components/mijn/AppointmentsBlock.vue')
	assert.match(vue, /fetch: 'fetchAppointments'/)
	assert.match(vue, /list: 'appointments'/)
	// A record without appointments draws no card at all.
	assert.match(vue, /v-if="recordId && !empty"/)
	const api = read('src/shared/portalApi.js')
	assert.match(api, /\/appointments\?collection=/)
})

test('a side-column note may stand above the blocks (at: top)', () => {
	const note = {
		collection: 'mijnZaken',
		type: 'steps',
		place: 'aside',
		at: 'top',
		fromRecord: true,
		title: 'Termijn',
		text: 'Zaak {identifier}',
	}
	const where = { blocks: [{ type: 'steps', collection: 'mijnZaken' }] }
	const shaped = asideNotesFor([note], where, 'nl')[0]
	assert.equal(shaped.at, 'top')
	assert.equal(noteForRecord(shaped, { identifier: 'HR-2026-0412' }, { locale: 'nl' }).at, 'top')
	// Without it, or with another value, the note stands where it always did.
	assert.equal(asideNotesFor([{ ...note, at: 'bottom' }], where, 'nl')[0].at, undefined)
	const { at, ...plain } = note
	assert.equal(at, 'top')
	assert.equal(asideNotesFor([plain], where, 'nl')[0].at, undefined)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /asideNotesOnTop/)
	assert.match(page, /asideNotesUnder/)
})

test('the kvk portal draws the appointment card in the side column, under Termijn', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const block = site.portal.blockLayout.find((one) => one.type === 'appointments')
	assert.equal(block.collection, 'mijnZaken')
	assert.equal(block.place, 'aside')
	assert.equal(block.label, 'Afspraak')
	assert.equal(site.portal.blockNotes.find((one) => one.title === 'Termijn').at, 'top')
})
