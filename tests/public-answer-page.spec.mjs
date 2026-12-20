#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// public-answer-page.spec.mjs: what the shared dossier page and the survey
// answer page share (src/site/components/publicAnswerPage.js): an answer
// handed in is kept and not read again, none is read on mount, and the
// fetch is the stand-in when one is given.
//
// Usage:
//   node --test tests/public-answer-page.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { publicAnswerPage } from '../src/site/components/publicAnswerPage.js'

test('an answer handed in starts the page and is not read again', () => {
	const vm = {
		initialAnswer: { status: 'ok' },
		loads: 0,
		load() {
			this.loads++
		},
	}
	Object.assign(vm, publicAnswerPage.data.call(vm))
	publicAnswerPage.mounted.call(vm)
	assert.deepEqual(vm.answer, { status: 'ok' })
	assert.equal(vm.loads, 0)
})

test('without an answer the page reads on mount', () => {
	const vm = {
		initialAnswer: null,
		loads: 0,
		load() {
			this.loads++
		},
	}
	Object.assign(vm, publicAnswerPage.data.call(vm))
	publicAnswerPage.mounted.call(vm)
	assert.equal(vm.loads, 1)
})

test('the fetch is the stand-in when given, else the window fetch', async () => {
	const stand = () => 'stand-in'
	assert.equal(publicAnswerPage.methods.fetcher.call({ fetchImpl: stand }), stand)
	globalThis.window = { fetch: (url, init) => ['window', url, init] }
	try {
		const fetcher = publicAnswerPage.methods.fetcher.call({ fetchImpl: null })
		assert.deepEqual(fetcher('/x', { a: 1 }), ['window', '/x', { a: 1 }])
	} finally {
		delete globalThis.window
	}
})

test('both pages use it', async () => {
	const { readFileSync } = await import('node:fs')
	for (const file of ['SharedDossierPage.vue', 'SurveyAnswerPage.vue']) {
		const source = readFileSync(
			new URL('../src/site/components/' + file, import.meta.url),
			'utf8',
		)
		assert.match(source, /mixins: \[publicAnswerPage\]/, file)
		assert.match(source, /emits: \['loaded'\]/, file)
	}
})
