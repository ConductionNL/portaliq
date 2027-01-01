#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// no-portal-access.spec.mjs: a Nextcloud user without an account on the
// portal lands on the portal's page with one sentence, not on raw JSON
// (client-account-invitation REQ-PIS-OBJ-007).
//
// Usage:
//   node --test tests/no-portal-access.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	takeSigninFailed,
	takeSigninNoAccess,
	takeSigninNotices,
} from '../src/site/lib/authApi.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const KEY = 'Your account has no access to this portal yet. Ask your contact at {organisation} for access.'

test('the no-access fragment is read once and stripped, and is not a failed sign-in', () => {
	const replaced = []
	const saved = globalThis.window
	globalThis.window = {
		location: { hash: '#signin=no-access', pathname: '/apps/portaliq/site', search: '?portal=mijn-conduction' },
		history: { replaceState: (_s, _t, url) => replaced.push(url) },
	}
	try {
		assert.equal(takeSigninFailed(), false)
		assert.equal(takeSigninNoAccess(), true)
		assert.deepEqual(replaced, ['/apps/portaliq/site?portal=mijn-conduction'])
		assert.equal(takeSigninNoAccess(), true, 'the stub location keeps its hash; the real one is replaced')
		globalThis.window.location.hash = '#signin=failed'
		assert.equal(takeSigninNoAccess(), false)
	} finally {
		globalThis.window = saved
	}
})

test('the notices come back as the site data keys, each read once', () => {
	const saved = globalThis.window
	globalThis.window = {
		location: { hash: '#signin=no-access', pathname: '/apps/portaliq/site', search: '' },
		history: { replaceState() {} },
	}
	try {
		assert.deepEqual(takeSigninNotices(), { signinFailed: false, signinNoAccess: true })
	} finally {
		globalThis.window = saved
	}
})

test('the site shows the no-access sentence as an alert above the content, naming the portal', () => {
	const app = readFileSync(join(ROOT, 'src', 'site', 'App.vue'), 'utf8')
	assert.match(app, /\.\.\.takeSigninNotices\(\)/)
	assert.doesNotMatch(app, /:signinFailedMessage="signinMessage"/, 'nothing of it is in the header')
	assert.match(app, /<main id="pq-main"[\s\S]*?v-if="signinMessage"[\s\S]*?utrecht-alert utrecht-alert--warning[\s\S]*?role="alert"[\s\S]*?\{\{ signinMessage \}\}/)
	assert.match(app, /return this\.signinFailed\s*\?\s*this\.signinFailedMessage\s*:\s*this\.signinNoAccessMessage/)
	assert.ok(app.includes(`'${KEY}'`))
	assert.match(app, /organisation: String\(this\.site\?\.title \|\| ''\)/)
})

test('the sentence reads in every site language, in the Conduction voice', () => {
	const nl = JSON.parse(readFileSync(join(ROOT, 'src', 'shared', 'i18n', 'nl.json'), 'utf8'))
	assert.equal(nl[KEY], 'Je account heeft nog geen toegang tot dit portaal. Vraag je contactpersoon bij {organisation} om toegang.')
	for (const locale of ['en', 'de', 'fr']) {
		const catalogue = JSON.parse(readFileSync(join(ROOT, 'src', 'shared', 'i18n', `${locale}.json`), 'utf8'))
		assert.match(catalogue[KEY], /\{organisation\}/, locale)
	}
})

test('the zuiddrecht site words the no-access alert with u, a je-portal keeps je', async () => {
	const { withPortalTexts } = await import('../src/site/lib/portalTexts.js')
	const nlWords = JSON.parse(readFileSync(join(ROOT, 'src', 'shared', 'i18n', 'nl.json'), 'utf8'))
	const t = (key, vars = {}) => Object.entries(vars).reduce((text, [name, value]) => text.split(`{${name}}`).join(value), nlWords[key] || key)
	const siteFile = (slug) => JSON.parse(readFileSync(join(ROOT, 'lib', 'Settings', 'sites', `${slug}.json`), 'utf8')).portal
	const zuiddrecht = withPortalTexts(t, siteFile('zuiddrecht').texts, 'nl')
	assert.equal(
		zuiddrecht(KEY, { organisation: 'Gemeente Zuiddrecht' }),
		'Uw account heeft nog geen toegang tot dit portaal. Vraag uw contactpersoon bij Gemeente Zuiddrecht om toegang.',
	)
	const other = withPortalTexts(t, siteFile('mijn-conduction').texts, 'nl')
	assert.match(other(KEY, { organisation: 'Conduction' }), /^Je account heeft/)
})
