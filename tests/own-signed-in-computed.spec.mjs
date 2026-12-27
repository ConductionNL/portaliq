#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// own-signed-in-computed.spec.mjs: a "Mijn omgeving" widget knows whether the visitor
// is signed in (the shell handed down an api), passes the sign-in prompt its
// props, and translates with the shell's own translator and locale first
// (portaliq-cms REQ-SNW-012).
//
// Usage:
//   node --test tests/own-signed-in-computed.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { ownSignedIn } from '../src/site/widgets/ownSignedIn.js'

function read(props) {
	const defaults = { label: '', mijn: null, signInRoutes: [], locale: 'nl' }
	const vm = { ...defaults, ...props }
	for (const [name, fn] of Object.entries(ownSignedIn.computed)) {
		Object.defineProperty(vm, name, { get: () => fn.call(vm) })
	}
	return vm
}

test('the visitor is signed in only when the shell handed down an api', () => {
	assert.equal(read({ mijn: { api: {} } }).signedIn, true)
	assert.equal(read({ mijn: {} }).signedIn, false)
	assert.equal(read({ mijn: null }).signedIn, false)
	assert.equal(read({ mijn: 'text' }).signedIn, false)
})

test('the sign-in prompt gets the label, the routes and the locale', () => {
	const routes = [{ route: '/mijn' }]
	assert.deepEqual(
		read({ label: 'Mijn Baarn', signInRoutes: routes, locale: 'en' }).promptProps,
		{ label: 'Mijn Baarn', signInRoutes: routes, locale: 'en' },
	)
})

test('the widget translates with the shell translator and its locale', () => {
	const mijn = { api: {}, locale: 'en', t: (key) => (key === 'Hello' ? 'Hi there' : key) }
	const tr = read({ mijn, locale: 'nl' }).tr
	assert.equal(tr('Hello'), 'Hi there')
	assert.equal(tr('A key nobody translated'), 'A key nobody translated')
})

test('the locale of the shell wins over the widget locale', () => {
	assert.equal(read({ mijn: { api: {}, locale: 'nl' }, locale: 'en' }).tr('Messages'), 'Berichten')
	assert.equal(read({ mijn: { api: {}, locale: 'en' }, locale: 'nl' }).tr('Messages'), 'Messages')
})

test('without a shell translator the widget still answers, from its own words', () => {
	const tr = read({ mijn: null }).tr
	assert.equal(typeof tr, 'function')
	assert.equal(tr('Some key'), 'Some key')
})
