// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A column may draw its value as a meter (meter-render): boards
// conduction/PtTicket 'Afspraak' and the agreement bar on PtTickets. The value
// is a number (0-100) or {progress, paused, state}; it reads "55%" or
// "55%, gepauzeerd", and a value that is no meter reads nothing.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-may-draw-its-value-as-a-meter

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	detailFields,
	formatCell,
	meterOf,
	meterPausedNote,
	meterTerm,
	meterText,
} from '../src/site/components/collections/cells.js'
import { renderSfc } from './support/render-sfc.mjs'

const t = (key) => key

test('a meter value reads as progress, paused and state, bounded to 0-100', () => {
	assert.deepEqual(meterOf({ progress: 55, paused: true, state: 'on-track' }), {
		progress: 55,
		paused: true,
		state: 'on-track',
	})
	assert.deepEqual(meterOf(42.6), { progress: 43, paused: false, state: '' })
	assert.equal(meterOf({ progress: 140 }).progress, 100)
	assert.equal(meterOf({ progress: -3 }).progress, 0)
	for (const none of [null, undefined, '', {}, [], 'veel', { progress: 'x' }]) {
		assert.equal(meterOf(none), null, JSON.stringify(none))
	}
})

test('a meter reads its words in the reader language', () => {
	const paused = { progress: 55, paused: true }
	assert.equal(meterText(paused, { locale: 'nl' }), '55%, gepauzeerd')
	assert.equal(meterText(paused, { locale: 'en' }), '55%, paused')
	assert.equal(meterText({ progress: 20 }, { locale: 'nl' }), '20%')
	assert.equal(formatCell(paused, 'meter', { locale: 'nl', t }), '55%, gepauzeerd')
	// An empty summary (no agreement) leaves the card and the cell.
	assert.equal(formatCell({}, 'meter', { locale: 'nl', t }), '')
})

test('a meter names its agreed term and what a pause means, in the reader language (board conduction/PtTicket)', () => {
	const agreement = { kind: 'resolution', duration: 'P2D', progress: 55, paused: true }
	assert.equal(meterTerm(agreement, { locale: 'nl' }), 'oplossing binnen 2 dagen')
	assert.equal(meterTerm(agreement, { locale: 'en' }), 'resolution within 2 days')
	assert.equal(meterTerm({ kind: 'firstResponse', duration: 'PT4H', progress: 10 }, { locale: 'nl' }), 'eerste reactie binnen 4 uur')
	assert.equal(meterTerm({ kind: 'firstResponse', duration: 'PT1H', progress: 10 }, { locale: 'en' }), 'first response within 1 hour')
	assert.equal(meterTerm({ kind: 'acknowledgement', duration: 'PT30M', progress: 10 }, { locale: 'nl' }), 'ontvangstbevestiging binnen 30 minuten')
	// No kind, an unknown kind, a duration of two units or no meter: no words.
	for (const none of [{ progress: 5 }, { kind: 'x', duration: 'P2D', progress: 5 }, { kind: 'resolution', duration: 'P1DT2H', progress: 5 }, 40, { kind: 'resolution', duration: 'P2D' }]) {
		assert.equal(meterTerm(none, { locale: 'nl' }), '', JSON.stringify(none))
	}
	assert.equal(meterPausedNote(agreement, { locale: 'nl' }), 'De klok staat stil zolang het op jou wacht.')
	assert.equal(meterPausedNote(agreement, { locale: 'en' }), 'The clock stands still while it waits on you.')
	assert.equal(meterPausedNote({ progress: 55 }, { locale: 'nl' }), '')
})

test('a meter column draws on the detail card too', () => {
	const collection = {
		id: 'clientRequests',
		columns: [{ field: 'agreement', label: 'Afspraak', render: 'meter' }],
		detail: { fields: ['agreement'] },
	}
	const [field] = detailFields(collection, { agreement: { progress: 10 } })
	assert.equal(field.render, 'meter')
	assert.equal(field.label, 'Afspraak')
})

test('the table, the card and the PHP normaliser know the meter', () => {
	const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')
	assert.match(read('../src/site/components/collections/CollectionTable.vue'), /column\.render === 'meter'/)
	assert.match(read('../src/site/components/collections/DetailCard.vue'), /meterFields/)
	assert.match(read('../src/site/components/collections/MeterValue.vue'), /role="meter"/)
	assert.match(read('../lib/Contribution/CollectionColumnsNormaliser.php'), /'meter'[,\]]/)
})

// axe aria-meter-name (env sweep 16 Dec 2026): the bar is named after its
// label, the agreed term and its words.
test('the meter bar carries an accessible name', async () => {
	const html = await renderSfc('src/site/components/collections/MeterValue.vue', {
		value: { kind: 'resolution', duration: 'P2D', progress: 60, paused: true },
		label: 'Afspraak',
		locale: 'nl',
	})
	assert.match(html, /role="meter"[^>]*aria-label="Afspraak: oplossing binnen 2 dagen, 60%, gepauzeerd"/)
	const bare = await renderSfc('src/site/components/collections/MeterValue.vue', { value: 40, locale: 'nl', compact: true })
	assert.match(bare, /role="meter"[^>]*aria-label="40%"/)
})

// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-service-level-clock-stops-while-a-ticket-waits-on-the-client-req-csp-003
test('a ticket that waits on the client reads its promise as paused, with the site sentence (REQ-CSP-003)', async () => {
	const { fieldWordsIn } = await import('../src/site/lib/blockLayout.js')
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const details = site.portal.blockLayout.find(
		(block) => block.type === 'detail' && block.collection === 'clientRequests',
	)
	assert.ok(details, 'the ticket page has its details card')
	const waiting = {
		kind: 'firstResponse',
		duration: 'PT4H',
		progress: 40,
		paused: true,
	}
	assert.equal(meterText(waiting, { locale: 'nl' }), '40%, gepauzeerd')
	assert.equal(
		fieldWordsIn(details.fieldWords, 'nl').agreement.note,
		'De klok staat stil zolang het ticket op jou wacht.',
	)
	assert.equal(
		fieldWordsIn(details.fieldWords, 'en').agreement.note,
		'The clock stands still while the ticket waits on you.',
	)
	assert.equal(
		meterPausedNote({ ...waiting, paused: false }, { locale: 'nl' }),
		'',
		'a running clock has no pause line',
	)
})
