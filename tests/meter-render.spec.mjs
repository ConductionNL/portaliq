// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A column may draw its value as a meter (meter-render): boards
// conduction/PtTicket 'Afspraak' and the agreement bar on PtTickets. The value
// is a number (0-100) or {progress, paused, state}; it reads "55%" or
// "55%, gepauzeerd", and a value that is no meter reads nothing.
//
// @spec openspec/changes/meter-render/specs/portal-contribution-contract/spec.md#requirement-a-column-may-draw-its-value-as-a-meter

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	detailFields,
	formatCell,
	meterOf,
	meterText,
} from '../src/site/components/collections/cells.js'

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
	assert.match(read('../lib/Contribution/CollectionColumnsNormaliser.php'), /'meter'\]/)
})
