#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// intake-file-field.spec.mjs: a request form may ask for a file (board
// FormMap, "Plattegrond van het feest"). The chosen file travels with the
// answers as a data address; one over 2 MB is not taken; the review names it.
//
// Usage:
//   node --test tests/intake-file-field.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	fileAnswer,
	fileWords,
	isStoredFile,
	MAX_FILE_BYTES,
	readFile,
	storedFiles,
} from '../src/site/components/forms/fileAnswer.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const FIELD = 'src/site/components/forms/IntakeFileField.vue'
const plan = {
	name: 'plattegrond.pdf',
	type: 'application/pdf',
	size: 4,
	data: 'data:application/pdf;base64,JVBERg==',
}

/** A FileReader that answers a fixed data address. */
class FakeReader {
	readAsDataURL(file) {
		this.result = `data:${file.type};base64,QUJD`
		this.onload()
	}
}

test('a stored file is a name and a data address; the review lists the names', () => {
	assert.equal(isStoredFile(plan), true)
	assert.equal(isStoredFile({ name: 'x', data: 'https://example.org/x' }), false)
	assert.deepEqual(storedFiles([plan, 'x', null]), [plan])
	assert.equal(
		fileAnswer([plan, { ...plan, name: 'foto-straat.jpg' }]),
		'plattegrond.pdf, foto-straat.jpg',
	)
	assert.equal(fileAnswer(''), '')
	assert.equal(MAX_FILE_BYTES, 2 * 1024 * 1024)
	assert.equal(fileWords('en').choose, 'Choose a file or photo')
	assert.equal(fileWords('nl').limit, 'Hoogstens 2 MB per bestand.')
})

test('a chosen file is read as a data address', async () => {
	const stored = await readFile(
		{ name: 'foto.jpg', type: 'image/jpeg', size: 3 },
		FakeReader,
	)
	assert.deepEqual(stored, {
		name: 'foto.jpg',
		type: 'image/jpeg',
		size: 3,
		data: 'data:image/jpeg;base64,QUJD',
	})
})

test('the field keeps listed files, reads new ones and refuses one over the limit', async () => {
	const widget = await loadSfc(FIELD)
	const saved = globalThis.FileReader
	globalThis.FileReader = FakeReader
	try {
		const emitted = []
		const vm = {
			multiple: true,
			refused: '',
			words: fileWords('nl'),
			$emit: (name, value) => emitted.push([name, value]),
		}
		await widget.methods.pick.call(vm, [
			plan,
			{ name: 'foto.jpg', type: 'image/jpeg', size: 3 },
			{ name: 'groot.jpg', type: 'image/jpeg', size: MAX_FILE_BYTES + 1 },
		])
		assert.equal(emitted[0][0], 'update:modelValue')
		assert.deepEqual(
			emitted[0][1].map((file) => file.name),
			['plattegrond.pdf', 'foto.jpg'],
		)
		assert.equal(
			vm.refused,
			'Het bestand groot.jpg is groter dan 2 MB. Kies een kleiner bestand.',
		)

		const single = {
			...vm,
			multiple: false,
			$emit: (name, value) => emitted.push([name, value]),
		}
		await widget.methods.pick.call(single, [
			plan,
			{ name: 'nieuw.jpg', type: 'image/jpeg', size: 3 },
		])
		assert.deepEqual(
			emitted[1][1].map((file) => file.name),
			['nieuw.jpg'],
			'one file: the new one replaces the old',
		)
	} finally {
		globalThis.FileReader = saved
	}
})

test('the field renders the NL Design System file input with the limit', async () => {
	const html = await renderSfc(FIELD, {
		id: 'f-plan',
		modelValue: [plan],
		testid: 'intake-field-plan',
	})
	assert.match(html, /type="file"/)
	assert.match(html, /Hoogstens 2 MB per bestand\./)
	assert.match(html, /plattegrond\.pdf/)
})

test('the request form draws a file field with it and reviews it by name', () => {
	const form = readFileSync(
		new URL('../src/site/components/IntakeFormBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(form, /<IntakeFileField\s+v-else-if="field\.type === 'file'"/)
	assert.match(form, /file: \(field, value\) => fileAnswer\(value\)/)
})

test('a file field whose own description says the limits shows no second limit line', async () => {
	const own = await renderSfc(FIELD, {
		id: 'f-plan',
		ownLimit: true,
		testid: 'intake-field-plan',
	})
	assert.doesNotMatch(own, /Hoogstens 2 MB per bestand\./)
	assert.doesNotMatch(own, /f-plan-limit/)
	const built = await renderSfc(FIELD, {
		id: 'f-plan',
		testid: 'intake-field-plan',
	})
	assert.match(built, /id="f-plan-limit"[^>]*>\s*Hoogstens 2 MB per bestand\./)
	assert.match(built, /aria-describedby="f-plan-limit"/)
})

// Board FormMap: the file field is a dashed zone, "Sleep een bestand hierheen
// of" before a "Kies een bestand" button with an upload arrow.
test('a request form file field stands in a drop zone with the board words', async () => {
	const strip = (html) => html.replace(/<!--[\s\S]*?-->/g, '')
	const words = fileWords('nl')
	const zone = strip(
		await renderSfc('src/site/components/forms/FileUpload.vue', {
			id: 'plan',
			buttonLabel: words.chooseOne,
			dropText: words.dropHere,
		}),
	)
	assert.match(zone, /data-testid="file-upload-zone"/)
	assert.ok(zone.indexOf('Sleep een bestand hierheen of') < zone.indexOf('Kies een bestand'))
	// The input stays right before its label, so focus still shows on the button.
	assert.match(zone, /<input[^>]*id="plan"[^>]*>\s*<label[^>]*for="plan"/)
	assert.match(zone, /class="pq-file-upload__icon"/)
	// Without the words, no zone: the inbox reply and the schema form are unchanged.
	const plain = strip(
		await renderSfc('src/site/components/forms/FileUpload.vue', { id: 'reply' }),
	)
	assert.doesNotMatch(plain, /file-upload-zone|pq-file-upload__drop-text|pq-file-upload__icon/)
	assert.equal(fileWords('en').dropHere, 'Drag a file here or')
	assert.equal(fileWords('en').chooseOne, 'Choose a file')
	// The request form's field asks for the zone.
	assert.match(readFileSync(FIELD, 'utf8'), /:dropText="words\.dropHere"/)
})

test('a file dropped on the zone is chosen; one only when the field takes one', async () => {
	const widget = await loadSfc('src/site/components/forms/FileUpload.vue')
	const a = { name: 'a.pdf' }
	const b = { name: 'b.pdf' }
	for (const [multiple, expected] of [[true, [a, b]], [false, [a]]]) {
		const emitted = []
		const vm = {
			dropText: 'Sleep',
			disabled: false,
			multiple,
			dragging: true,
			$emit: (name, value) => emitted.push([name, value]),
		}
		vm.pick = widget.methods.pick.bind(vm)
		let prevented = false
		widget.methods.drop.call(vm, { preventDefault: () => (prevented = true), dataTransfer: { files: [a, b] } })
		assert.equal(prevented, true)
		assert.equal(vm.dragging, false)
		assert.deepEqual(emitted, [['pick', expected]])
	}
	// Without a zone a drop is left to the browser.
	const vm = { dropText: '', disabled: false, $emit: () => assert.fail('no pick') }
	let prevented = false
	widget.methods.drop.call(vm, { preventDefault: () => (prevented = true), dataTransfer: { files: [a] } })
	assert.equal(prevented, false)
})
