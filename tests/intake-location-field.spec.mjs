#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// intake-location-field.spec.mjs: a request form may ask for a place (board
// FormMap, "Waar is het buurtfeest?"). The resident searches an address or
// describes the place, puts a marker on the sketch map by click, drag or the
// arrow keys, and reads the "Gekozen plek" line; the answer is the address
// with the marker's point on the sketch.
//
// Usage:
//   node --test tests/intake-location-field.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	foundLine,
	isPoint,
	locationAnswer,
	locationWords,
	movedPoint,
	placeAnswer,
	pointAt,
	postcodeSearch,
	storedPlace,
} from '../src/site/components/forms/locationAnswer.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const FIELD = 'src/site/components/forms/IntakeLocationField.vue'
const lindelaan = {
	address: 'Lindelaan 12, 2801 AB Zuiddrecht',
	point: { x: 0.4, y: 0.6 },
}

test('a place is an address with a point on the sketch; an empty search is no answer', () => {
	assert.deepEqual(placeAnswer(' Speelveld ', null), {
		address: ' Speelveld ',
		point: null,
	})
	assert.deepEqual(
		placeAnswer('Lindelaan', { x: 1.2, y: 0.123456 }),
		{
			address: 'Lindelaan',
			point: null,
		},
		'a point off the sketch is dropped',
	)
	assert.deepEqual(placeAnswer('Lindelaan', { x: 0.123456, y: 1 }), {
		address: 'Lindelaan',
		point: { x: 0.1235, y: 1 },
	})
	assert.equal(placeAnswer('   ', { x: 0.5, y: 0.5 }), null)
	assert.equal(placeAnswer('a'.repeat(400), null).address.length, 300)
	assert.deepEqual(storedPlace(''), { address: '', point: null })
	assert.deepEqual(storedPlace(lindelaan), lindelaan)
	assert.equal(isPoint({ x: '0.5', y: 0.5 }), false)
	assert.equal(locationAnswer(lindelaan), 'Lindelaan 12, 2801 AB Zuiddrecht')
	assert.equal(locationAnswer(''), '')
})

test('a postcode and house number are looked up; anything else is kept as typed', () => {
	assert.deepEqual(postcodeSearch('2801ab 12'), {
		postcode: '2801 AB',
		number: '12',
		letter: '',
		addition: '',
	})
	assert.deepEqual(postcodeSearch('2801 AB, 12a-2'), {
		postcode: '2801 AB',
		number: '12',
		letter: 'A',
		addition: '2',
	})
	assert.equal(postcodeSearch('Lindelaan 12 Zuiddrecht'), null)
	assert.equal(
		foundLine(
			{ street: 'Lindelaan', town: 'Zuiddrecht' },
			postcodeSearch('2801 AB 12a'),
		),
		'Lindelaan 12A, 2801 AB Zuiddrecht',
	)
	assert.equal(foundLine(null, postcodeSearch('2801 AB 12')), '')
})

test('the marker follows the pointer and the arrow keys, inside the sketch', () => {
	const rect = { left: 100, top: 50, width: 640, height: 400 }
	assert.deepEqual(pointAt(rect, 420, 250), { x: 0.5, y: 0.5 })
	assert.deepEqual(pointAt(rect, 0, 900), { x: 0, y: 1 })
	assert.deepEqual(movedPoint(null, 'ArrowUp'), { x: 0.5, y: 0.5 })
	assert.deepEqual(movedPoint({ x: 0.5, y: 0.5 }, 'ArrowRight'), {
		x: 0.52,
		y: 0.5,
	})
	assert.deepEqual(movedPoint({ x: 0.5, y: 0.01 }, 'ArrowUp'), {
		x: 0.5,
		y: 0,
	})
	assert.equal(movedPoint({ x: 0.5, y: 0.5 }, 'Enter'), null)
})

test('the field types, finds and places through its methods', async () => {
	const widget = await loadSfc(FIELD)
	const emitted = []
	const vm = {
		search: '',
		missed: false,
		lookup: false,
		place: { address: '', point: null },
		words: locationWords('nl'),
		$emit: (name, value) => emitted.push([name, value]),
	}
	vm.emitPlace = widget.methods.emitPlace.bind(vm)

	widget.methods.type.call(vm, 'Speelveld achter de school')
	assert.deepEqual(emitted.at(-1), [
		'update:modelValue',
		{ address: 'Speelveld achter de school', point: null },
	])

	vm.search = ''
	widget.methods.key.call(vm, { key: 'ArrowDown', preventDefault() {} })
	assert.deepEqual(
		emitted.at(-1)[1],
		{ address: '', point: { x: 0.5, y: 0.5 } },
		'a marker without an address waits beside it',
	)

	vm.search = '2801 AB 12'
	await widget.methods.find.call(vm)
	assert.equal(emitted.length, 2, 'no lookup when the portal has it off')

	widget.methods.clear.call(vm)
	assert.deepEqual(emitted.at(-1), ['update:modelValue', ''])
})

test('the field renders the search, the sketch with its marker and the chosen place', async () => {
	const html = await renderSfc(FIELD, {
		id: 'f-plek',
		modelValue: lindelaan,
		testid: 'intake-field-plek',
	})
	assert.match(html, /Zoek een adres/)
	assert.match(html, /data-testid="intake-field-plek-map"/)
	assert.match(html, /data-testid="intake-field-plek-marker"/)
	assert.match(html, /Kaart: schets, geen echte kaartgegevens/)
	assert.match(html, /Gekozen plek:/)
	assert.match(html, /Lindelaan 12, 2801 AB Zuiddrecht/)
	assert.match(html, /translate\(256 240\)/, 'the marker at its point')

	const empty = await renderSfc(FIELD, { id: 'f-plek', modelValue: '' })
	assert.doesNotMatch(empty, /Gekozen plek/)
	assert.doesNotMatch(empty, /-marker"/)
})

test('the request form draws a place field with it and reviews it by its address', () => {
	const form = readFileSync(
		new URL('../src/site/components/IntakeFormBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		form,
		/<IntakeLocationField\s+v-else-if="field\.type === 'location'"/,
	)
	assert.match(form, /location: \(field, value\) => locationAnswer\(value\)/)
})
